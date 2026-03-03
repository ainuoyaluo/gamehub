#!/bin/bash
# 服务器环境初始化脚本（幂等）
# 参数:
#   $1: bootstrap 版本号
#   $2: 宝塔面板 URL（可选）
#   $3: 宝塔 API Key（可选）
#   $4: Node.js 主版本号（可选，默认 20）
#   $5: PHP 版本号（可选，默认 82）

set -euo pipefail

BOOTSTRAP_VERSION="${1:-v1}"
BT_PANEL_URL="${2:-}"
BT_API_KEY="${3:-}"
NODE_MAJOR_VERSION="${4:-20}"
PHP_VERSION="${5:-82}"

MARKER_DIR="/www/wwwroot/larahub"
MARKER_PATH="${MARKER_DIR}/bootstrap-${BOOTSTRAP_VERSION}.done"
PHP_CHANGED=0

log() {
    echo "[bootstrap] $1"
}

has_command() {
    command -v "$1" >/dev/null 2>&1
}

install_by_pkg_manager() {
    local package="$1"

    if has_command apt-get; then
        DEBIAN_FRONTEND=noninteractive apt-get update -y >/dev/null 2>&1 || true
        DEBIAN_FRONTEND=noninteractive apt-get install -y "$package"
    elif has_command dnf; then
        dnf install -y "$package"
    elif has_command yum; then
        yum install -y "$package"
    elif has_command apk; then
        apk add --no-cache "$package"
    else
        return 1
    fi
}

ensure_git() {
    if has_command git; then
        log "Git 已安装: $(git --version)"
        return
    fi

    log "安装 Git..."
    install_by_pkg_manager git
    log "Git 安装完成: $(git --version)"
}

ensure_php() {
    if has_command php; then
        log "PHP 已安装: $(php -v | head -n 1)"
        return
    fi

    log "安装 PHP..."
    install_by_pkg_manager php || install_by_pkg_manager php-cli
    log "PHP 安装完成: $(php -v | head -n 1)"
}

ensure_composer() {
    if has_command composer; then
        log "Composer 已安装: $(COMPOSER_ALLOW_SUPERUSER=1 composer --version --no-ansi 2>/dev/null | head -n 1)"
        COMPOSER_ALLOW_SUPERUSER=1 composer self-update --no-ansi >/dev/null 2>&1 || true
        return
    fi

    log "安装 Composer..."
    php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
    php composer-setup.php --install-dir=/usr/local/bin --filename=composer
    rm -f composer-setup.php
    COMPOSER_ALLOW_SUPERUSER=1 composer self-update --no-ansi >/dev/null 2>&1 || true
    log "Composer 安装完成: $(COMPOSER_ALLOW_SUPERUSER=1 composer --version --no-ansi 2>/dev/null | head -n 1)"
}

ensure_node() {
    if has_command node && has_command npm; then
        log "Node.js 已安装: $(node -v), npm $(npm -v)"
        return
    fi

    log "安装 Node.js..."

    if has_command dnf || has_command yum; then
        if has_command curl; then
            curl -fsSL "https://rpm.nodesource.com/setup_${NODE_MAJOR_VERSION}.x" | bash - || true
        fi
        install_by_pkg_manager nodejs || true
    elif has_command apt-get; then
        if has_command curl; then
            curl -fsSL "https://deb.nodesource.com/setup_${NODE_MAJOR_VERSION}.x" | bash - || true
        fi
        DEBIAN_FRONTEND=noninteractive apt-get install -y nodejs npm || true
    else
        install_by_pkg_manager nodejs || true
        install_by_pkg_manager npm || true
    fi

    if has_command node && has_command npm; then
        log "Node.js 安装完成: $(node -v), npm $(npm -v)"
    else
        log "Node.js 安装后仍不可用"
    fi
}

ensure_php_functions() {
    local php_ini="/www/server/php/${PHP_VERSION}/etc/php.ini"
    if [ ! -f "$php_ini" ]; then
        return
    fi

    if grep -q "disable_functions.*proc_open" "$php_ini" 2>/dev/null; then
        sed -i 's/\(disable_functions.*\)proc_open,\?\s*/\1/g' "$php_ini"
        sed -i 's/\(disable_functions.*\),\s*proc_open/\1/g' "$php_ini"
        PHP_CHANGED=1
    fi

    if grep -q "disable_functions.*putenv" "$php_ini" 2>/dev/null; then
        sed -i 's/\(disable_functions.*\)putenv,\?\s*/\1/g' "$php_ini"
        sed -i 's/\(disable_functions.*\),\s*putenv/\1/g' "$php_ini"
        PHP_CHANGED=1
    fi

    if [ "$PHP_CHANGED" -eq 1 ]; then
        systemctl restart "php-fpm-${PHP_VERSION}" 2>/dev/null || /etc/init.d/"php-fpm-${PHP_VERSION}" restart 2>/dev/null || true
        log "已更新 PHP disable_functions 配置"
    fi
}

ensure_fileinfo() {
    local bt_php="/www/server/php/${PHP_VERSION}/bin/php"

    # 优先使用宝塔专用 PHP 二进制，确保检查和修改的是同一个 PHP
    local php_cmd="php"
    if [ -f "$bt_php" ]; then
        php_cmd="$bt_php"
    elif ! has_command php; then
        return
    fi

    if "$php_cmd" -m 2>/dev/null | grep -qi '^fileinfo$'; then
        log "fileinfo 扩展已启用"
        return
    fi

    log "fileinfo 扩展未启用，尝试启用..."

    local php_ini="/www/server/php/${PHP_VERSION}/etc/php.ini"

    if [ -f "$php_ini" ]; then
        log "使用 php.ini: $php_ini"
        if ! grep -q "extension=fileinfo" "$php_ini" 2>/dev/null; then
            echo "extension=fileinfo" >> "$php_ini"
        fi
        systemctl restart "php-fpm-${PHP_VERSION}" 2>/dev/null || \
            /etc/init.d/"php-fpm-${PHP_VERSION}" restart 2>/dev/null || true
        sleep 3
    else
        log "⚠ php.ini 不存在: $php_ini"
    fi

    if "$php_cmd" -m 2>/dev/null | grep -qi '^fileinfo$'; then
        log "fileinfo 扩展启用成功"
    else
        log "fileinfo 扩展仍未启用，部署脚本将使用 --ignore-platform-req 兜底"
    fi
}

ensure_marker() {
    mkdir -p "$MARKER_DIR"
    cat > "$MARKER_PATH" <<EOF
bootstrap_version=${BOOTSTRAP_VERSION}
updated_at=$(date -u +"%Y-%m-%dT%H:%M:%SZ")
node_major_version=${NODE_MAJOR_VERSION}
php_version=${PHP_VERSION}
EOF
    log "已写入环境标记: ${MARKER_PATH}"
}

main() {
    log "开始初始化服务器环境，版本: ${BOOTSTRAP_VERSION}"

    ensure_git
    ensure_php
    ensure_composer
    ensure_node
    ensure_php_functions
    ensure_fileinfo
    ensure_marker

    log "服务器环境初始化完成"
}

main "$@"
