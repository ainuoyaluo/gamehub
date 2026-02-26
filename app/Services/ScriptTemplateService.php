<?php

namespace App\Services;

class ScriptTemplateService
{
    /**
     * 获取所有可用的脚本模板
     */
    public static function getTemplates(): array
    {
        return [
            'laravel' => [
                'name' => 'Laravel 项目',
                'deploy' => self::getLaravelDeployTemplate(),
                'update' => self::getLaravelUpdateTemplate(),
                'delete' => self::getLaravelDeleteTemplate(),
            ],
            'laravel-news' => [
                'name' => 'Laravel 资讯类项目',
                'deploy' => self::getLaravelNewsDeployTemplate(),
                'update' => self::getLaravelNewsUpdateTemplate(),
                'delete' => self::getLaravelNewsDeleteTemplate(),
            ],
            'thinkphp' => [
                'name' => 'ThinkPHP 项目',
                'deploy' => self::getThinkPHPDeployTemplate(),
                'update' => self::getThinkPHPUpdateTemplate(),
                'delete' => self::getThinkPHPDeleteTemplate(),
            ],
            'wordpress' => [
                'name' => 'WordPress 项目',
                'deploy' => self::getWordPressDeployTemplate(),
                'update' => self::getWordPressUpdateTemplate(),
                'delete' => self::getWordPressDeleteTemplate(),
            ],
            'static' => [
                'name' => '静态网站',
                'deploy' => self::getStaticDeployTemplate(),
                'update' => self::getStaticUpdateTemplate(),
                'delete' => self::getStaticDeleteTemplate(),
            ],
        ];
    }

    /**
     * 根据项目类型获取模板
     */
    public static function getTemplateByType(string $type): ?array
    {
        $templates = self::getTemplates();

        return $templates[$type] ?? null;
    }

    // ==================== Laravel 项目模板 ====================

    private static function getLaravelDeployTemplate(): string
    {
        return <<<'BASH'
#!/bin/bash
set -e

DOMAIN=$1
WEB_ROOT="/www/wwwroot/$DOMAIN"

echo "========================================"
echo "开始创建 Laravel 网站: $DOMAIN"
echo "========================================"

# 1. 创建网站目录
echo "[1/6] 创建网站目录..."
mkdir -p "$WEB_ROOT"
cd "$WEB_ROOT"

# 2. 克隆代码
echo "[2/6] 克隆 Git 仓库..."
# git clone <repository-url> .

# 3. 安装依赖
echo "[3/6] 安装 Composer 依赖..."
composer install --no-dev --optimize-autoloader

# 4. 配置环境
echo "[4/6] 配置环境文件..."
cp .env.example .env
php artisan key:generate

# 5. 数据库迁移
echo "[5/6] 执行数据库迁移..."
php artisan migrate --force

# 6. 优化缓存
echo "[6/6] 优化缓存..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "✓ Laravel 网站创建成功: $DOMAIN"
BASH;
    }

    private static function getLaravelUpdateTemplate(): string
    {
        return <<<'BASH'
#!/bin/bash
set -e

DOMAIN=$1
WEB_ROOT="/www/wwwroot/$DOMAIN"

echo "========================================"
echo "开始更新 Laravel 网站: $DOMAIN"
echo "========================================"

cd "$WEB_ROOT"

# 1. 拉取最新代码
echo "[1/5] 拉取最新代码..."
git pull origin master

# 2. 安装依赖
echo "[2/5] 更新 Composer 依赖..."
composer install --no-dev --optimize-autoloader

# 3. 数据库迁移
echo "[3/5] 执行数据库迁移..."
php artisan migrate --force

# 4. 清除缓存
echo "[4/5] 清除旧缓存..."
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# 5. 优化缓存
echo "[5/5] 重新生成缓存..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "✓ Laravel 网站更新成功: $DOMAIN"
BASH;
    }

    private static function getLaravelDeleteTemplate(): string
    {
        return <<<'BASH'
#!/bin/bash
set -e

DOMAIN=$1
WEB_ROOT="/www/wwwroot/$DOMAIN"

echo "========================================"
echo "开始删除 Laravel 网站: $DOMAIN"
echo "========================================"

# 1. 备份数据库
echo "[1/3] 备份数据库..."
# mysqldump -u user -p database > backup.sql

# 2. 删除网站目录
echo "[2/3] 删除网站目录..."
if [ -d "$WEB_ROOT" ]; then
    rm -rf "$WEB_ROOT"
    echo "✓ 网站目录已删除"
else
    echo "⚠ 网站目录不存在"
fi

# 3. 清理配置
echo "[3/3] 清理相关配置..."
# 清理 Nginx/Apache 配置等

echo "✓ Laravel 网站删除成功: $DOMAIN"
BASH;
    }

