#!/bin/bash
# Laravel 资讯站删除脚本
# 注意: 网站目录和数据库由宝塔 API 自动删除
# 此脚本仅负责清理残留资源（Supervisor配置等）

set -e

DOMAIN="$1"

if [ -z "$DOMAIN" ]; then
    echo "用法: $0 域名" >&2
    exit 1
fi

# 去除空格
DOMAIN=$(echo "$DOMAIN" | xargs)
SITE_NAME=$(echo "$DOMAIN" | sed 's/\..*//')

echo "=========================================="
echo "清理资讯站残留资源: $DOMAIN"
echo "=========================================="

# 停止并删除 Supervisor 配置
SUPERVISORCTL=""
if command -v supervisorctl &> /dev/null; then
    SUPERVISORCTL="supervisorctl"
elif [ -f "/www/server/panel/pyenv/bin/supervisorctl" ]; then
    SUPERVISORCTL="/www/server/panel/pyenv/bin/supervisorctl"
fi

if [ -n "$SUPERVISORCTL" ]; then
    echo "停止并删除 Supervisor 配置..."

    # 停止队列 Worker(忽略错误)
    $SUPERVISORCTL stop "larahub-queue-${SITE_NAME}:*" 2>/dev/null || true

    # 删除队列 Worker 配置文件
    QUEUE_CONF="/etc/supervisor/conf.d/larahub-queue-${SITE_NAME}.conf"
    if [ -f "$QUEUE_CONF" ]; then
        rm -f "$QUEUE_CONF"
        echo "✓ 已删除配置文件: $QUEUE_CONF"
    else
        echo "⚠ 配置文件不存在: $QUEUE_CONF"
    fi

    # 重载 Supervisor 配置(忽略错误)
    $SUPERVISORCTL reread 2>/dev/null || true
    $SUPERVISORCTL update 2>/dev/null || true
    echo "✓ Supervisor 配置已重载"
else
    echo "⚠ Supervisor 未安装，跳过配置清理"
fi

echo ""
echo "=========================================="
echo "✓ 残留资源清理完成!"
echo "=========================================="
echo "已清理内容："
echo "- Supervisor 队列配置: larahub-queue-${SITE_NAME}.conf"
echo ""
echo "注意: 网站目录、数据库和宝塔面板记录由系统自动删除"
echo "=========================================="
