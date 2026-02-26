#!/bin/bash
# Laravel 资讯站更新脚本
# 用法: ./laravel-news-update.sh 域名 分支名 [垂直领域]
# 示例: ./laravel-news-update.sh news.example.com master finance

set -e

DOMAIN="$1"
BRANCH="${2:-master}"
VERTICAL_FIELD="${3:-}"

if [ -z "$DOMAIN" ] || [ -z "$BRANCH" ]; then
    echo "用法: $0 域名 分支名 [垂直领域]" >&2
    exit 1
fi

# 去除空格
DOMAIN=$(echo "$DOMAIN" | xargs)
BRANCH=$(echo "$BRANCH" | xargs)
VERTICAL_FIELD=$(echo "$VERTICAL_FIELD" | xargs)

WEBROOT="/www/wwwroot"
SITE_PATH="$WEBROOT/$DOMAIN"
LARAHUB_PATH="$SITE_PATH/larahub"

if [ ! -d "$LARAHUB_PATH" ]; then
    echo "✗ 错误: 站点不存在 $DOMAIN" >&2
    exit 1
fi

echo "=========================================="
echo "更新资讯站: $DOMAIN"
echo "Git分支: $BRANCH"
if [ -n "$VERTICAL_FIELD" ]; then
    echo "垂直领域: $VERTICAL_FIELD"
fi
echo "=========================================="

# 清理站点根目录默认文件
cd "$SITE_PATH"
rm -f 404.html index.html .htaccess
timeout 5 chattr -i .user.ini 2>/dev/null || true
rm -f .user.ini

# 清理 larahub/public 目录
timeout 5 chattr -i larahub/public/.user.ini 2>/dev/null || true
rm -f larahub/public/.user.ini

cd "$LARAHUB_PATH"

# 自动丢弃日志文件、.gitignore 和 cookie 文件的修改
echo "清理无关文件差异..."
MODIFIED_FILES=$(git ls-files -m | grep -E '\.(log|gitignore|cookie)$' || true)
if [ -n "$MODIFIED_FILES" ]; then
    echo "$MODIFIED_FILES" | xargs git checkout -- 2>/dev/null || true
fi
git clean -fd storage/logs/ 2>/dev/null || true

# 检查未提交修改（排除 bootstrap/cache 和 public/.well-known 目录）
CHANGES=$(git status --porcelain | grep -v '^?? bootstrap/cache/' | grep -v '^ M bootstrap/cache/' | grep -v '^?? public/.well-known/' || true)
if [ -n "$CHANGES" ]; then
    echo "⚠ 警告：有未提交的修改"
    git status --short
    echo "继续更新将丢弃这些修改"
fi

# 记录 composer.lock 哈希
COMPOSER_HASH_BEFORE=$(md5sum composer.lock 2>/dev/null | cut -d' ' -f1 || echo "")

# 获取当前分支
CURRENT_BRANCH=$(git branch --show-current)

# 拉取代码
echo "[1/6] 拉取代码 (分支: $BRANCH)..."

# 检查远程分支是否存在
if ! git ls-remote --exit-code --heads origin "$BRANCH" >/dev/null 2>&1; then
    echo "✗ 错误: 远程分支 '$BRANCH' 不存在" >&2
    echo "可用分支列表:"
    git ls-remote --heads origin | awk '{print $2}' | sed 's#refs/heads/##' | sed 's/^/  - /'
    exit 1
fi

# 如果目标分支与当前分支不同，先切换分支
if [ "$CURRENT_BRANCH" != "$BRANCH" ]; then
    echo "检测到分支切换: $CURRENT_BRANCH -> $BRANCH"
    git fetch origin

    if git show-ref --verify --quiet refs/heads/"$BRANCH"; then
        git checkout "$BRANCH"
    else
        echo "本地分支不存在，创建并跟踪远程分支..."
        git checkout -b "$BRANCH" origin/"$BRANCH"
    fi

    git pull origin "$BRANCH"
else
    git pull origin "$BRANCH"
fi

# 检查 composer.lock 是否变化
COMPOSER_HASH_AFTER=$(md5sum composer.lock 2>/dev/null | cut -d' ' -f1 || echo "")

if [ "$COMPOSER_HASH_BEFORE" != "$COMPOSER_HASH_AFTER" ]; then
    echo "[2/6] 更新依赖（检测到 composer.lock 变化）..."
    COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction
else
    echo "[2/6] 跳过依赖更新（composer.lock 无变化）"
fi

# 数据库迁移
echo "[3/6] 数据库迁移..."
php artisan migrate --force

# 更新垂直领域（如果提供）
if [ -n "$VERTICAL_FIELD" ]; then
    echo "[4/6] 更新站点垂直领域: $VERTICAL_FIELD"
    VERTICAL_FIELD_ESCAPED=$(printf "%s" "$VERTICAL_FIELD" | sed "s/'/''/g")

    if UPDATE_RESULT=$(timeout 30 php artisan tinker --no-interaction --execute="DB::table('sites')->update(['vertical_field' => '${VERTICAL_FIELD_ESCAPED}']); echo 'SUCCESS';" 2>&1); then
        if echo "$UPDATE_RESULT" | grep -q "SUCCESS"; then
            echo "✓ 垂直领域已更新为 $VERTICAL_FIELD"
        else
            echo "⚠ 警告: 更新垂直领域失败: $UPDATE_RESULT" >&2
        fi
    else
        echo "⚠ 警告: 更新垂直领域失败: tinker 超时" >&2
    fi
else
    echo "[4/6] 跳过垂直领域更新"
fi

# 清理并重新生成缓存
echo "[5/6] 清理并重新生成缓存..."
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 权限修复（仅修复可能被修改的目录）
echo "[6/6] 修复权限..."
chown -R www:www storage bootstrap/cache
chmod 777 storage/logs

echo ""
echo "=========================================="
echo "✓ 资讯站更新完成"
echo "=========================================="
