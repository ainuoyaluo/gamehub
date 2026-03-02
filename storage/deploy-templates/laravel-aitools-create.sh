#!/bin/bash
# Laravel AI工具站部署脚本
# 用法: ./laravel-aitools-create.sh 域名 分支名 Git仓库地址(HTTPS) [垂直领域] [Git用户名] [Git密码]
# 示例: ./laravel-aitools-create.sh aitools.example.com master https://git.example.com/repo.git "" username password

set -e

DOMAIN="$1"
BRANCH="${2:-master}"
GIT_REPO="$3"
VERTICAL_FIELD="${4:-}"
GIT_USERNAME="$5"
GIT_PASSWORD="$6"

if [ -z "$DOMAIN" ] || [ -z "$BRANCH" ] || [ -z "$GIT_REPO" ]; then
    echo "用法: $0 域名 分支名 Git仓库地址(HTTPS) [垂直领域] [Git用户名] [Git密码]" >&2
    exit 1
fi

# 去除空格
DOMAIN=$(echo "$DOMAIN" | xargs)
BRANCH=$(echo "$BRANCH" | xargs)
GIT_REPO=$(echo "$GIT_REPO" | xargs)
VERTICAL_FIELD=$(echo "$VERTICAL_FIELD" | xargs)

WEBROOT="/www/wwwroot"
SITE_PATH="$WEBROOT/$DOMAIN"

# URL 编码函数(纯 Bash 实现)
urlencode() {
    local string="$1"
    local strlen=${#string}
    local encoded=""
    local pos c o

    for (( pos=0 ; pos<strlen ; pos++ )); do
        c=${string:$pos:1}
        case "$c" in
            [-_.~a-zA-Z0-9] ) o="${c}" ;;
            * ) printf -v o '%%%02x' "'$c"
        esac
        encoded+="${o}"
    done
    echo "${encoded}"
}

