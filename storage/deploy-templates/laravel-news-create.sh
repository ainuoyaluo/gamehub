#!/bin/bash
# Laravel 资讯站部署脚本
# 用法: ./laravel-news-create.sh 域名 分支名 [垂直领域]
# 示例: ./laravel-news-create.sh news.example.com master finance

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
GIT_REPO="git@git.ainuoya.cn:h5-web/larahub.git"

echo "=========================================="
echo "部署资讯站: $DOMAIN"
echo "Git分支: $BRANCH"
if [ -n "$VERTICAL_FIELD" ]; then
    echo "垂直领域: $VERTICAL_FIELD"
fi
echo "=========================================="

echo "✓ 开始部署..."

# 1. 清理默认文件（宝塔 API 已创建网站）
echo "[1/12] 清理默认文件..."
cd "$SITE_PATH"
rm -f 404.html index.html .htaccess
timeout 5 chattr -i .user.ini 2>/dev/null || true
rm -f .user.ini

# 2. 克隆代码
echo "[2/12] 克隆代码 (分支: $BRANCH)..."
git clone -b "$BRANCH" "$GIT_REPO"
cd larahub

# 3. 配置网站运行目录
echo "[3/12] 配置网站运行目录..."
NGINX_CONF="/www/server/panel/vhost/nginx/${DOMAIN}.conf"
if [ -f "$NGINX_CONF" ]; then
    sed -i "s|root $SITE_PATH;|root $SITE_PATH/larahub/public;|g" "$NGINX_CONF"
else
    echo "⚠ 警告: Nginx配置文件不存在: $NGINX_CONF" >&2
fi

# 4. 配置Laravel伪静态
echo "[4/12] 配置伪静态..."
REWRITE_CONF="/www/server/panel/vhost/rewrite/${DOMAIN}.conf"
cat > "$REWRITE_CONF" <<'EOF'
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
EOF

# 5. 重载Nginx
echo "[5/12] 重载Nginx..."
nginx -t && nginx -s reload

# 6. 配置环境
echo "[6/12] 配置环境..."
cp .env.example .env
# 配置数据库连接(使用域名作为数据库名、用户名和密码)
sed -i "s/DB_DATABASE=.*/DB_DATABASE=$DOMAIN/" .env
sed -i "s/DB_USERNAME=.*/DB_USERNAME=$DOMAIN/" .env
sed -i "s/DB_PASSWORD=.*/DB_PASSWORD=$DOMAIN/" .env

# 7. 安装依赖
echo "[7/12] 安装依赖..."
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate

# 8. 权限设置
echo "[8/12] 设置权限..."
mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views
rm -f storage/logs/*.log
touch storage/logs/laravel.log storage/logs/queue-worker.log storage/logs/fetch.log storage/logs/rss.log
chown -R www:www storage bootstrap public
find storage -type d -exec chmod 775 {} \;
find storage -type f -exec chmod 664 {} \;
chmod 777 storage/logs
chmod 666 storage/logs/*.log
chmod -R 775 bootstrap/cache
cd public
[ -f "ads.txt.example" ] && cp ads.txt.example ads.txt && chmod 777 ads.txt
cd ..

# 9. 数据库迁移
echo "[9/12] 数据库迁移..."
php artisan migrate --seed
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 10. 设置站点垂直领域（可选）
if [ -n "$VERTICAL_FIELD" ]; then
    echo "[10/12] 设置站点垂直领域: $VERTICAL_FIELD"
    VERTICAL_FIELD_ESCAPED=$(printf "%s" "$VERTICAL_FIELD" | sed "s/'/''/g")

    if UPDATE_RESULT=$(timeout 30 php artisan tinker --no-interaction --execute="DB::table('sites')->update(['vertical_field' => '${VERTICAL_FIELD_ESCAPED}']); echo 'SUCCESS';" 2>&1); then
        if echo "$UPDATE_RESULT" | grep -q "SUCCESS"; then
            echo "✓ 垂直领域已更新为 $VERTICAL_FIELD"
        else
            echo "✗ 更新垂直领域失败: $UPDATE_RESULT" >&2
            exit 1
        fi
    else
        echo "✗ 更新垂直领域失败: tinker 超时" >&2
        exit 1
    fi
else
    echo "[10/12] 跳过垂直领域设置"
fi

# 11. 配置队列Worker
echo "[11/12] 配置队列Worker..."
SITE_NAME=$(echo "$DOMAIN" | sed 's/\..*//')

# 检查Supervisor是否可用
SUPERVISORCTL=""
if command -v supervisorctl &> /dev/null; then
    SUPERVISORCTL="supervisorctl"
elif [ -f "/www/server/panel/pyenv/bin/supervisorctl" ]; then
    SUPERVISORCTL="/www/server/panel/pyenv/bin/supervisorctl"
fi

if [ -n "$SUPERVISORCTL" ]; then
    # 确保配置目录存在
    SUPERVISOR_CONF_DIR="/etc/supervisor/conf.d"
    mkdir -p "$SUPERVISOR_CONF_DIR"

    SUPERVISOR_CONF="${SUPERVISOR_CONF_DIR}/larahub-queue-${SITE_NAME}.conf"

    # 检测PHP路径
    PHP_BIN="/usr/bin/php"
    if [ -f "/www/server/php/82/bin/php" ]; then
        PHP_BIN="/www/server/php/82/bin/php"
    fi

    # 生成队列Worker配置
    cat > "$SUPERVISOR_CONF" <<EOF
[program:larahub-queue-${SITE_NAME}]
process_name=%(program_name)s_%(process_num)02d
command=${PHP_BIN} ${SITE_PATH}/larahub/artisan queue:work database --queue=default --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www
numprocs=1
redirect_stderr=true
stdout_logfile=${SITE_PATH}/larahub/storage/logs/queue-worker.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=5
stopwaitsecs=3600
EOF

    echo "✓ 队列Worker配置已生成"

    # 重载Supervisor配置
    if [[ "$SUPERVISORCTL" == *"panel/pyenv"* ]]; then
        systemctl restart supervisord 2>/dev/null || /etc/init.d/supervisord restart 2>/dev/null || true
        sleep 3
    else
        $SUPERVISORCTL reread 2>/dev/null || true
        $SUPERVISORCTL update 2>/dev/null || true
        sleep 2
        $SUPERVISORCTL start "larahub-queue-${SITE_NAME}:*" 2>/dev/null || true
    fi

    echo "✓ 队列Worker已启动"
else
    echo "⚠ 警告: Supervisor未安装，跳过队列配置"
fi

# 12. 首次执行文章采集
echo "[12/12] 首次执行文章采集..."
cd "$SITE_PATH/larahub"
sudo -u www php artisan fetch:article >> storage/logs/fetch.log 2>&1 &
echo "✓ 文章采集已在后台执行"

echo ""
echo "=========================================="
echo "✓ 资讯站部署完成!"
echo "=========================================="
echo "网站: http://$DOMAIN"
echo "Git分支: $BRANCH"
if [ -n "$VERTICAL_FIELD" ]; then
    echo "垂直领域: $VERTICAL_FIELD"
fi
echo ""
