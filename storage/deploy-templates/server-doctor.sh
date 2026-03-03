#!/bin/bash
# 服务器环境预检脚本
# 参数:
#   $1: bootstrap 版本号
#   $2: PHP 版本号（可选，默认 82）

set +e

BOOTSTRAP_VERSION="${1:-v1}"
PHP_VERSION="${2:-82}"
MARKER_PATH="/www/wwwroot/larahub/bootstrap-${BOOTSTRAP_VERSION}.done"

# 优先使用宝塔专用 PHP 二进制，避免检查到错误的系统 PHP
BT_PHP="/www/server/php/${PHP_VERSION}/bin/php"
if [ -f "$BT_PHP" ]; then
    PHP_CMD="$BT_PHP"
else
    PHP_CMD="php"
fi

missing_items=()

check_command() {
    local command_name="$1"
    local item_name="$2"

    if ! command -v "$command_name" >/dev/null 2>&1; then
        missing_items+=("$item_name")
    fi
}

check_command "git" "git"
check_command "composer" "composer"
check_command "node" "nodejs"
check_command "npm" "npm"

# PHP 检查：优先用宝塔专用路径
if [ -f "$BT_PHP" ] || command -v php >/dev/null 2>&1; then
    if ! "$PHP_CMD" -m 2>/dev/null | grep -qi '^fileinfo$'; then
        missing_items+=("php-ext-fileinfo")
    fi

    "$PHP_CMD" -r "exit(function_exists('proc_open') ? 0 : 1);" >/dev/null 2>&1
    if [ $? -ne 0 ]; then
        missing_items+=("php-func-proc_open")
    fi

    "$PHP_CMD" -r "exit(function_exists('putenv') ? 0 : 1);" >/dev/null 2>&1
    if [ $? -ne 0 ]; then
        missing_items+=("php-func-putenv")
    fi
else
    missing_items+=("php")
fi

MARKER_EXISTS=0
if [ -f "$MARKER_PATH" ]; then
    MARKER_EXISTS=1
fi

READY=0
ERROR_MSG=""

# fileinfo 缺失不阻塞部署（部署脚本已有 --ignore-platform-req 兜底）
# 只统计其他关键项是否缺失
critical_missing_count=0
for item in "${missing_items[@]}"; do
    if [ "$item" != "php-ext-fileinfo" ]; then
        critical_missing_count=$((critical_missing_count + 1))
    fi
done

if [ "$critical_missing_count" -eq 0 ] && [ "$MARKER_EXISTS" -eq 1 ]; then
    READY=1
elif [ "$critical_missing_count" -eq 0 ] && [ "$MARKER_EXISTS" -eq 0 ]; then
    ERROR_MSG="marker_missing"
fi

MISSING_CSV=""
if [ ${#missing_items[@]} -gt 0 ]; then
    MISSING_CSV=$(IFS=','; echo "${missing_items[*]}")
fi

echo "__LARAHUB_READY__=${READY}"
echo "__LARAHUB_MISSING__=${MISSING_CSV}"
echo "__LARAHUB_MARKER__=${MARKER_EXISTS}"
echo "__LARAHUB_BOOTSTRAP_VERSION__=${BOOTSTRAP_VERSION}"
echo "__LARAHUB_ERROR__=${ERROR_MSG}"
