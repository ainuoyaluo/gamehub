#!/bin/bash
# Laravel 资讯站部署脚本
# 用法: ./laravel-news-create.sh 域名 分支名 Git仓库地址(HTTPS) [垂直领域] [Git用户名] [Git密码] [宝塔面板URL] [宝塔API Key]
# 示例: ./laravel-news-create.sh news.example.com master https://git.example.com/repo.git finance username password https://1.2.3.4:8888 api_key

set -e

DOMAIN="$1"
BRANCH="${2:-master}"
GIT_REPO="$3"
VERTICAL_FIELD="${4:-}"
GIT_USERNAME="$5"
GIT_PASSWORD="$6"
BT_PANEL_URL="$7"
BT_API_KEY="$8"

if [ -z "$DOMAIN" ] || [ -z "$BRANCH" ] || [ -z "$GIT_REPO" ]; then
    echo "用法: $0 域名 分支名 Git仓库地址(HTTPS) [垂直领域] [Git用户名] [Git密码] [宝塔面板URL] [宝塔API Key]" >&2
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
echo "部署资讯站: $DOMAIN"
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

# 1. 清理默认文件（宝塔 API 已创建网站）
echo "[1/14] 清理默认文件..."
cd "$SITE_PATH"
rm -f 404.html index.html .htaccess
timeout 5 chattr -i .user.ini 2>/dev/null || true
rm -f .user.ini

# 2. 检查并安装 Git
echo "[2/14] 检查 Git 环境..."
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
echo "[3/14] 克隆代码"
git clone -b "$BRANCH" "$GIT_REPO" .
# 添加到 Git 安全目录，避免所有权警告
git config --global --add safe.directory "$SITE_PATH"
echo "✓ 代码已克隆到: $SITE_PATH"

# 4. 配置网站运行目录为 /public
echo "[4/14] 配置网站运行目录..."
NGINX_CONF="/www/server/panel/vhost/nginx/${DOMAIN}.conf"
if [ -f "$NGINX_CONF" ]; then
    sed -i "s|root $SITE_PATH;|root $SITE_PATH/public;|g" "$NGINX_CONF"
    echo "✓ Nginx 根目录已设置为: $SITE_PATH/public"
else
    echo "⚠ 警告: Nginx配置文件不存在: $NGINX_CONF" >&2
fi

# 5. 配置Laravel伪静态
echo "[5/14] 配置伪静态..."
REWRITE_CONF="/www/server/panel/vhost/rewrite/${DOMAIN}.conf"
cat > "$REWRITE_CONF" <<'EOF'
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
EOF

# 6. 重载Nginx
echo "[6/14] 重载Nginx..."
nginx -t && nginx -s reload

# 7. 配置环境
echo "[7/14] 配置环境..."
cp .env.example .env
# 配置数据库连接(使用域名作为数据库名、用户名和密码)
sed -i "s/DB_DATABASE=.*/DB_DATABASE=$DOMAIN/" .env
sed -i "s/DB_USERNAME=.*/DB_USERNAME=$DOMAIN/" .env
sed -i "s/DB_PASSWORD=.*/DB_PASSWORD=$DOMAIN/" .env