    // ==================== Laravel 资讯类项目模板 ====================

    private static function getLaravelNewsDeployTemplate(): string
    {
        return self::getLaravelDeployTemplate();
    }

    private static function getLaravelNewsUpdateTemplate(): string
    {
        return <<<'BASH'
#!/bin/bash
set -e

DOMAIN=$1
WEB_ROOT="/www/wwwroot/$DOMAIN"

echo "========================================"
echo "开始更新 Laravel 资讯站: $DOMAIN"
echo "========================================"

cd "$WEB_ROOT"

# 1. 拉取最新代码
echo "[1/6] 拉取最新代码..."
git pull origin master

# 2. 安装依赖
echo "[2/6] 更新 Composer 依赖..."
composer install --no-dev --optimize-autoloader

# 3. 数据库迁移
echo "[3/6] 执行数据库迁移..."
php artisan migrate --force

# 4. 更新文章缓存
echo "[4/6] 更新文章缓存..."
php artisan cache:clear

# 5. 清除旧缓存
echo "[5/6] 清除配置缓存..."
php artisan config:clear
php artisan route:clear
php artisan view:clear

# 6. 优化缓存
echo "[6/6] 重新生成缓存..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "✓ Laravel 资讯站更新成功: $DOMAIN"
BASH;
    }

    private static function getLaravelNewsDeleteTemplate(): string
    {
        return self::getLaravelDeleteTemplate();
    }

    // ==================== ThinkPHP 项目模板 ====================

    private static function getThinkPHPDeployTemplate(): string
    {
        return <<<'BASH'
#!/bin/bash
set -e

DOMAIN=$1
WEB_ROOT="/www/wwwroot/$DOMAIN"

echo "========================================"
echo "开始创建 ThinkPHP 网站: $DOMAIN"
echo "========================================"

# 1. 创建网站目录
echo "[1/5] 创建网站目录..."
mkdir -p "$WEB_ROOT"
cd "$WEB_ROOT"

# 2. 克隆代码
echo "[2/5] 克隆 Git 仓库..."
# git clone <repository-url> .

# 3. 安装依赖
echo "[3/5] 安装 Composer 依赖..."
composer install --no-dev

# 4. 配置权限
echo "[4/5] 设置目录权限..."
chmod -R 755 "$WEB_ROOT"
chmod -R 777 "$WEB_ROOT/runtime"

# 5. 配置环境
echo "[5/5] 配置环境文件..."
cp .env.example .env

echo "✓ ThinkPHP 网站创建成功: $DOMAIN"
BASH;
    }

