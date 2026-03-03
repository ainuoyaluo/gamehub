#!/bin/bash
# WebDeploy 管理系统 - 更新脚本
# 用法: bash update.sh [域名] [分支名]
# 示例: bash update.sh h5devops.top master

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
DOMAIN="${1:-h5devops.top}"
BRANCH="${2:-master}"
SITE_PATH="/www/wwwroot/${DOMAIN}"

echo "=========================================="
echo " WebDeploy 更新部署"
echo "=========================================="
echo " 域名:    $DOMAIN"
echo " 目录:    $SITE_PATH"
echo " 分支:    $BRANCH"
echo "=========================================="
echo ""

# 检查目录是否存在
if [ ! -d "$SITE_PATH" ]; then
    print_error "项目目录不存在: $SITE_PATH"
    echo "请先运行首次部署脚本: bash deploy.sh <Git仓库地址> $BRANCH $DOMAIN"
    exit 1
fi

cd "$SITE_PATH"

# ==========================================
# 1. 拉取最新代码
# ==========================================
print_info "[1/7] 拉取最新代码 (分支: $BRANCH)..."
git fetch origin
git reset --hard "origin/${BRANCH}"
print_success "代码更新完成（当前版本: $(git log -1 --format='%h %s')）"

# ==========================================
# 2. 开启维护模式
# ==========================================
print_info "[2/7] 开启维护模式..."
php artisan down --retry=60 2>/dev/null || true
print_success "维护模式已开启"

# ==========================================
# 3. 安装/更新 Composer 依赖
# ==========================================
print_info "[3/7] 更新 PHP 依赖..."
if php -m 2>/dev/null | grep -q "fileinfo"; then
    COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction
else
    COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --ignore-platform-req=ext-fileinfo
fi
print_success "PHP 依赖更新完成"

# ==========================================
# 4. 编译前端资源
# ==========================================
print_info "[4/7] 编译前端资源..."
if [ -f "package.json" ]; then
    if command -v npm &> /dev/null; then
        npm install --production=false
        npm run build
        print_success "前端资源编译完成"
    else
        echo "⚠ npm 未安装，跳过前端编译" >&2
    fi
else
    echo "⚠ 未找到 package.json，跳过前端编译"
fi

# ==========================================
# 5. 数据库迁移
# ==========================================
print_info "[5/7] 运行数据库迁移..."
php artisan migrate --force
print_success "数据库迁移完成"

# ==========================================
# 6. 清除旧缓存 + 重新生成
# ==========================================
print_info "[6/7] 刷新缓存..."
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
print_success "缓存刷新完成"

# ==========================================
# 7. 修复权限 + 重启队列 + 关闭维护模式
# ==========================================
print_info "[7/7] 修复权限并重启队列..."
chown -R www:www storage bootstrap public 2>/dev/null || \
    chown -R www-data:www-data storage bootstrap public 2>/dev/null || true
chmod -R 775 storage bootstrap/cache

php artisan queue:restart
print_success "队列 Worker 已通知重启"

php artisan up
print_success "维护模式已关闭"

# ==========================================
# 完成
# ==========================================
echo ""
echo "=========================================="
print_success "WebDeploy 更新完成！"
echo "=========================================="
echo ""
echo "  网站地址: http://${DOMAIN}"
echo "  当前版本: $(git log -1 --format='%h - %s (%ar)')"
echo ""
print_info "如需查看日志: tail -f storage/logs/laravel.log"
echo ""
