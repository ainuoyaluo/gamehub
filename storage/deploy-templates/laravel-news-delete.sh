#!/bin/bash
# Laravel 资讯站删除脚本
# 用法: ./laravel-news-delete.sh 域名
# 示例: ./laravel-news-delete.sh news.example.com

set -e

DOMAIN="$1"

if [ -z "$DOMAIN" ]; then
    echo "用法: $0 域名" >&2
    exit 1
fi

# 去除空格
DOMAIN=$(echo "$DOMAIN" | xargs)

WEBROOT="/www/wwwroot"
SITE_PATH="$WEBROOT/$DOMAIN"

echo "=========================================="
echo "删除资讯站: $DOMAIN"
echo "=========================================="

# 检查网站目录是否存在
if [ ! -d "$SITE_PATH" ]; then
    echo "⚠ 警告: 网站目录不存在: $SITE_PATH"
    echo "继续清理其他资源..."
fi

# 1. 停止并删除Supervisor配置
SITE_NAME=$(echo "$DOMAIN" | sed 's/\..*//')

# 检查Supervisor是否可用
SUPERVISORCTL=""
if command -v supervisorctl &> /dev/null; then
    SUPERVISORCTL="supervisorctl"
elif [ -f "/www/server/panel/pyenv/bin/supervisorctl" ]; then
    SUPERVISORCTL="/www/server/panel/pyenv/bin/supervisorctl"
fi

# 停止Supervisor进程
if [ -n "$SUPERVISORCTL" ]; then
    echo "[1/3] 停止Supervisor进程..."

    # 停止队列Worker
    if $SUPERVISORCTL status "larahub-queue-${SITE_NAME}:*" &>/dev/null; then
        $SUPERVISORCTL stop "larahub-queue-${SITE_NAME}:*" 2>/dev/null || true
        echo "✓ 已停止队列Worker进程"
    fi

    # 删除队列Worker配置
    QUEUE_CONF="/etc/supervisor/conf.d/larahub-queue-${SITE_NAME}.conf"
    if [ -f "$QUEUE_CONF" ]; then
        rm -f "$QUEUE_CONF"
        echo "✓ 队列Worker配置已删除"
    fi

    # 重载Supervisor配置
    $SUPERVISORCTL reread 2>/dev/null || true
    $SUPERVISORCTL update 2>/dev/null || true
    echo "✓ Supervisor配置已重载"
else
    echo "[1/3] 跳过Supervisor清理（未安装）"
fi

# 2. 删除网站目录
if [ -d "$SITE_PATH" ]; then
    echo "[2/3] 删除网站目录: $SITE_PATH"

    # 先尝试解除文件保护属性
    if [ -f "$SITE_PATH/.user.ini" ]; then
        timeout 5 chattr -i "$SITE_PATH/.user.ini" 2>/dev/null || true
    fi

    # 递归解除larahub目录下的所有保护属性
    if [ -d "$SITE_PATH/larahub" ]; then
        find "$SITE_PATH/larahub" -name ".user.ini" -exec timeout 5 chattr -i {} \; 2>/dev/null || true
    fi

    # 强制删除目录
    rm -rf "$SITE_PATH"

    # 再次检查目录是否还存在
    if [ -d "$SITE_PATH" ]; then
        echo "✗ 删除网站目录失败: $SITE_PATH" >&2
        echo "可能的原因:" >&2
        echo "  1. 文件被锁定或正在使用" >&2
        echo "  2. 权限不足" >&2
        echo "  3. 文件系统保护属性未解除" >&2
        exit 1
    else
        echo "✓ 网站目录删除完成"
    fi
else
    echo "[2/3] 网站目录不存在，无需删除"
fi

# 3. 清理其他资源
echo "[3/3] 清理其他资源..."

# 从采集队列中移除站点（如果存在）
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
QUEUE_FILE="$SCRIPT_DIR/collect-queue.txt"
if [ -f "$QUEUE_FILE" ]; then
    grep -v "^${DOMAIN}$" "$QUEUE_FILE" > "${QUEUE_FILE}.tmp" 2>/dev/null || true
    mv "${QUEUE_FILE}.tmp" "$QUEUE_FILE"
    echo "✓ 已从采集队列中移除"
fi

echo ""
echo "=========================================="
echo "✓ 资讯站删除完成!"
echo "=========================================="
echo "已清理内容："
echo "- 网站目录: $SITE_PATH"
echo "- Supervisor配置: larahub-queue-${SITE_NAME}.conf"
echo "- 采集队列记录"
echo ""
echo "注意: 宝塔面板中的网站和数据库将由系统自动删除"
echo ""
