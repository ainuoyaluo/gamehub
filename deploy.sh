#!/bin/bash
# WebDeploy 管理系统 - 首次部署脚本
# 用法: bash deploy.sh <Git仓库地址> [分支名] [域名]
# 示例: bash deploy.sh https://github.com/user/webdeploy.git master h5devops.top

set -e

# ==========================================
# 颜色输出
# ==========================================
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

print_success() { echo -e "${GREEN}✓ $1${NC}"; }
print_error()   { echo -e "${RED}✗ $1${NC}"; }
print_info()    { echo -e "${YELLOW}➜ $1${NC}"; }

# ==========================================
# 参数解析
# ==========================================
GIT_REPO="$1"
BRANCH="${2:-master}"
DOMAIN="${3:-h5devops.top}"

if [ -z "$GIT_REPO" ]; then
    print_error "请提供 Git 仓库地址"
    echo "用法: bash deploy.sh <Git仓库地址> [分支名] [域名]"
    echo "示例: bash deploy.sh https://github.com/user/webdeploy.git master h5devops.top"
    exit 1
fi

SITE_PATH="/www/wwwroot/${DOMAIN}"

echo "=========================================="
echo " WebDeploy 部署"
echo "=========================================="
echo " 域名:     $DOMAIN"
echo " 目录:     $SITE_PATH"
echo " Git分支:  $BRANCH"
echo "=========================================="
echo ""

# ==========================================
# 1. 清理宝塔默认文件并准备目录
# ==========================================
print_info "[1/11] 清理默认文件..."
if [ ! -d "$SITE_PATH" ]; then
    mkdir -p "$SITE_PATH"
fi
cd "$SITE_PATH"
rm -f 404.html index.html .htaccess
timeout 5 chattr -i .user.ini 2>/dev/null || true
rm -f .user.ini
print_success "目录准备完成: $SITE_PATH"
ssh -T git@git.ainuoya.cn
# ==========================================
# 2. 克隆代码
# ==========================================
print_info "[2/11] 克隆代码 (分支: $BRANCH)..."
git clone -b "$BRANCH" "$GIT_REPO" .
git config --global --add safe.directory "$SITE_PATH"
print_success "代码克隆完成"

# ==========================================
# 3. 配置 Nginx 运行目录为 /public
# ==========================================
print_info "[3/11] 配置 Nginx 运行目录..."
NGINX_CONF="/www/server/panel/vhost/nginx/${DOMAIN}.conf"
if [ -f "$NGINX_CONF" ]; then
    sed -i "s|root ${SITE_PATH};|root ${SITE_PATH}/public;|g" "$NGINX_CONF"
    print_success "Nginx 根目录已设置为: $SITE_PATH/public"
else
    echo "⚠ Nginx 配置文件不存在: $NGINX_CONF（请手动设置运行目录为 /public）" >&2
fi

# ==========================================
# 4. 配置 Laravel 伪静态
# ==========================================
print_info "[4/11] 配置伪静态..."
REWRITE_CONF="/www/server/panel/vhost/rewrite/${DOMAIN}.conf"
cat > "$REWRITE_CONF" <<'EOF'
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
EOF
print_success "伪静态规则写入完成"

# ==========================================
# 5. 重载 Nginx
# ==========================================
print_info "[5/11] 重载 Nginx..."
nginx -t && nginx -s reload
print_success "Nginx 重载完成"

# ==========================================
# 6. 配置 .env 环境变量
# ==========================================
print_info "[6/11] 配置 .env 文件..."
cp .env.example .env

# 应用基础配置
sed -i "s|APP_ENV=.*|APP_ENV=production|g" .env
sed -i "s|APP_DEBUG=.*|APP_DEBUG=false|g" .env
sed -i "s|APP_URL=.*|APP_URL=http://h5devops.top/|g" .env

# 数据库配置
sed -i "s|DB_CONNECTION=.*|DB_CONNECTION=mysql|g" .env
sed -i "s|DB_HOST=.*|DB_HOST=rm-t4n4nr296h22582ydeo.mysql.singapore.rds.aliyuncs.com|g" .env
sed -i "s|DB_PORT=.*|DB_PORT=3306|g" .env
sed -i "s|DB_DATABASE=.*|DB_DATABASE=webdeploy_prod|g" .env
sed -i "s|DB_USERNAME=.*|DB_USERNAME=h5_devops|g" .env
sed -i "s|DB_PASSWORD=.*|DB_PASSWORD=QJbaQkY2S5vqR0|g" .env

# 队列配置
sed -i "s|QUEUE_CONNECTION=.*|QUEUE_CONNECTION=redis|g" .env

