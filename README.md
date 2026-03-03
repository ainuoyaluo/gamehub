# WebDeploy - Web 部署管理系统

基于 Laravel 11 + Livewire 3 构建的可视化 Web 部署管理平台，通过 SSH 远程管理服务器、配置项目并一键部署网站。

## 功能特性

- **服务器管理** — 添加和管理多台服务器，支持 SSH 密码认证
- **项目配置** — 管理 Git 仓库、部署脚本、环境变量等项目配置
- **一键部署** — 通过队列异步执行创建、更新、删除三类部署操作
- **实时日志** — 部署过程实时记录，可查看完整操作日志
- **多项目类型** — 支持 Laravel、ThinkPHP、WordPress、静态网站等

## 技术栈

| 组件 | 版本 |
|------|------|
| PHP | 8.2+ |
| Laravel | 11.x |
| Livewire + Volt | 3.x / 1.x |
| Tailwind CSS | 3.x |
| Alpine.js | 3.x |
| phpseclib (SSH) | 3.0 |
| 数据库 | SQLite / MySQL |

---

## 生产环境部署指南

### 一、服务器环境要求

- PHP 8.2+ 及以下扩展：`pdo`、`mbstring`、`openssl`、`fileinfo`、`curl`、`zip`
- Composer 2.x
- Node.js 18+ & npm
- Nginx / Apache
- SQLite 或 MySQL 5.7+

### 二、获取代码

```bash
git clone <仓库地址> /var/www/webdeploy
cd /var/www/webdeploy
```

### 三、安装依赖

```bash
# 安装 PHP 依赖（生产模式，跳过开发包）
composer install --no-dev --optimize-autoloader --no-interaction

# 安装前端依赖并构建
npm install
npm run build
```

### 四、配置环境变量

```bash
# 复制环境配置文件
cp .env.example .env

# 生成应用密钥
php artisan key:generate
```

然后编辑 `.env` 文件，修改以下关键配置：

```env
APP_NAME="WebDeploy"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

# 时区（推荐设置为服务器时区）
APP_TIMEZONE=Asia/Shanghai

# 数据库（生产推荐 MySQL）
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=webdeploy
DB_USERNAME=webdeploy_user
DB_PASSWORD=your_strong_password

# 队列（必须使用 database 或 redis，不能用 sync）
QUEUE_CONNECTION=database

# 日志
LOG_CHANNEL=daily
LOG_LEVEL=warning
```

### 五、初始化数据库

```bash
# 运行数据库迁移
php artisan migrate --force

# （可选）创建管理员账号
php artisan tinker
# >>> \App\Models\User::create(['name' => '管理员', 'email' => 'admin@example.com', 'password' => bcrypt('your_password')]);
```

### 六、配置缓存（生产优化）

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

### 七、设置文件权限

```bash
chown -R www-data:www-data /var/www/webdeploy
chmod -R 755 /var/www/webdeploy
chmod -R 775 /var/www/webdeploy/storage
chmod -R 775 /var/www/webdeploy/bootstrap/cache
```

### 八、配置 Nginx

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/webdeploy/public;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

### 九、配置队列 Worker

队列 Worker 负责异步执行部署任务，**必须保持运行**。

#### 方法一：宝塔面板 UI 添加（推荐）

1. 登录宝塔面板 → **软件商店** → 已安装 → 找到 **Supervisor** → 点击**设置**
2. 点击**添加守护进程**，填写以下内容：

| 字段 | 填写内容 |
|------|---------|
| 名称 | `webdeploy-worker` |
| 运行目录 | `/www/wwwroot/你的域名` |
| 启动命令 | `php artisan queue:work --sleep=3 --tries=1 --max-time=3600` |
| 进程数量 | `2` |
| 运行用户 | `www` |

3. 点击**确定**，Supervisor 会自动生成配置并启动进程

#### 方法二：手动上传配置文件

项目中已提供配置文件 `supervisor/webdeploy-worker.conf`，将其上传至服务器后执行：

```bash
# 复制到 Supervisor 配置目录
cp /www/wwwroot/你的域名/supervisor/webdeploy-worker.conf /etc/supervisor/conf.d/

# 重载配置并启动
supervisorctl reread
supervisorctl update
supervisorctl start webdeploy-worker:*
```