# 处理 Git 仓库 URL (私有仓库需嵌入凭证)
if [ -n "$GIT_USERNAME" ] && [ -n "$GIT_PASSWORD" ]; then
    # URL编码用户名和密码中的特殊字符
    GIT_USERNAME_ENCODED=$(urlencode "$GIT_USERNAME")
    GIT_PASSWORD_ENCODED=$(urlencode "$GIT_PASSWORD")

    # 从 URL 中提取协议后的部分(支持 http:// 和 https://)
    if [[ "$GIT_REPO" == https://* ]]; then
        GIT_REPO_PATH="${GIT_REPO#https://}"
        GIT_REPO="https://${GIT_USERNAME_ENCODED}:${GIT_PASSWORD_ENCODED}@${GIT_REPO_PATH}"
    elif [[ "$GIT_REPO" == http://* ]]; then
        GIT_REPO_PATH="${GIT_REPO#http://}"
        GIT_REPO="http://${GIT_USERNAME_ENCODED}:${GIT_PASSWORD_ENCODED}@${GIT_REPO_PATH}"
    fi
fi

echo "=========================================="
echo "部署AI工具站: $DOMAIN"
echo "Git分支: $BRANCH"
# 隐藏凭证信息,显示仓库地址
if [[ "$GIT_REPO" == *@* ]]; then
    echo "Git仓库: ${GIT_REPO#*@}"  # 显示 @ 之后的部分
else
    echo "Git仓库: $GIT_REPO"
fi
if [ -n "$VERTICAL_FIELD" ]; then
    echo "垂直领域: $VERTICAL_FIELD"
fi
echo "=========================================="

echo "✓ 开始部署..."

# 1. 清理默认文件并准备目录(宝塔 API 已创建网站)
echo "[1/11] 清理默认文件..."
cd "$SITE_PATH"
rm -f 404.html index.html .htaccess
timeout 5 chattr -i .user.ini 2>/dev/null || true
rm -f .user.ini

# 2. 检查并安装 Git
echo "[2/11] 检查 Git 环境..."
if ! command -v git &> /dev/null; then
    echo "Git 未安装,正在自动安装..."
    # CentOS/Rocky Linux
    yum install -y git 2>/dev/null || \
    # Ubuntu/Debian
    apt-get update && apt-get install -y git 2>/dev/null || \
    # Alpine Linux
    apk add --no-cache git 2>/dev/null || true

    # 验证安装
    if command -v git &> /dev/null; then
        echo "✓ Git 安装成功: $(git --version)"
    else
        echo "✗ Git 安装失败,无法继续部署" >&2
        exit 1
    fi
fi

# 3. 克隆代码到当前目录
echo "[3/11] 克隆代码到网站根目录 (分支: $BRANCH)..."
git clone -b "$BRANCH" "$GIT_REPO" .
echo "✓ 代码已克隆到: $SITE_PATH"

# 4. 配置网站运行目录为 /public
echo "[4/11] 配置网站运行目录..."
NGINX_CONF="/www/server/panel/vhost/nginx/${DOMAIN}.conf"
if [ -f "$NGINX_CONF" ]; then
    sed -i "s|root $SITE_PATH;|root $SITE_PATH/public;|g" "$NGINX_CONF"
    echo "✓ Nginx 根目录已设置为: $SITE_PATH/public"
else
    echo "⚠ 警告: Nginx配置文件不存在: $NGINX_CONF" >&2
fi

# 5. 配置Laravel伪静态
echo "[5/11] 配置伪静态..."
REWRITE_CONF="/www/server/panel/vhost/rewrite/${DOMAIN}.conf"
cat > "$REWRITE_CONF" <<'EOF'
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
EOF

# 6. 重载Nginx
echo "[6/11] 重载Nginx..."
nginx -t && nginx -s reload

# 7. 配置环境
echo "[7/11] 配置环境..."
cp .env.example .env
# 配置数据库连接(使用域名作为数据库名、用户名和密码)
sed -i "s/DB_DATABASE=.*/DB_DATABASE=$DOMAIN/" .env
sed -i "s/DB_USERNAME=.*/DB_USERNAME=$DOMAIN/" .env
sed -i "s/DB_PASSWORD=.*/DB_PASSWORD=$DOMAIN/" .env

# 8. 安装后端依赖
echo "[8/11] 安装后端依赖..."
# 检查并启用 fileinfo 扩展,解禁必要的 PHP 函数
PHP_VERSION="82"  # PHP 8.2
PHP_INI="/www/server/php/${PHP_VERSION}/etc/php.ini"
if [ -f "$PHP_INI" ]; then
    PHP_CHANGED=0

    # 启用 fileinfo 扩展
    if ! grep -q "^extension=fileinfo" "$PHP_INI" 2>/dev/null; then
        echo "启用 fileinfo 扩展..."
        echo "extension=fileinfo" >> "$PHP_INI"
        PHP_CHANGED=1
    fi

    # 解禁 proc_open 和 putenv 函数
    echo "检查并解禁 PHP 函数..."

    if grep -q "disable_functions.*proc_open" "$PHP_INI" 2>/dev/null; then
        echo "解禁 proc_open 函数..."
        sed -i 's/\(disable_functions.*\)proc_open,\?\s*/\1/g' "$PHP_INI"
        sed -i 's/\(disable_functions.*\),\s*proc_open/\1/g' "$PHP_INI"
        PHP_CHANGED=1
    fi

    if grep -q "disable_functions.*putenv" "$PHP_INI" 2>/dev/null; then
        echo "解禁 putenv 函数..."
        sed -i 's/\(disable_functions.*\)putenv,\?\s*/\1/g' "$PHP_INI"
        sed -i 's/\(disable_functions.*\),\s*putenv/\1/g' "$PHP_INI"
        PHP_CHANGED=1
    fi

    # 仅在有实际修改时才重启 PHP-FPM
    if [ "$PHP_CHANGED" -eq 1 ]; then
        echo "重启 PHP-FPM..."
        systemctl restart php-fpm-${PHP_VERSION} 2>/dev/null || /etc/init.d/php-fpm-${PHP_VERSION} restart 2>/dev/null || true
        echo "✓ PHP 配置已优化"
    else
        echo "✓ PHP 函数已解禁，跳过重启"
    fi
fi
# 更新 Composer 到最新版本
composer self-update 2>/dev/null || true
# 安装依赖
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate

# 9. 安装前端依赖并编译
echo "[9/11] 编译前端资源..."
# 检查是否存在 package.json
if [ -f "package.json" ]; then
    # 检查 npm 是否已安装
    if ! command -v npm &> /dev/null; then
        echo "npm 未安装,正在安装 Node.js..."
        # 安装 Node.js 18.x (LTS)
        curl -fsSL https://rpm.nodesource.com/setup_18.x | bash - 2>/dev/null || true
        yum install -y nodejs 2>/dev/null || apt-get install -y nodejs 2>/dev/null || true

        # 验证安装
        if command -v npm &> /dev/null; then
            echo "✓ Node.js 和 npm 安装成功: $(node -v), npm $(npm -v)"
        else
            echo "✗ Node.js 安装失败,跳过前端编译"
            echo "⚠ 请手动安装 Node.js 后重新部署"
        fi
    fi

    # 如果 npm 可用,执行编译
    if command -v npm &> /dev/null; then
        # 安装 Node.js 依赖
        npm install --production=false
        # 编译前端资源
        npm run build
        echo "✓ 前端资源编译完成"
    fi
else
    echo "⚠ 未找到 package.json,跳过前端编译"
fi

# 10. 权限设置
echo "[10/11] 设置权限..."
mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views
rm -f storage/logs/*.log
touch storage/logs/laravel.log
chown -R www:www storage bootstrap public
find storage -type d -exec chmod 775 {} \;
find storage -type f -exec chmod 664 {} \;
chmod 777 storage/logs
chmod 666 storage/logs/*.log
chmod -R 775 bootstrap/cache

# 11. 数据库迁移、填充和缓存优化
echo "[11/11] 数据库迁移、填充和缓存优化..."
php artisan migrate --seed
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "=========================================="
echo "✓ AI工具站部署完成!"
echo "=========================================="
echo "网站: http://$DOMAIN"
echo "Git分支: $BRANCH"
echo "网站目录: $SITE_PATH"
echo "运行目录: $SITE_PATH/public"
echo ""