print_success ".env 配置完成"

# ==========================================
# 7. 优化 PHP 配置（解禁必要函数）
# ==========================================
print_info "[7/11] 检查 PHP 配置..."
PHP_VERSION=$(php -r "echo str_replace('.','',substr(PHP_VERSION,0,3));") 2>/dev/null || PHP_VERSION="82"
PHP_INI="/www/server/php/${PHP_VERSION}/etc/php.ini"

if [ -f "$PHP_INI" ]; then
    # 启用 fileinfo 扩展
    if ! php -m 2>/dev/null | grep -q "fileinfo"; then
        if ! grep -q "^extension=fileinfo" "$PHP_INI" 2>/dev/null; then
            echo "extension=fileinfo" >> "$PHP_INI"
            echo "  → 已启用 fileinfo 扩展"
        fi
    fi

    # 解禁 proc_open
    if grep -q "disable_functions.*proc_open" "$PHP_INI" 2>/dev/null; then
        sed -i 's/\(disable_functions.*\)proc_open,\?\s*/\1/g' "$PHP_INI"
        sed -i 's/\(disable_functions.*\),\s*proc_open/\1/g' "$PHP_INI"
        echo "  → 已解禁 proc_open"
    fi

    # 解禁 putenv
    if grep -q "disable_functions.*putenv" "$PHP_INI" 2>/dev/null; then
        sed -i 's/\(disable_functions.*\)putenv,\?\s*/\1/g' "$PHP_INI"
        sed -i 's/\(disable_functions.*\),\s*putenv/\1/g' "$PHP_INI"
        echo "  → 已解禁 putenv"
    fi

    # 重启 PHP-FPM
    systemctl restart "php-fpm-${PHP_VERSION}" 2>/dev/null || \
        /etc/init.d/php-fpm-${PHP_VERSION} restart 2>/dev/null || true
fi
print_success "PHP 配置检查完成"

# ==========================================
# 8. 安装 Composer 依赖
# ==========================================
print_info "[8/11] 安装 PHP 依赖..."
composer self-update 2>/dev/null || true

if php -m 2>/dev/null | grep -q "fileinfo"; then
    COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction
else
    COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --ignore-platform-req=ext-fileinfo
fi

php artisan key:generate
print_success "PHP 依赖安装完成"

# ==========================================
# 9. 编译前端资源
# ==========================================
print_info "[9/11] 编译前端资源..."
if [ -f "package.json" ]; then
    if ! command -v npm &> /dev/null; then
        echo "  npm 未安装，正在安装 Node.js..."
        curl -fsSL https://rpm.nodesource.com/setup_18.x | bash - 2>/dev/null || true
        yum install -y nodejs 2>/dev/null || apt-get install -y nodejs 2>/dev/null || true
    fi

    if command -v npm &> /dev/null; then
        npm install --production=false
        npm run build
        print_success "前端资源编译完成"
    else
        echo "⚠ npm 安装失败，跳过前端编译，请手动执行: npm install && npm run build" >&2
    fi
else
    echo "⚠ 未找到 package.json，跳过前端编译"
fi

# ==========================================
# 10. 设置文件权限
# ==========================================
print_info "[10/11] 设置文件权限..."
mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views
touch storage/logs/laravel.log
chown -R www:www storage bootstrap public 2>/dev/null || \
    chown -R www-data:www-data storage bootstrap public 2>/dev/null || true
find storage -type d -exec chmod 775 {} \;
find storage -type f -exec chmod 664 {} \;
chmod 777 storage/logs
chmod 666 storage/logs/*.log 2>/dev/null || true
chmod -R 775 bootstrap/cache
print_success "文件权限设置完成"

# ==========================================
# 11. 数据库迁移 + 缓存优化
# ==========================================
print_info "[11/11] 数据库迁移 + 缓存优化..."
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
print_success "数据库迁移和缓存优化完成"

# ==========================================
# 完成
# ==========================================
echo ""
echo "=========================================="
print_success "WebDeploy 部署完成！"
echo "=========================================="
echo ""
echo "  网站地址:   http://${DOMAIN}"
echo "  网站目录:   $SITE_PATH"
echo "  运行目录:   $SITE_PATH/public"
echo ""
print_info "后续步骤："
echo "  1. 确认 Redis 服务已启动: systemctl status redis"
echo "  2. 启动队列 Worker:       php artisan queue:work --daemon"
echo "  3. 或使用 Supervisor 管理 Worker（参考 supervisor/ 目录配置）"
echo "  4. 查看日志:              tail -f storage/logs/laravel.log"
echo ""