    private static function getThinkPHPUpdateTemplate(): string
    {
        return <<<'BASH'
#!/bin/bash
set -e

DOMAIN=$1
WEB_ROOT="/www/wwwroot/$DOMAIN"

echo "========================================"
echo "开始更新 ThinkPHP 网站: $DOMAIN"
echo "========================================"

cd "$WEB_ROOT"

# 1. 拉取最新代码
echo "[1/4] 拉取最新代码..."
git pull origin master

# 2. 安装依赖
echo "[2/4] 更新 Composer 依赖..."
composer install --no-dev

# 3. 清除缓存
echo "[3/4] 清除运行时缓存..."
rm -rf runtime/cache/*
rm -rf runtime/log/*
rm -rf runtime/temp/*

# 4. 设置权限
echo "[4/4] 更新目录权限..."
chmod -R 777 "$WEB_ROOT/runtime"

echo "✓ ThinkPHP 网站更新成功: $DOMAIN"
BASH;
    }

    private static function getThinkPHPDeleteTemplate(): string
    {
        return <<<'BASH'
#!/bin/bash
set -e

DOMAIN=$1
WEB_ROOT="/www/wwwroot/$DOMAIN"

echo "========================================"
echo "开始删除 ThinkPHP 网站: $DOMAIN"
echo "========================================"

if [ -d "$WEB_ROOT" ]; then
    rm -rf "$WEB_ROOT"
    echo "✓ ThinkPHP 网站删除成功: $DOMAIN"
else
    echo "⚠ 网站目录不存在: $WEB_ROOT"
fi
BASH;
    }

    // ==================== WordPress 项目模板 ====================

    private static function getWordPressDeployTemplate(): string
    {
        return <<<'BASH'
#!/bin/bash
set -e

DOMAIN=$1
WEB_ROOT="/www/wwwroot/$DOMAIN"

echo "========================================"
echo "开始创建 WordPress 网站: $DOMAIN"
echo "========================================"

# 1. 创建网站目录
echo "[1/4] 创建网站目录..."
mkdir -p "$WEB_ROOT"
cd "$WEB_ROOT"

# 2. 下载 WordPress
echo "[2/4] 下载 WordPress..."
wget https://wordpress.org/latest.tar.gz
tar -xzf latest.tar.gz --strip-components=1
rm latest.tar.gz

# 3. 配置权限
echo "[3/4] 设置目录权限..."
chmod -R 755 "$WEB_ROOT"
chmod -R 777 "$WEB_ROOT/wp-content"

# 4. 配置文件
echo "[4/4] 创建配置文件..."
cp wp-config-sample.php wp-config.php

echo "✓ WordPress 网站创建成功: $DOMAIN"
echo "请手动配置 wp-config.php 中的数据库信息"
BASH;
    }

    private static function getWordPressUpdateTemplate(): string
    {
        return <<<'BASH'
#!/bin/bash
set -e

DOMAIN=$1
WEB_ROOT="/www/wwwroot/$DOMAIN"

echo "========================================"
echo "开始更新 WordPress 网站: $DOMAIN"
echo "========================================"

cd "$WEB_ROOT"

# 1. 备份
echo "[1/3] 备份当前版本..."
tar -czf "../${DOMAIN}_backup_$(date +%Y%m%d_%H%M%S).tar.gz" .

# 2. 更新核心文件
echo "[2/3] 更新 WordPress 核心..."
# wp core update --allow-root

# 3. 更新插件
echo "[3/3] 更新插件..."
# wp plugin update --all --allow-root

echo "✓ WordPress 网站更新成功: $DOMAIN"
BASH;
    }

    private static function getWordPressDeleteTemplate(): string
    {
        return <<<'BASH'
#!/bin/bash
set -e

DOMAIN=$1
WEB_ROOT="/www/wwwroot/$DOMAIN"

echo "========================================"
echo "开始删除 WordPress 网站: $DOMAIN"
echo "========================================"

if [ -d "$WEB_ROOT" ]; then
    # 备份后删除
    echo "[1/2] 创建最终备份..."
    tar -czf "/tmp/${DOMAIN}_final_backup_$(date +%Y%m%d_%H%M%S).tar.gz" -C "$WEB_ROOT" .

    echo "[2/2] 删除网站目录..."
    rm -rf "$WEB_ROOT"
    echo "✓ WordPress 网站删除成功: $DOMAIN"
else
    echo "⚠ 网站目录不存在: $WEB_ROOT"
fi
BASH;
    }

    // ==================== 静态网站模板 ====================

    private static function getStaticDeployTemplate(): string
    {
        return <<<'BASH'
#!/bin/bash
set -e

DOMAIN=$1
WEB_ROOT="/www/wwwroot/$DOMAIN"

echo "========================================"
echo "开始创建静态网站: $DOMAIN"
echo "========================================"

# 1. 创建网站目录
echo "[1/3] 创建网站目录..."
mkdir -p "$WEB_ROOT"
cd "$WEB_ROOT"

# 2. 克隆代码
echo "[2/3] 克隆 Git 仓库..."
# git clone <repository-url> .

# 3. 设置权限
echo "[3/3] 设置目录权限..."
chmod -R 755 "$WEB_ROOT"

echo "✓ 静态网站创建成功: $DOMAIN"
BASH;
    }

    private static function getStaticUpdateTemplate(): string
    {
        return <<<'BASH'
#!/bin/bash
set -e

DOMAIN=$1
WEB_ROOT="/www/wwwroot/$DOMAIN"

echo "========================================"
echo "开始更新静态网站: $DOMAIN"
echo "========================================"

cd "$WEB_ROOT"

# 1. 拉取最新代码
echo "[1/2] 拉取最新代码..."
git pull origin master

# 2. 构建静态文件(如果需要)
echo "[2/2] 构建静态文件..."
# npm install && npm run build

echo "✓ 静态网站更新成功: $DOMAIN"
BASH;
    }

    private static function getStaticDeleteTemplate(): string
    {
        return <<<'BASH'
#!/bin/bash
set -e

DOMAIN=$1
WEB_ROOT="/www/wwwroot/$DOMAIN"

echo "========================================"
echo "开始删除静态网站: $DOMAIN"
echo "========================================"

if [ -d "$WEB_ROOT" ]; then
    rm -rf "$WEB_ROOT"
    echo "✓ 静态网站删除成功: $DOMAIN"
else
    echo "⚠ 网站目录不存在: $WEB_ROOT"
fi
BASH;
    }
}