配置文件内容如下，**注意将路径替换为实际项目路径**：

```ini
[program:webdeploy-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /www/wwwroot/你的域名/artisan queue:work --sleep=3 --tries=1 --max-time=3600
directory=/www/wwwroot/你的域名
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www
numprocs=2
redirect_stderr=true
stdout_logfile=/www/wwwroot/你的域名/storage/logs/worker.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=5
stopwaitsecs=3600
```

#### 验证运行状态

```bash
supervisorctl status
# 预期输出：
# webdeploy-worker:webdeploy-worker_00   RUNNING
# webdeploy-worker:webdeploy-worker_01   RUNNING
```

#### 更新代码后重启 Worker

```bash
# 部署新代码后执行，让 Worker 加载最新代码（不会中断正在执行的任务）
php artisan queue:restart
```

### 十、配置定时任务（可选）

```bash
# 编辑 crontab
crontab -e -u www-data

# 添加以下行
* * * * * cd /var/www/webdeploy && php artisan schedule:run >> /dev/null 2>&1
```

---

## 使用说明

### 1. 添加服务器

进入 **服务器管理** → 新增服务器，填写：
- 服务器名称（便于识别）
- IP 地址 / 主机名
- SSH 端口（默认 22）
- SSH 用户名（通常为 `root`）
- SSH 密码
- 宝塔面板地址和 API Key（如有）

> 添加后可点击「环境检测」验证服务器环境，点击「初始化环境」自动安装部署所需依赖。

### 2. 配置项目

进入 **项目管理** → 新增项目，填写：
- 项目名称和类型（Laravel / WordPress / 静态等）
- Git 仓库地址和认证方式（SSH 密钥 / HTTPS 用户名密码）
- 默认部署分支
- 部署脚本（创建/更新/删除）

### 3. 创建网站并部署

进入 **网站管理** → 新增网站：
- 选择目标服务器和项目
- 填写域名
- 点击「部署」执行首次创建

### 4. 查看部署日志

在网站列表或部署记录中可查看每次部署的完整日志输出，便于排查问题。

---

## 远程服务器要求

被管理的目标服务器需满足：

- 已安装宝塔面板（推荐）或手动配置 Nginx/PHP 环境
- 部署脚本存放于 `/root/deploy-scripts/`（路径可在 `config/deploy.php` 修改）
- SSH 端口开放，允许本系统服务器连接

---

## 配置说明

主要配置项位于 `config/deploy.php`：

| 配置项 | 默认值 | 说明 |
|--------|--------|------|
| `ssh_timeout` | 90 | SSH 连接超时（秒） |
| `deploy_scripts_path` | `/root/deploy-scripts` | 远程脚本目录 |
| `log_retention_days` | 90 | 部署日志保留天数 |
| `environment.php_version` | `82` | 目标服务器 PHP 版本 |
| `environment.node_major_version` | `20` | 目标服务器 Node.js 版本 |
| `process.timeout` | 600 | 部署进程最大超时（秒） |

---

## 常见问题

**Q: 部署任务一直处于 `pending` 状态？**
A: 队列 Worker 未运行。检查 Supervisor 状态或手动运行 `php artisan queue:work`。

**Q: SSH 连接失败？**
A: 检查服务器 IP、端口、用户名密码是否正确；确认防火墙允许 SSH 连接。

**Q: 部署失败，提示 `proc_open() has been disabled`？**
A: 宝塔面板禁用了该函数，需在 PHP 配置中从 `disable_functions` 中移除 `proc_open` 和 `putenv`。

**Q: 前端样式丢失？**
A: 运行 `npm run build` 重新编译前端资源；确认 Nginx 正确指向 `public/` 目录。

---

## 开发环境快速启动

```bash
# 安装依赖
composer install
npm install

# 配置环境
cp .env.example .env
php artisan key:generate
php artisan migrate

# 启动服务（同时启动 PHP 服务器、前端和队列）
php artisan serve &
npm run dev &
php artisan queue:listen --tries=1
```

---

## License

MIT