# 8. 安装后端依赖
echo "[8/14] 安装后端依赖..."
# 检查并启用 fileinfo 扩展,解禁必要的 PHP 函数
PHP_VERSION="82"  # PHP 8.2
PHP_INI="/www/server/php/${PHP_VERSION}/etc/php.ini"
if [ -f "$PHP_INI" ]; then
    PHP_CHANGED=0

    # 启用 fileinfo 扩展
    echo "检查 fileinfo 扩展..."
    # 检查扩展是否已加载
    if ! php -m | grep -q "fileinfo"; then
        echo "通过宝塔 API 安装 fileinfo 扩展..."

        # 如果提供了宝塔面板信息，则调用 API 安装
        if [ -n "$BT_PANEL_URL" ] && [ -n "$BT_API_KEY" ]; then
            # 调用宝塔面板 API 安装 fileinfo 扩展
            echo "正在提交安装任务..."
            INSTALL_RESULT=$(curl -s -X POST "${BT_PANEL_URL}/files?action=InstallSoft" \
                -H "Content-Type: application/x-www-form-urlencoded" \
                -d "name=fileinfo" \
                -d "version=82" \
                -d "type=1" \
                2>/dev/null || echo "")

            if [ -n "$INSTALL_RESULT" ]; then
                echo "安装任务已提交到宝塔面板队列"

                # 等待安装完成（最多等待 60 秒）
                echo "等待扩展安装完成..."
                for i in {1..12}; do
                    sleep 5
                    if php -m | grep -q "fileinfo"; then
                        echo "✓ fileinfo 扩展安装成功"
                        break
                    fi
                    echo "等待中... ($((i*5))秒)"
                done

                # 最终检查
                if ! php -m | grep -q "fileinfo"; then
                    echo "⚠ fileinfo 扩展安装超时或失败，将在 Composer 安装时跳过此要求"
                fi
            else
                echo "⚠ 调用宝塔 API 失败"
            fi
        else
            echo "⚠ 未提供宝塔面板信息，跳过 fileinfo 扩展安装"
        fi
    else
        echo "✓ fileinfo 扩展已启用"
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
        # 等待 PHP-FPM 完全重启
        sleep 3
        echo "✓ PHP 配置已优化"

        # 验证 fileinfo 扩展是否成功加载
        if php -m | grep -q "fileinfo"; then
            echo "✓ fileinfo 扩展已成功加载"
        else
            echo "⚠ 警告: fileinfo 扩展加载失败，但继续部署"
        fi
    else
        echo "✓ PHP 函数已解禁，跳过重启"
    fi
fi

# 更新 Composer 到最新版本
echo "更新 Composer..."
composer self-update 2>/dev/null || true

# 安装依赖（如果 fileinfo 扩展不可用，则忽略平台要求）
echo "安装 Composer 依赖..."
if php -m | grep -q "fileinfo"; then
    COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction
else
    echo "⚠ fileinfo 扩展未加载，使用 --ignore-platform-req=ext-fileinfo"
    COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --ignore-platform-req=ext-fileinfo
fi
php artisan key:generate

# 9. 编译前端资源
echo "[9/14] 编译前端资源..."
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
        # 编译前端资源(使用 Laravel Mix)
        npm run production
        echo "✓ 前端资源编译完成"
    fi
else
    echo "⚠ 未找到 package.json,跳过前端编译"
fi

# 10. 权限设置
echo "[10/14] 设置权限..."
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

# 11. 数据库迁移
echo "[11/14] 数据库迁移..."
php artisan migrate --seed
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 12. 设置站点垂直领域（可选）
if [ -n "$VERTICAL_FIELD" ]; then
    echo "[12/14] 设置站点垂直领域: $VERTICAL_FIELD"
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
    echo "[12/14] 跳过垂直领域设置"
fi

# 13. 配置队列Worker
echo "[13/14] 配置队列Worker..."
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
command=${PHP_BIN} ${SITE_PATH}/artisan queue:work database --queue=default --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www
numprocs=1
redirect_stderr=true
stdout_logfile=${SITE_PATH}/storage/logs/queue-worker.log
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

# 14. 首次执行文章采集
echo "[14/14] 首次执行文章采集..."
cd "$SITE_PATH"
sudo -u www php artisan fetch:article >> storage/logs/fetch.log 2>&1 &
echo "✓ 文章采集已在后台执行"

echo ""
echo "=========================================="
echo "✓ 资讯站部署完成!"
echo "=========================================="
echo "网站: http://$DOMAIN"
echo "Git分支: $BRANCH"
echo "网站目录: $SITE_PATH"
echo "运行目录: $SITE_PATH/public"
if [ -n "$VERTICAL_FIELD" ]; then
    echo "垂直领域: $VERTICAL_FIELD"
fi
echo ""
