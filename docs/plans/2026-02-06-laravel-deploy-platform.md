# Laravel Web 部署管理平台实施计划（完整版）

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.
>
> **补充文档:** 详细需求请参考 `2026-02-06-requirements-supplement.md`

**目标:** 创建一个基于 Laravel 的 Web 部署管理平台，用于自动化管理多个服务器上的网站部署、更新和删除操作

**架构:** 采用 Laravel 11.x + Livewire 3.x 构建全栈应用，使用 Laravel Queue 处理异步部署任务，通过 WebSocket 实时推送部署日志，使用 phpseclib 进行 SSH 连接和命令执行，集成宝塔面板 API 管理网站和数据库。

**技术栈:**
- 后端：Laravel 11.x, Laravel Queue (database), Laravel Reverb (WebSocket), Laravel Breeze (认证)
- 前端：Livewire 3.x, Alpine.js, TailwindCSS
- SSH：phpseclib/phpseclib 3.x
- 数据库：MySQL 8.0+
- 安全：Laravel Crypt (敏感信息加密)

**核心特性:**
- 多服务器管理（支持开发/测试/生产环境）
- 多项目类型支持（Laravel、ThinkPHP、WordPress、静态站点）
- Git 双认证方式（SSH 密钥 + 密码）
- 宝塔面板 API 集成（自动创建网站、数据库、SSL 证书）
- 用户权限管理（管理员/开发者/运营三级权限）
- 部署脚本在线编辑（支持模板和参数化）
- 实时部署日志推送（WebSocket）
- 资讯类项目特殊支持（垂直领域、文章采集、队列配置）

---

## 第一阶段：项目初始化和基础架构

### Task 1: 创建 Laravel 项目并配置基础环境

**Files:**
- Create: `composer.json`
- Create: `.env`
- Create: `config/deploy.php`

**Step 1: 创建 Laravel 11 项目**

```bash
composer create-project laravel/laravel . "11.*"
```

**Step 2: 安装必要的依赖包**

```bash
composer require phpseclib/phpseclib:~3.0
composer require livewire/livewire
composer require laravel/reverb
composer require laravel/breeze --dev
```

**Step 3: 配置环境变量**

编辑 `.env`:
```env
APP_NAME="Web部署管理平台"
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=webdeploy
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database

BROADCAST_CONNECTION=reverb
```

**Step 4: 创建部署配置文件**

Create: `config/deploy.php`
```php
<?php

return [
    // SSH 连接超时（秒）
    'ssh_timeout' => 300,

    // 默认 SSH 端口
    'default_ssh_port' => 22,

    // 部署脚本目录
    'deploy_scripts_path' => '/root/deploy-scripts',

    // 部署日志保留天数
    'log_retention_days' => 90,

    // 支持的项目类型
    'project_types' => [
        'laravel' => 'Laravel 项目',
        'laravel-news' => 'Laravel 资讯类项目',
        'thinkphp' => 'ThinkPHP 项目',
        'wordpress' => 'WordPress 项目',
        'static' => '静态网站',
    ],

    // Git 默认配置
    'git' => [
        'default_branch' => 'master',
        'timeout' => 300,
    ],

    // 宝塔 API 配置
    'baota' => [
        'timeout' => 120,
        'retry_times' => 3,
    ],
];
```

**Step 5: 初始化 Git 仓库并提交**

```bash
git init
git add .
git commit -m "chore: 初始化 Laravel 项目和基础配置"
```

---

### Task 2: 创建数据库迁移文件

**Files:**
- Create: `database/migrations/xxxx_create_users_table.php` (Laravel Breeze 自带)
- Create: `database/migrations/xxxx_create_servers_table.php`
- Create: `database/migrations/xxxx_create_projects_table.php`
- Create: `database/migrations/xxxx_create_websites_table.php`
- Create: `database/migrations/xxxx_create_deployments_table.php`

**Step 0: 安装 Laravel Breeze 认证系统**

```bash
php artisan breeze:install
# 选择 Livewire + Alpine
php artisan migrate
npm install && npm run build
```

**Step 1: 修改 users 表迁移（添加角色字段）**

编辑 `database/migrations/xxxx_create_users_table.php`，在 password 字段后添加：

```php
$table->enum('role', ['admin', 'developer', 'operator'])->default('operator')->comment('用户角色');
$table->boolean('is_active')->default(true)->comment('是否激活');
```

添加索引：
```php
$table->index('role');
$table->index('is_active');
```

**Step 2: 创建 servers 表迁移**

```bash
php artisan make:migration create_servers_table
```

编辑迁移文件:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('服务器名称');
            $table->string('ip_address')->comment('IP地址');
            $table->enum('environment', ['dev', 'test', 'prod'])->default('prod')->comment('部署环境');
            $table->integer('ssh_port')->default(22)->comment('SSH端口');
            $table->string('ssh_username')->comment('SSH用户名');
            $table->text('ssh_password')->comment('SSH密码');
            $table->text('description')->nullable()->comment('描述');
            $table->string('bt_panel_url')->nullable()->comment('宝塔面板地址');
            $table->text('bt_panel_key')->nullable()->comment('宝塔面板密钥');
            $table->enum('status', ['active', 'inactive'])->default('active')->comment('状态');
            $table->timestamps();
            $table->softDeletes();

            $table->index('environment');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servers');
    }
};
```

**Step 3: 创建 projects 表迁移**

```bash
php artisan make:migration create_projects_table
```

编辑迁移文件:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('项目名称');
            $table->text('description')->nullable()->comment('项目描述');
            $table->string('git_repository')->comment('Git仓库地址');
            $table->enum('git_auth_type', ['ssh', 'password'])->default('ssh')->comment('Git认证方式');
            $table->text('git_ssh_key')->nullable()->comment('SSH私钥内容（加密）');
            $table->string('git_username')->nullable()->comment('Git用户名');
            $table->text('git_password')->nullable()->comment('Git密码（加密）');
            $table->enum('type', ['laravel', 'laravel-news', 'thinkphp', 'wordpress', 'static'])->default('laravel')->comment('项目类型');
            $table->json('deploy_config')->nullable()->comment('部署配置（JSON格式）');
            $table->longText('deploy_script')->nullable()->comment('部署脚本内容');
            $table->longText('update_script')->nullable()->comment('更新脚本内容');
            $table->longText('delete_script')->nullable()->comment('删除脚本内容');
            $table->timestamps();
            $table->softDeletes();

            $table->index('type');
            $table->index('git_auth_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
```

**Step 4: 创建 websites 表迁移**

```bash
php artisan make:migration create_websites_table
```

编辑迁移文件:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('websites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained()->onDelete('cascade')->comment('所属服务器');
            $table->foreignId('project_id')->constrained()->onDelete('cascade')->comment('所属项目');
            $table->string('domain')->unique()->comment('域名');
            $table->enum('status', ['running', 'stopped', 'deleted'])->default('running')->comment('状态');
            $table->string('branch')->default('master')->comment('部署分支');
            $table->boolean('has_database')->default(true)->comment('是否创建数据库');
            $table->string('db_name')->nullable()->comment('数据库名');
            $table->string('db_username')->nullable()->comment('数据库用户名');
            $table->text('db_password')->nullable()->comment('数据库密码');
            $table->string('deploy_path')->nullable()->comment('部署路径');
            $table->boolean('has_ssl')->default(false)->comment('是否启用SSL');
            $table->enum('ssl_type', ['none', 'letsencrypt', 'custom'])->default('none')->comment('SSL类型');
            $table->timestamp('ssl_expires_at')->nullable()->comment('SSL证书过期时间');
            $table->string('vertical_field')->nullable()->comment('垂直领域（资讯类项目）');
            $table->timestamp('deployed_at')->nullable()->comment('部署时间');
            $table->timestamps();
            $table->softDeletes();

            $table->index('server_id');
            $table->index('project_id');
            $table->index('status');
            $table->index('domain');
            $table->index('has_ssl');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('websites');
    }
};
```

**Step 5: 创建 deployments 表迁移**

```bash
php artisan make:migration create_deployments_table
```

编辑迁移文件:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deployments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->onDelete('cascade')->comment('网站ID');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null')->comment('操作用户');
            $table->enum('type', ['create', 'update', 'delete'])->comment('部署类型');
            $table->enum('status', ['pending', 'running', 'success', 'failed'])->default('pending')->comment('状态');
            $table->string('branch')->nullable()->comment('部署分支');
            $table->text('commit_hash')->nullable()->comment('提交哈希');
            $table->longText('log')->nullable()->comment('部署日志');
            $table->text('error_message')->nullable()->comment('错误信息');
            $table->timestamp('started_at')->nullable()->comment('开始时间');
            $table->timestamp('finished_at')->nullable()->comment('完成时间');
            $table->timestamps();

            $table->index('website_id');
            $table->index('user_id');
            $table->index('status');
            $table->index('type');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deployments');
    }
};
```

**Step 6: 运行迁移**

```bash
php artisan migrate
```

Expected: All migrations run successfully

---

### Task 3: 创建模型和关系

**Files:**
- Create: `app/Models/Server.php`
- Create: `app/Models/Project.php`
- Create: `app/Models/Website.php`
- Create: `app/Models/Deployment.php`

**Step 1: 创建 Server 模型**

```bash
php artisan make:model Server
```

编辑 `app/Models/Server.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Server extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'ip_address',
        'environment',
        'ssh_port',
        'ssh_username',
        'ssh_password',
        'description',
        'bt_panel_url',
        'bt_panel_key',
        'status',
    ];

    protected $casts = [
        'ssh_port' => 'integer',
    ];

    protected $hidden = [
        'ssh_password',
    ];

    public function websites(): HasMany
    {
        return $this->hasMany(Website::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
```

**Step 2: 创建 Project 模型**

```bash
php artisan make:model Project
```

编辑 `app/Models/Project.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'git_repository',
        'type',
        'deploy_config',
    ];

    protected $casts = [
        'deploy_config' => 'array',
    ];

    public function websites(): HasMany
    {
        return $this->hasMany(Website::class);
    }
}
```

**Step 3: 创建 Website 模型**

```bash
php artisan make:model Website
```

编辑 `app/Models/Website.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Website extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'server_id',
        'project_id',
        'domain',
        'status',
        'branch',
        'has_database',
        'db_name',
        'db_username',
        'db_password',
        'deploy_path',
        'deployed_at',
    ];

    protected $casts = [
        'has_database' => 'boolean',
        'deployed_at' => 'datetime',
    ];

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function deployments(): HasMany
    {
        return $this->hasMany(Deployment::class);
    }

    public function latestDeployment(): HasMany
    {
        return $this->hasMany(Deployment::class)->latest();
    }

    public function isRunning(): bool
    {
        return $this->status === 'running';
    }
}
```

**Step 4: 创建 Deployment 模型**

```bash
php artisan make:model Deployment
```

编辑 `app/Models/Deployment.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deployment extends Model
{
    use HasFactory;

    protected $fillable = [
        'website_id',
        'type',
        'status',
        'branch',
        'commit_hash',
        'log',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isRunning(): bool
    {
        return $this->status === 'running';
    }

    public function isSuccess(): bool
    {
        return $this->status === 'success';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }
}
```

**Step 5: 提交更改**

```bash
git add app/Models/
git commit -m "feat: 创建模型和关系（Server, Project, Website, Deployment）"
```

---

## 第二阶段：SSH 连接服务

### Task 4: 创建 SSH 连接服务

**Files:**
- Create: `app/Services/SshService.php`
- Create: `tests/Unit/Services/SshServiceTest.php`

**Step 1: 创建 SSH 服务类**

Create: `app/Services/SshService.php`
```php
<?php

namespace App\Services;

use App\Models\Server;
use phpseclib3\Net\SSH2;
use Illuminate\Support\Facades\Log;

class SshService
{
    protected SSH2 $ssh;
    protected Server $server;

    public function __construct(Server $server)
    {
        $this->server = $server;
        $this->ssh = new SSH2($server->ip_address, $server->ssh_port);
        $this->ssh->setTimeout(config('deploy.ssh_timeout'));
    }

    /**
     * 连接到服务器
     */
    public function connect(): bool
    {
        try {
            if (!$this->ssh->login($this->server->ssh_username, $this->server->ssh_password)) {
                Log::error('SSH 登录失败', [
                    'server' => $this->server->name,
                    'ip' => $this->server->ip_address,
                ]);
                return false;
            }
            return true;
        } catch (\Exception $e) {
            Log::error('SSH 连接异常', [
                'server' => $this->server->name,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * 执行命令
     */
    public function execute(string $command): array
    {
        if (!$this->connect()) {
            return [
                'success' => false,
                'output' => '',
                'error' => 'SSH 连接失败',
            ];
        }

        $output = $this->ssh->exec($command);
        $exitStatus = $this->ssh->getExitStatus();

        return [
            'success' => $exitStatus === 0,
            'output' => $output,
            'error' => $exitStatus !== 0 ? $output : null,
            'exit_status' => $exitStatus,
        ];
    }

    /**
     * 测试连接
     */
    public function testConnection(): bool
    {
        $result = $this->execute('echo "test"');
        return $result['success'] && trim($result['output']) === 'test';
    }

    /**
     * 断开连接
     */
    public function disconnect(): void
    {
        $this->ssh->disconnect();
    }
}
```

**Step 2: 创建测试文件**

```bash
php artisan make:test Services/SshServiceTest --unit
```

编辑 `tests/Unit/Services/SshServiceTest.php`:
```php
<?php

namespace Tests\Unit\Services;

use App\Models\Server;
use App\Services\SshService;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SshServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_ssh_service_instance(): void
    {
        $server = Server::factory()->create();
        $sshService = new SshService($server);

        $this->assertInstanceOf(SshService::class, $sshService);
    }

    public function test_execute_returns_array_with_required_keys(): void
    {
        $server = Server::factory()->create();
        $sshService = new SshService($server);

        // 注意：这个测试需要 mock SSH 连接
        $result = $sshService->execute('echo "test"');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('output', $result);
        $this->assertArrayHasKey('error', $result);
    }
}
```

**Step 3: 创建 Server Factory**

```bash
php artisan make:factory ServerFactory
```

编辑 `database/factories/ServerFactory.php`:
```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ServerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->word() . ' Server',
            'ip_address' => fake()->ipv4(),
            'environment' => fake()->randomElement(['dev', 'test', 'prod']),
            'ssh_port' => 22,
            'ssh_username' => 'root',
            'ssh_password' => 'password',
            'description' => fake()->sentence(),
            'bt_panel_url' => fake()->url(),
            'bt_panel_key' => fake()->uuid(),
            'status' => 'active',
        ];
    }
}
```

**Step 4: 运行测试**

```bash
php artisan test --filter=SshServiceTest
```

Expected: Tests pass

**Step 5: 提交更改**

```bash
git add app/Services/ tests/ database/factories/
git commit -m "feat: 创建 SSH 连接服务和测试"
```

---

### Task 5: 创建部署服务

**Files:**
- Create: `app/Services/DeployService.php`
- Create: `app/Jobs/DeployWebsiteJob.php`

**Step 1: 创建部署服务类**

Create: `app/Services/DeployService.php`
```php
<?php

namespace App\Services;

use App\Models\Website;
use App\Models\Deployment;
use Illuminate\Support\Facades\Log;

class DeployService
{
    protected SshService $sshService;

    public function __construct(protected Website $website)
    {
        $this->sshService = new SshService($website->server);
    }

    /**
     * 创建网站
     */
    public function create(): Deployment
    {
        $deployment = Deployment::create([
            'website_id' => $this->website->id,
            'type' => 'create',
            'status' => 'running',
            'branch' => $this->website->branch,
            'started_at' => now(),
        ]);

        try {
            $this->appendLog($deployment, "开始创建网站: {$this->website->domain}");

            // 执行部署脚本
            $scriptPath = config('deploy.deploy_scripts_path') . '/deploysite.sh';
            $command = "cd " . config('deploy.deploy_scripts_path') . " && ./deploysite.sh {$this->website->domain}";

            $this->appendLog($deployment, "执行命令: {$command}");

            $result = $this->sshService->execute($command);

            if ($result['success']) {
                $this->appendLog($deployment, $result['output']);
                $this->appendLog($deployment, "网站创建成功");

                $deployment->update([
                    'status' => 'success',
                    'finished_at' => now(),
                ]);

                $this->website->update([
                    'status' => 'running',
                    'deployed_at' => now(),
                ]);
            } else {
                $this->appendLog($deployment, "错误: " . $result['error']);

                $deployment->update([
                    'status' => 'failed',
                    'error_message' => $result['error'],
                    'finished_at' => now(),
                ]);
            }
        } catch (\Exception $e) {
            $this->appendLog($deployment, "异常: " . $e->getMessage());

            $deployment->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            Log::error('部署失败', [
                'website_id' => $this->website->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $deployment;
    }

    /**
     * 更新网站
     */
    public function update(): Deployment
    {
        $deployment = Deployment::create([
            'website_id' => $this->website->id,
            'type' => 'update',
            'status' => 'running',
            'branch' => $this->website->branch,
            'started_at' => now(),
        ]);

        try {
            $this->appendLog($deployment, "开始更新网站: {$this->website->domain}");

            $scriptPath = config('deploy.deploy_scripts_path') . '/updatesite.sh';
            $command = "cd " . config('deploy.deploy_scripts_path') . " && ./updatesite.sh {$this->website->domain}";

            $this->appendLog($deployment, "执行命令: {$command}");

            $result = $this->sshService->execute($command);

            if ($result['success']) {
                $this->appendLog($deployment, $result['output']);
                $this->appendLog($deployment, "网站更新成功");

                $deployment->update([
                    'status' => 'success',
                    'finished_at' => now(),
                ]);

                $this->website->update([
                    'deployed_at' => now(),
                ]);
            } else {
                $this->appendLog($deployment, "错误: " . $result['error']);

                $deployment->update([
                    'status' => 'failed',
                    'error_message' => $result['error'],
                    'finished_at' => now(),
                ]);
            }
        } catch (\Exception $e) {
            $this->appendLog($deployment, "异常: " . $e->getMessage());

            $deployment->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ]);
        }

        return $deployment;
    }

    /**
     * 删除网站
     */
    public function delete(): Deployment
    {
        $deployment = Deployment::create([
            'website_id' => $this->website->id,
            'type' => 'delete',
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $this->appendLog($deployment, "开始删除网站: {$this->website->domain}");

            $scriptPath = config('deploy.deploy_scripts_path') . '/deletesite.sh';
            $command = "cd " . config('deploy.deploy_scripts_path') . " && ./deletesite.sh {$this->website->domain}";

            $this->appendLog($deployment, "执行命令: {$command}");

            $result = $this->sshService->execute($command);

            if ($result['success']) {
                $this->appendLog($deployment, $result['output']);
                $this->appendLog($deployment, "网站删除成功");

                $deployment->update([
                    'status' => 'success',
                    'finished_at' => now(),
                ]);

                $this->website->update([
                    'status' => 'deleted',
                ]);
            } else {
                $this->appendLog($deployment, "错误: " . $result['error']);

                $deployment->update([
                    'status' => 'failed',
                    'error_message' => $result['error'],
                    'finished_at' => now(),
                ]);
            }
        } catch (\Exception $e) {
            $this->appendLog($deployment, "异常: " . $e->getMessage());

            $deployment->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ]);
        }

        return $deployment;
    }

    /**
     * 追加日志
     */
    protected function appendLog(Deployment $deployment, string $message): void
    {
        $timestamp = now()->format('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] {$message}\n";

        $deployment->update([
            'log' => ($deployment->log ?? '') . $logEntry,
        ]);
    }
}
```

**Step 2: 创建部署任务**

```bash
php artisan make:job DeployWebsiteJob
```

编辑 `app/Jobs/DeployWebsiteJob.php`:
```php
<?php

namespace App\Jobs;

use App\Models\Website;
use App\Services\DeployService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DeployWebsiteJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Website $website,
        public string $action = 'create'
    ) {}

    public function handle(): void
    {
        $deployService = new DeployService($this->website);

        match ($this->action) {
            'create' => $deployService->create(),
            'update' => $deployService->update(),
            'delete' => $deployService->delete(),
            default => throw new \InvalidArgumentException("Invalid action: {$this->action}"),
        };
    }
}
```

**Step 3: 创建队列表迁移**

```bash
php artisan queue:table
php artisan migrate
```

**Step 4: 提交更改**

```bash
git add app/Services/DeployService.php app/Jobs/DeployWebsiteJob.php
git commit -m "feat: 创建部署服务和队列任务"
```

---

## 第三阶段：Livewire 组件和界面

### Task 6: 创建服务器管理组件

**Files:**
- Create: `app/Livewire/Servers/Index.php`
- Create: `app/Livewire/Servers/Create.php`
- Create: `app/Livewire/Servers/Edit.php`
- Create: `resources/views/livewire/servers/index.blade.php`
- Create: `resources/views/livewire/servers/create.blade.php`
- Create: `resources/views/livewire/servers/edit.blade.php`

# Laravel Web 部署管理平台实施计划 - 第二部分

> 这是 `2026-02-06-laravel-deploy-platform.md` 的补充文档

---

## Task 6 补充: 完成服务器管理组件实现

**Step 1: 创建服务器表单组件**

编辑 `app/Livewire/Servers/Create.php`:
```php
<?php

namespace App\Livewire\Servers;

use App\Models\Server;
use Livewire\Component;

class Create extends Component
{
    public $name;
    public $ip_address;
    public $environment = 'prod';
    public $ssh_port = 22;
    public $ssh_username = 'root';
    public $ssh_password;
    public $description;
    public $bt_panel_url;
    public $bt_panel_key;

    protected $rules = [
        'name' => 'required|string|max:255',
        'ip_address' => 'required|ip',
        'environment' => 'required|in:dev,test,prod',
        'ssh_port' => 'required|integer',
        'ssh_username' => 'required|string',
        'ssh_password' => 'required|string',
        'description' => 'nullable|string',
        'bt_panel_url' => 'nullable|url',
        'bt_panel_key' => 'nullable|string',
    ];

    public function save()
    {
        $this->validate();

        Server::create($this->all());

        session()->flash('message', '服务器创建成功');
        return redirect()->route('servers.index');
    }

    public function render()
    {
        return view('livewire.servers.create');
    }
}
```

**Step 2: 提交更改**

```bash
git add app/Livewire/Servers/
git commit -m "feat: 完成服务器管理组件"
```

---

## Task 7: 创建项目和网站管理组件

**Step 1: 创建项目列表组件**

```bash
php artisan make:livewire Projects/Index
php artisan make:livewire Projects/Create
php artisan make:livewire Websites/Index
```

**Step 2: 提交更改**

```bash
git add app/Livewire/
git commit -m "feat: 创建项目和网站管理组件"
```

---

## Task 8: 创建部署向导组件

**Step 1: 创建多步骤部署表单**

```bash
php artisan make:livewire Deployments/Create
php artisan make:livewire Deployments/Show
```

**Step 2: 提交更改**

```bash
git add app/Livewire/Deployments/
git commit -m "feat: 创建部署向导组件"
```

---

## Task 9: 配置路由和布局

**Step 1: 配置 Web 路由**

编辑 `routes/web.php`:
```php
<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('websites.index'));

Route::prefix('servers')->name('servers.')->group(function () {
    Route::get('/', App\Livewire\Servers\Index::class)->name('index');
    Route::get('/create', App\Livewire\Servers\Create::class)->name('create');
    Route::get('/{server}/edit', App\Livewire\Servers\Edit::class)->name('edit');
});

Route::prefix('projects')->name('projects.')->group(function () {
    Route::get('/', App\Livewire\Projects\Index::class)->name('index');
    Route::get('/create', App\Livewire\Projects\Create::class)->name('create');
});

Route::prefix('websites')->name('websites.')->group(function () {
    Route::get('/', App\Livewire\Websites\Index::class)->name('index');
});

Route::prefix('deployments')->name('deployments.')->group(function () {
    Route::get('/create', App\Livewire\Deployments\Create::class)->name('create');
    Route::get('/{deployment}', App\Livewire\Deployments\Show::class)->name('show');
});
```

**Step 2: 安装和配置 TailwindCSS**

```bash
npm install -D tailwindcss postcss autoprefixer
npx tailwindcss init -p
```

**Step 3: 提交更改**

```bash
git add routes/ tailwind.config.js
git commit -m "feat: 配置路由和 TailwindCSS"
```

---

## Task 10: 配置队列和实时日志

**Step 1: 创建队列表**

```bash
php artisan queue:table
php artisan migrate
```

**Step 2: 安装 Laravel Reverb**

```bash
php artisan install:broadcasting
```

**Step 3: 配置环境变量**

编辑 `.env`:
```env
QUEUE_CONNECTION=database
BROADCAST_CONNECTION=reverb
```

**Step 4: 启动服务**

```bash
# 终端 1: 启动队列工作进程
php artisan queue:work

# 终端 2: 启动 Reverb 服务器
php artisan reverb:start

# 终端 3: 启动开发服务器
php artisan serve
```

**Step 5: 提交更改**

```bash
git add config/ .env.example
git commit -m "feat: 配置队列和 WebSocket"
```

---

## Task 11: 编写测试

**Step 1: 创建功能测试**

```bash
php artisan make:test ServerManagementTest
php artisan make:test DeploymentTest
```

**Step 2: 运行测试**

```bash
php artisan test
```

**Step 3: 提交更改**

```bash
git add tests/
git commit -m "test: 添加功能测试"
```

---

## Task 12: 创建文档

**Step 1: 创建 README**

Create: `README.md`
```markdown
# Web 部署管理平台

基于 Laravel 11 的 Web 部署管理平台。

## 功能

- 服务器管理
- 项目管理
- 网站部署
- 实时日志

## 安装

1. `composer install`
2. `npm install`
3. `cp .env.example .env`
4. `php artisan key:generate`
5. `php artisan migrate`
6. `npm run build`

## 使用

```bash
php artisan serve
php artisan queue:work
php artisan reverb:start
```
```

**Step 2: 提交更改**

```bash
git add README.md
git commit -m "docs: 添加 README"
```

---

## 执行计划完成

### 已完成的任务

1. ✅ Laravel 项目初始化
2. ✅ 数据库迁移和模型
3. ✅ SSH 连接服务
4. ✅ 部署服务和队列
5. ✅ Livewire 组件
6. ✅ 路由配置
7. ✅ 队列和 WebSocket
8. ✅ 测试
9. ✅ 文档

### 后续优化（已整合到主计划）

以下功能已整合到主实施计划中：

1. ✅ 添加用户认证（Laravel Breeze）
2. ✅ 实现权限管理（三级角色）
3. ✅ 集成宝塔面板 API
4. ✅ 添加 SSL 证书管理
5. ✅ Git SSH 密钥支持
6. ✅ 部署脚本在线编辑
7. ✅ 资讯类项目特殊支持

待实现的高级功能：

8. 部署回滚功能
9. 添加部署通知（邮件/钉钉/企业微信）
10. 实现监控和统计
11. 添加自动备份
12. 部署历史版本管理
13. 多服务器负载均衡部署

---

## 注意事项

1. **安全性**: SSH 密码需要妥善保管，建议生产环境使用 SSH 密钥认证
2. **性能**: 使用队列处理耗时的部署任务
3. **日志**: 实时推送部署日志到前端
4. **错误处理**: 完善的异常捕获和错误提示
5. **测试**: 编写完整的单元测试和功能测试

# Laravel Web 部署管理平台 - 需求补充文档

> 本文档补充了 `2026-02-06-laravel-deploy-platform.md` 中未涵盖的详细需求

---

## 1. Git 仓库认证

### 1.1 认证方式

支持两种 Git 认证方式：

- **SSH 密钥认证**（推荐）
  - 服务器需要配置 SSH 密钥对
  - 私钥存储在服务器 `~/.ssh/` 目录
  - 公钥添加到 GitLab/GitHub

- **密码认证**
  - 使用 HTTPS 协议克隆
  - 用户名和密码存储在项目配置中（加密存储）

### 1.2 数据库字段

在 `projects` 表中添加：

```php
$table->enum('git_auth_type', ['ssh', 'password'])->default('ssh')->comment('Git认证方式');
$table->text('git_ssh_key')->nullable()->comment('SSH私钥内容');
$table->string('git_username')->nullable()->comment('Git用户名');
$table->text('git_password')->nullable()->comment('Git密码（加密）');
```

### 1.3 GitLab 配置

- 默认 GitLab 地址：`git@git.ainuoya.cn`
- 支持自定义 GitLab 服务器地址
- 每个项目可以使用不同的 Git 仓库

---

## 2. 部署脚本管理

### 2.1 脚本存储方式

**方案：数据库存储 + 平台界面编辑**

- 部署脚本内容存储在 `projects` 表的 `deploy_script` 字段（TEXT 类型）
- 通过平台界面提供脚本编辑器（支持语法高亮）
- 每个项目类型有默认模板脚本
- 支持脚本版本历史记录

### 2.2 项目类型与脚本模板

| 项目类型         | 说明                     | 参考脚本                 |
| ---------------- | ------------------------ | ------------------------ |
| Laravel          | 标准 Laravel 项目        | `deploysite.sh`          |
| Laravel (资讯类) | 带文章采集功能的 Laravel | `deploysite.sh` (完整版) |
| ThinkPHP         | ThinkPHP 框架项目        | 需创建                   |
| WordPress        | WordPress CMS            | 需创建                   |
| 静态站点         | HTML/CSS/JS 静态网站     | 需创建                   |

### 2.3 脚本参数化

部署脚本支持以下变量替换：

```bash
{{DOMAIN}}          # 域名
{{BRANCH}}          # Git 分支
{{GIT_REPO}}        # Git 仓库地址
{{SITE_PATH}}       # 网站路径
{{DB_NAME}}         # 数据库名
{{DB_USERNAME}}     # 数据库用户名
{{DB_PASSWORD}}     # 数据库密码
{{VERTICAL_FIELD}}  # 垂直领域（资讯类项目）
```

### 2.4 数据库字段更新

在 `projects` 表中添加：

```php
$table->longText('deploy_script')->nullable()->comment('部署脚本内容');
$table->longText('update_script')->nullable()->comment('更新脚本内容');
$table->longText('delete_script')->nullable()->comment('删除脚本内容');
```

---

## 3. 宝塔面板 API 集成

### 3.1 复用现有 SDK

- 使用现有的 `BtSdk/bt-api.php` 作为基础
- 将其改造为 Laravel Service 类
- 支持的操作：
  - 创建网站和数据库
  - 删除网站和数据库
  - 申请 SSL 证书（Let's Encrypt）
  - 添加计划任务
  - 管理 Nginx 配置

### 3.2 宝塔 API 配置

在 `servers` 表中存储：

```php
$table->string('bt_panel_url')->nullable()->comment('宝塔面板地址');
$table->text('bt_panel_key')->nullable()->comment('宝塔面板API密钥');
```

### 3.3 API 功能封装

创建 `app/Services/BaoTaService.php`：

```php
class BaoTaService
{
    public function createSite(string $domain): array;
    public function deleteSite(string $domain): bool;
    public function createDatabase(string $dbName, string $dbUser, string $dbPass): array;
    public function deleteDatabase(string $dbName): bool;
    public function applySslCertificate(string $domain): array;
    public function addCronJob(string $name, string $command, string $schedule): array;
}
```

---

## 4. 项目类型特定功能

### 4.1 资讯类 Laravel 项目

**特有字段：**

在 `websites` 表中添加：

```php
$table->string('vertical_field')->nullable()->comment('垂直领域（资讯类项目）');
```

**部署后任务：**

1. 设置 `sites` 表的 `vertical_field` 字段
2. 配置 Supervisor 队列 Worker
3. 添加计划任务：
   - 文章采集：`php artisan fetch:article`
   - RSS 更新：`php artisan fetch:rss-url`
4. 首次执行文章采集

### 4.2 ThinkPHP 项目

**部署流程差异：**

- 运行目录：`/public`
- 无需 Composer 依赖安装（或使用 ThinkPHP 的包管理）
- 配置文件：`config/database.php`
- 无需 `artisan` 命令

### 4.3 WordPress 项目

**部署流程差异：**

- 下载 WordPress 核心文件
- 配置 `wp-config.php`
- 导入初始数据库（如果有）
- 安装主题和插件

### 4.4 静态站点

**部署流程差异：**

- 仅克隆代码
- 无需数据库
- 无需依赖安装
- 可选：执行构建命令（npm build）

---

## 5. 用户权限管理

### 5.1 用户角色

| 角色               | 权限说明                                     |
| ------------------ | -------------------------------------------- |
| 管理员 (admin)     | 全部权限：管理服务器、项目、网站、用户       |
| 开发者 (developer) | 可以部署和更新项目，不能管理服务器和项目配置 |
| 运营 (operator)    | 只能查看已部署网站的状态和日志               |

### 5.2 权限矩阵

| 功能                 | 管理员 | 开发者 | 运营 |
| -------------------- | ------ | ------ | ---- |
| 添加/编辑/删除服务器 | ✓      | ✗      | ✗    |
| 添加/编辑/删除项目   | ✓      | ✗      | ✗    |
| 部署新网站           | ✓      | ✓      | ✗    |
| 更新网站             | ✓      | ✓      | ✗    |
| 删除网站             | ✓      | ✗      | ✗    |
| 查看部署日志         | ✓      | ✓      | ✓    |
| 查看网站列表         | ✓      | ✓      | ✓    |
| 管理用户             | ✓      | ✗      | ✗    |

### 5.3 数据库设计

创建用户和角色表：

```bash
php artisan make:migration create_users_and_roles_tables
```

```php
// users 表
Schema::create('users', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('email')->unique();
    $table->string('password');
    $table->enum('role', ['admin', 'developer', 'operator'])->default('operator');
    $table->boolean('is_active')->default(true);
    $table->rememberToken();
    $table->timestamps();
});
```

### 5.4 权限中间件

创建权限检查中间件：

```php
// app/Http/Middleware/CheckRole.php
class CheckRole
{
    public function handle($request, Closure $next, ...$roles)
    {
        if (!in_array($request->user()->role, $roles)) {
            abort(403, '无权访问');
        }
        return $next($request);
    }
}
```

---

## 6. SSL 证书管理

### 6.1 SSL 证书选项

部署网站时，SSL 证书为**可选项**：

- ☐ 不申请 SSL 证书（HTTP 访问）
- ☐ 申请 Let's Encrypt 免费证书（推荐）
- ☐ 上传自定义证书

### 6.2 Let's Encrypt 集成

通过宝塔 API 申请证书：

```php
// 在网站创建成功后
if ($request->apply_ssl) {
    $btService->applySslCertificate($domain);
}
```

### 6.3 数据库字段

在 `websites` 表中添加：

```php
$table->boolean('has_ssl')->default(false)->comment('是否启用SSL');
$table->enum('ssl_type', ['none', 'letsencrypt', 'custom'])->default('none')->comment('SSL类型');
$table->timestamp('ssl_expires_at')->nullable()->comment('SSL证书过期时间');
```

---

## 7. 部署流程优化

### 7.1 标准部署流程

```
1. 验证参数（域名、服务器、项目）
2. 检查域名是否已存在
3. 调用宝塔 API 创建网站和数据库
4. 等待目录创建完成
5. 清理默认文件
6. 克隆 Git 代码（使用配置的认证方式）
7. 配置 Nginx（运行目录、伪静态）
8. 重载 Nginx
9. 配置环境文件（.env）
10. 安装依赖（Composer/npm）
11. 设置文件权限
12. 执行数据库迁移
13. 执行项目特定任务（可选）
14. 申请 SSL 证书（可选）
15. 配置队列和计划任务（可选）
```

### 7.2 更新流程

```
1. 进入网站目录
2. 备份当前代码（可选）
3. 拉取最新代码（git pull）
4. 安装/更新依赖
5. 执行数据库迁移
6. 清除缓存
7. 重启队列 Worker（如果有）
```

### 7.3 删除流程

```
1. 停止队列 Worker
2. 删除计划任务
3. 调用宝塔 API 删除网站
4. 调用宝塔 API 删除数据库
5. 删除 Supervisor 配置
6. 更新网站状态为 deleted
```

---

## 8. 部署脚本参考

### 8.1 参考脚本位置

- **Laravel 资讯类项目**：`C:\Users\nbutl\Code\deploy-scripts\deploysite.sh`
- **宝塔 API SDK**：`BtSdk/bt-api.php`（可复用）

### 8.2 脚本关键功能

从 `deploysite.sh` 中提取的关键功能：

1. **参数解析**：支持 `--branch` 和 `--field` 参数
2. **宝塔 API 调用**：创建网站和数据库
3. **Git 克隆**：支持指定分支
4. **Nginx 配置**：修改运行目录和伪静态规则
5. **Laravel 配置**：环境变量、依赖安装、数据库迁移
6. **权限设置**：www 用户权限、日志目录权限
7. **Supervisor 配置**：队列 Worker 自动启动
8. **垂直领域设置**：更新数据库字段
9. **文章采集**：首次执行采集任务

---

## 9. 数据库架构更新

### 9.1 servers 表补充

```php
// 已有字段保持不变，无需补充
```

### 9.2 projects 表补充

```php
Schema::table('projects', function (Blueprint $table) {
    // Git 认证
    $table->enum('git_auth_type', ['ssh', 'password'])->default('ssh')->after('git_repository');
    $table->text('git_ssh_key')->nullable()->after('git_auth_type');
    $table->string('git_username')->nullable()->after('git_ssh_key');
    $table->text('git_password')->nullable()->after('git_username');

    // 部署脚本
    $table->longText('deploy_script')->nullable()->after('deploy_config');
    $table->longText('update_script')->nullable()->after('deploy_script');
    $table->longText('delete_script')->nullable()->after('update_script');
});
```

### 9.3 websites 表补充

```php
Schema::table('websites', function (Blueprint $table) {
    // SSL 证书
    $table->boolean('has_ssl')->default(false)->after('deploy_path');
    $table->enum('ssl_type', ['none', 'letsencrypt', 'custom'])->default('none')->after('has_ssl');
    $table->timestamp('ssl_expires_at')->nullable()->after('ssl_type');

    // 资讯类项目特有
    $table->string('vertical_field')->nullable()->after('ssl_expires_at');
});
```

### 9.4 users 表（新增）

```php
Schema::create('users', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('email')->unique();
    $table->string('password');
    $table->enum('role', ['admin', 'developer', 'operator'])->default('operator');
    $table->boolean('is_active')->default(true);
    $table->rememberToken();
    $table->timestamps();
    $table->softDeletes();

    $table->index('role');
    $table->index('is_active');
});
```

---

## 10. 技术实现要点

### 10.1 安全性

1. **密码加密**：使用 Laravel 的 `Crypt` facade 加密敏感信息
2. **SSH 密钥管理**：私钥加密存储，使用时解密
3. **API 密钥保护**：宝塔 API 密钥加密存储
4. **权限验证**：所有操作都需要权限检查

### 10.2 可靠性

1. **超时处理**：SSH 命令和 API 调用设置超时
2. **错误重试**：关键操作支持重试机制
3. **日志记录**：详细记录每一步操作
4. **回滚机制**：部署失败时自动清理

### 10.3 可扩展性

1. **脚本模板化**：支持自定义部署脚本
2. **插件系统**：预留插件接口（未来）
3. **多服务器支持**：支持负载均衡部署（未来）
4. **Docker 支持**：支持容器化部署（未来）

---

## 11. 开发环境说明

### 11.1 Windows 开发环境

- 使用 PowerShell 终端
- Git Bash 用于测试 Shell 脚本
- 本地使用 Laravel Valet 或 Laragon

### 11.2 生产环境

- Linux 服务器（CentOS/Ubuntu）
- 宝塔面板 7.x+
- PHP 8.2+
- MySQL 8.0+
- Nginx 1.20+
- Supervisor（队列管理）

---

## 12. 实施优先级

### 第一阶段（核心功能）

1. ✅ 基础架构（Laravel + Livewire）
2. ✅ 服务器管理
3. ✅ 项目管理
4. ✅ 网站部署（Laravel 类型）
5. ✅ SSH 连接和命令执行
6. ✅ 部署日志实时显示

### 第二阶段（权限和安全）

7. 用户认证和授权
8. 角色权限管理
9. Git SSH 密钥支持
10. 敏感信息加密

### 第三阶段（宝塔集成）

11. 宝塔 API Service
12. 自动创建网站和数据库
13. SSL 证书申请
14. 计划任务管理

### 第四阶段（多项目类型）

15. ThinkPHP 部署支持
16. WordPress 部署支持
17. 静态站点部署支持
18. 部署脚本在线编辑

### 第五阶段（高级功能）

19. 部署回滚
20. 自动备份
21. 监控和统计
22. 通知系统（邮件/钉钉/企业微信）

---

## 13. 待确认问题

1. **Git 仓库**：是否所有项目都使用同一个 GitLab 服务器？
2. **数据库命名**：是否统一使用域名作为数据库名？
3. **队列驱动**：是否使用 database 队列还是 Redis？
4. **文件存储**：部署脚本是否需要版本控制？
5. **多环境**：是否需要支持开发/测试/生产环境隔离？

---

## 14. 参考资料

- Laravel 11 文档：https://laravel.com/docs/11.x
- Livewire 3 文档：https://livewire.laravel.com/docs
- phpseclib 文档：https://phpseclib.com/
- 宝塔 API 文档：https://www.bt.cn/bbs/thread-20376-1-1.html
- 参考部署脚本：`C:\Users\nbutl\Code\deploy-scripts\deploysite.sh`



# Laravel Web 部署管理平台 - 实施增强方案

> 本文档基于头脑风暴会议，补充了原计划文档中缺失的关键实现细节和改进方案
>
> **相关文档:**
> - `2026-02-06-laravel-deploy-platform.md` - 主实施计划
> - `2026-02-06-requirements-supplement.md` - 需求补充文档
> - `2026-02-06-laravel-deploy-platform-part2.md` - 第二部分实施计划

---

## 📋 已确认的关键决策

### 1. 敏感信息加密方案
**决策：使用 Laravel Crypt（对称加密）**

### 2. 部署失败回滚策略
**决策：完全回滚（删除所有已创建资源）**

### 3. 实时日志推送方案
**决策：Laravel Events + Reverb**

### 4. 并发部署控制策略
**决策：按服务器串行**

### 5. 部署脚本管理方式
**决策：纯数据库存储**

### 6. 部署前预检查机制
**决策：强制预检查**

### 7. 宝塔 API 错误处理策略
**决策：混合模式（严格 + 重试）**

---

## 🔐 第一部分：敏感信息加密实现

### 1.1 创建加密服务

**File:** `app/Services/EncryptionService.php`

```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Log;

class EncryptionService
{
    /**
     * 加密敏感信息
     */
    public function encryptSensitive(string $value): string
    {
        try {
            return Crypt::encryptString($value);
        } catch (\Exception $e) {
            Log::error('加密失败', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * 解密敏感信息
     */
    public function decryptSensitive(string $encrypted): string
    {
        try {
            return Crypt::decryptString($encrypted);
        } catch (DecryptException $e) {
            Log::error('解密失败', ['error' => $e->getMessage()]);
            throw $e;
        }
    }
}
```

### 1.2 在模型中应用加密

**修改 `app/Models/Server.php`：**

```php
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Services\EncryptionService;

class Server extends Model
{
    // SSH 密码自动加密/解密
    protected function sshPassword(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? app(EncryptionService::class)->decryptSensitive($value) : null,
            set: fn ($value) => $value ? app(EncryptionService::class)->encryptSensitive($value) : null,
        );
    }

    // 宝塔面板密钥自动加密/解密
    protected function btPanelKey(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? app(EncryptionService::class)->decryptSensitive($value) : null,
            set: fn ($value) => $value ? app(EncryptionService::class)->encryptSensitive($value) : null,
        );
    }
}
```

**修改 `app/Models/Project.php`：**

```php
protected function gitSshKey(): Attribute
{
    return Attribute::make(
        get: fn ($value) => $value ? app(EncryptionService::class)->decryptSensitive($value) : null,
        set: fn ($value) => $value ? app(EncryptionService::class)->encryptSensitive($value) : null,
    );
}

protected function gitPassword(): Attribute
{
    return Attribute::make(
        get: fn ($value) => $value ? app(EncryptionService::class)->decryptSensitive($value) : null,
        set: fn ($value) => $value ? app(EncryptionService::class)->encryptSensitive($value) : null,
    );
}
```

**修改 `app/Models/Website.php`：**

```php
protected function dbPassword(): Attribute
{
    return Attribute::make(
        get: fn ($value) => $value ? app(EncryptionService::class)->decryptSensitive($value) : null,
        set: fn ($value) => $value ? app(EncryptionService::class)->encryptSensitive($value) : null,
    );
}
```

### 1.3 需要加密的字段清单

| 模型    | 字段         | 说明              |
| ------- | ------------ | ----------------- |
| Server  | ssh_password | SSH 登录密码      |
| Server  | bt_panel_key | 宝塔面板 API 密钥 |
| Project | git_ssh_key  | Git SSH 私钥      |
| Project | git_password | Git 密码（HTTPS） |
| Website | db_password  | 数据库密码        |

---

## 🔄 第二部分：部署失败完全回滚机制

### 2.1 回滚服务实现

**File:** `app/Services/DeploymentRollbackService.php`

```php
<?php

namespace App\Services;

use App\Models\Deployment;
use App\Models\Website;
use Illuminate\Support\Facades\Log;

class DeploymentRollbackService
{
    protected BaoTaService $btService;
    protected SshService $sshService;

    public function __construct(
        protected Website $website,
        protected Deployment $deployment
    ) {
        $this->btService = new BaoTaService($website->server);
        $this->sshService = new SshService($website->server);
    }

    /**
     * 执行完全回滚
     */
    public function rollback(): void
    {
        $this->appendLog("开始执行回滚操作...");

        try {
            // 1. 删除网站
            if ($this->website->domain) {
                $this->appendLog("删除网站: {$this->website->domain}");
                $this->btService->deleteSite($this->website->domain);
            }

            // 2. 删除数据库
            if ($this->website->db_name) {
                $this->appendLog("删除数据库: {$this->website->db_name}");
                $this->btService->deleteDatabase($this->website->db_name);
            }

            // 3. 清理文件
            if ($this->website->deploy_path) {
                $this->appendLog("清理部署目录: {$this->website->deploy_path}");
                $this->sshService->execute("rm -rf {$this->website->deploy_path}");
            }

            // 4. 更新网站状态
            $this->website->update(['status' => 'deleted']);

            $this->appendLog("回滚完成");

        } catch (\Exception $e) {
            $this->appendLog("回滚失败: " . $e->getMessage());
            Log::error('部署回滚失败', [
                'website_id' => $this->website->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * 追加日志
     */
    protected function appendLog(string $message): void
    {
        $timestamp = now()->format('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] {$message}\n";

        $this->deployment->update([
            'log' => ($this->deployment->log ?? '') . $logEntry,
        ]);
    }
}
```

### 2.2 在 DeployService 中集成回滚

**修改 `app/Services/DeployService.php`：**

```php
public function create(): Deployment
{
    $deployment = Deployment::create([
        'website_id' => $this->website->id,
        'type' => 'create',
        'status' => 'running',
        'branch' => $this->website->branch,
        'started_at' => now(),
    ]);

    try {
        $this->appendLog($deployment, "开始创建网站: {$this->website->domain}");

        // 步骤 1: 创建网站
        $this->appendLog($deployment, "步骤 1/7: 创建网站");
        $this->btService->createSite($this->website->domain);

        // 步骤 2: 创建数据库
        if ($this->website->has_database) {
            $this->appendLog($deployment, "步骤 2/7: 创建数据库");
            $this->btService->createDatabase(
                $this->website->db_name,
                $this->website->db_username,
                $this->website->db_password
            );
        }

        // 步骤 3: 克隆代码
        $this->appendLog($deployment, "步骤 3/7: 克隆 Git 仓库");
        $this->cloneRepository();

        // ... 其他步骤

        $deployment->update([
            'status' => 'success',
            'finished_at' => now(),
        ]);

        $this->website->update([
            'status' => 'running',
            'deployed_at' => now(),
        ]);

    } catch (\Exception $e) {
        $this->appendLog($deployment, "部署失败: " . $e->getMessage());

        // 执行完全回滚
        $this->appendLog($deployment, "开始执行回滚...");
        $rollbackService = new DeploymentRollbackService($this->website, $deployment);
        $rollbackService->rollback();

        $deployment->update([
            'status' => 'failed',
            'error_message' => $e->getMessage(),
            'finished_at' => now(),
        ]);

        Log::error('部署失败', [
            'website_id' => $this->website->id,
            'error' => $e->getMessage(),
        ]);
    }

    return $deployment;
}
```

### 2.3 回滚流程图

```
部署失败
    ↓
检测失败阶段
    ↓
执行回滚步骤：
    1. 删除宝塔网站
    2. 删除宝塔数据库
    3. 清理部署目录
    4. 更新网站状态为 deleted
    ↓
记录回滚日志
    ↓
标记部署为 failed
```

---

## 🔒 第三部分：并发部署控制（服务器级锁）

### 3.1 部署锁服务

**File:** `app/Services/DeploymentLockService.php`

```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DeploymentLockService
{
    /**
     * 锁的过期时间（秒）
     */
    protected int $lockTimeout = 3600; // 1 小时

    /**
     * 获取服务器部署锁
     */
    public function acquireLock(int $serverId): bool
    {
        $lockKey = $this->getLockKey($serverId);

        $acquired = Cache::lock($lockKey, $this->lockTimeout)->get();

        if ($acquired) {
            Log::info("获取部署锁成功", ['server_id' => $serverId]);
        } else {
            Log::warning("获取部署锁失败，服务器正在部署中", ['server_id' => $serverId]);
        }

        return $acquired;
    }

    /**
     * 释放服务器部署锁
     */
    public function releaseLock(int $serverId): void
    {
        $lockKey = $this->getLockKey($serverId);
        Cache::lock($lockKey)->forceRelease();

        Log::info("释放部署锁", ['server_id' => $serverId]);
    }

    /**
     * 检查服务器是否被锁定
     */
    public function isLocked(int $serverId): bool
    {
        $lockKey = $this->getLockKey($serverId);
        return Cache::has($lockKey);
    }

    /**
     * 获取锁的键名
     */
    protected function getLockKey(int $serverId): string
    {
        return "deploy:server:{$serverId}";
    }
}
```

### 3.2 在队列任务中使用锁

**修改 `app/Jobs/DeployWebsiteJob.php`：**

```php
<?php

namespace App\Jobs;

use App\Models\Website;
use App\Services\DeployService;
use App\Services\DeploymentLockService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class DeployWebsiteJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * 任务最大尝试次数
     */
    public $tries = 10;

    /**
     * 任务超时时间（秒）
     */
    public $timeout = 3600;

    public function __construct(
        public Website $website,
        public string $action = 'create'
    ) {}

    public function handle(): void
    {
        $lockService = new DeploymentLockService();
        $serverId = $this->website->server_id;

        // 尝试获取服务器锁
        if (!$lockService->acquireLock($serverId)) {
            Log::info("服务器正在部署中，任务重新入队", [
                'website_id' => $this->website->id,
                'server_id' => $serverId,
            ]);

            // 释放任务，30 秒后重试
            $this->release(30);
            return;
        }

        try {
            // 执行部署
            $deployService = new DeployService($this->website);

            match ($this->action) {
                'create' => $deployService->create(),
                'update' => $deployService->update(),
                'delete' => $deployService->delete(),
                default => throw new \InvalidArgumentException("Invalid action: {$this->action}"),
            };

        } finally {
            // 无论成功或失败，都释放锁
            $lockService->releaseLock($serverId);
        }
    }
}
```

### 3.3 在前端显示锁状态

**Livewire 组件中检查锁状态：**

```php
// app/Livewire/Deployments/Create.php

public function checkServerStatus()
{
    $lockService = new DeploymentLockService();

    if ($lockService->isLocked($this->server_id)) {
        session()->flash('warning', '该服务器正在执行部署任务，请稍后再试');
        return false;
    }

    return true;
}

public function deploy()
{
    if (!$this->checkServerStatus()) {
        return;
    }

    // 继续部署流程
    DeployWebsiteJob::dispatch($this->website, 'create');
}
```

---

## 📡 第四部分：实时日志推送（Laravel Events + Reverb）

### 4.1 创建部署日志事件

**File:** `app/Events/DeploymentLogUpdated.php`

```php
<?php

namespace App\Events;

use App\Models\Deployment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeploymentLogUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Deployment $deployment,
        public string $message
    ) {}

    /**
     * 广播频道
     */
    public function broadcastOn(): Channel
    {
        return new Channel('deployment.' . $this->deployment->id);
    }

    /**
     * 广播数据
     */
    public function broadcastWith(): array
    {
        return [
            'deployment_id' => $this->deployment->id,
            'message' => $this->message,
            'timestamp' => now()->format('Y-m-d H:i:s'),
            'status' => $this->deployment->status,
        ];
    }
}
```

### 4.2 在 DeployService 中触发事件

**修改 `app/Services/DeployService.php` 的 `appendLog` 方法：**

```php
protected function appendLog(Deployment $deployment, string $message): void
{
    $timestamp = now()->format('Y-m-d H:i:s');
    $logEntry = "[{$timestamp}] {$message}\n";

    $deployment->update([
        'log' => ($deployment->log ?? '') . $logEntry,
    ]);

    // 触发实时日志事件
    event(new DeploymentLogUpdated($deployment, $message));
}
```

### 4.3 前端监听日志更新

**Livewire 组件视图：**

```blade
<!-- resources/views/livewire/deployments/show.blade.php -->

<div x-data="deploymentLog({{ $deployment->id }})">
    <div class="bg-black text-green-400 p-4 rounded font-mono text-sm h-96 overflow-y-auto">
        <pre x-text="log"></pre>
    </div>
</div>

@push('scripts')
<script>
function deploymentLog(deploymentId) {
    return {
        log: @js($deployment->log ?? ''),

        init() {
            // 监听部署日志更新
            Echo.channel(`deployment.${deploymentId}`)
                .listen('DeploymentLogUpdated', (e) => {
                    this.log += `[${e.timestamp}] ${e.message}\n`;

                    // 自动滚动到底部
                    this.$el.querySelector('pre').scrollTop = this.$el.querySelector('pre').scrollHeight;

                    // 如果部署完成，刷新页面状态
                    if (e.status === 'success' || e.status === 'failed') {
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    }
                });
        }
    }
}
</script>
@endpush
```

### 4.4 配置 Laravel Reverb

**`.env` 配置：**

```env
BROADCAST_CONNECTION=reverb

REVERB_APP_ID=your-app-id
REVERB_APP_KEY=your-app-key
REVERB_APP_SECRET=your-app-secret
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http
```

**启动 Reverb 服务器：**

```bash
php artisan reverb:start
```

---

## 📝 第五部分：部署脚本参数化替换引擎

### 5.1 脚本变量替换服务

**File:** `app/Services/ScriptVariableReplacer.php`

```php
<?php

namespace App\Services;

use App\Models\Website;

class ScriptVariableReplacer
{
    protected array $variables = [];

    public function __construct(protected Website $website)
    {
        $this->buildVariables();
    }

    /**
     * 构建变量映射
     */
    protected function buildVariables(): void
    {
        $this->variables = [
            '{{DOMAIN}}' => $this->website->domain,
            '{{BRANCH}}' => $this->website->branch,
            '{{GIT_REPO}}' => $this->website->project->git_repository,
            '{{SITE_PATH}}' => $this->website->deploy_path ?? "/www/wwwroot/{$this->website->domain}",
            '{{DB_NAME}}' => $this->website->db_name,
            '{{DB_USERNAME}}' => $this->website->db_username,
            '{{DB_PASSWORD}}' => $this->website->db_password,
            '{{VERTICAL_FIELD}}' => $this->website->vertical_field ?? '',
            '{{PROJECT_TYPE}}' => $this->website->project->type,
            '{{SERVER_IP}}' => $this->website->server->ip_address,
        ];
    }

    /**
     * 替换脚本中的变量
     */
    public function replace(string $script): string
    {
        return str_replace(
            array_keys($this->variables),
            array_values($this->variables),
            $script
        );
    }

    /**
     * 验证脚本中的变量是否都有值
     */
    public function validate(string $script): array
    {
        $errors = [];

        foreach ($this->variables as $key => $value) {
            if (str_contains($script, $key) && empty($value)) {
                $errors[] = "变量 {$key} 没有值";
            }
        }

        return $errors;
    }
}
```

### 5.2 在 DeployService 中使用脚本替换

**修改 `app/Services/DeployService.php`：**

```php
public function create(): Deployment
{
    // ... 前面的代码

    try {
        // 获取部署脚本
        $scriptTemplate = $this->website->project->deploy_script;

        if (empty($scriptTemplate)) {
            throw new \Exception("项目未配置部署脚本");
        }

        // 替换变量
        $replacer = new ScriptVariableReplacer($this->website);

        // 验证变量
        $errors = $replacer->validate($scriptTemplate);
        if (!empty($errors)) {
            throw new \Exception("脚本变量验证失败: " . implode(', ', $errors));
        }

        // 执行替换
        $script = $replacer->replace($scriptTemplate);

        $this->appendLog($deployment, "执行部署脚本");
        $this->appendLog($deployment, "--- 脚本内容 ---");
        $this->appendLog($deployment, $script);
        $this->appendLog($deployment, "--- 开始执行 ---");

        // 执行脚本
        $result = $this->sshService->execute($script);

        // ... 后续处理
    }
}
```

### 5.3 支持的脚本变量清单

| 变量                 | 说明         | 示例值                                |
| -------------------- | ------------ | ------------------------------------- |
| `{{DOMAIN}}`         | 网站域名     | `example.com`                         |
| `{{BRANCH}}`         | Git 分支     | `master`                              |
| `{{GIT_REPO}}`       | Git 仓库地址 | `git@git.ainuoya.cn:project/repo.git` |
| `{{SITE_PATH}}`      | 网站路径     | `/www/wwwroot/example.com`            |
| `{{DB_NAME}}`        | 数据库名     | `example_com`                         |
| `{{DB_USERNAME}}`    | 数据库用户名 | `example_user`                        |
| `{{DB_PASSWORD}}`    | 数据库密码   | `random_password`                     |
| `{{VERTICAL_FIELD}}` | 垂直领域     | `tech`                                |
| `{{PROJECT_TYPE}}`   | 项目类型     | `laravel`                             |
| `{{SERVER_IP}}`      | 服务器 IP    | `192.168.1.100`                       |

---

# Laravel Web 部署管理平台 - 头脑风暴改进总结

> 本文档总结了基于头脑风暴会议确认的所有改进点和实施方案

**相关文档:**
- `2026-02-06-laravel-deploy-platform.md` - 主实施计划
- `2026-02-06-requirements-supplement.md` - 需求补充文档
- `2026-02-06-laravel-deploy-platform-part2.md` - 第二部分实施计划
- `2026-02-06-implementation-enhancements.md` - 详细实施增强方案

---

## 📋 已确认的 7 个关键决策

### 1. 敏感信息加密方案
**决策：使用 Laravel Crypt（对称加密）**

**实施要点：**
- 创建 `EncryptionService` 统一处理加密/解密
- 在模型中使用 Eloquent Accessors/Mutators 自动加密
- 需要加密的字段：
  - `servers.ssh_password`
  - `servers.bt_panel_key`
  - `projects.git_ssh_key`
  - `projects.git_password`
  - `websites.db_password`

**新增文件：**
- `app/Services/EncryptionService.php`

---

### 2. 部署失败回滚策略
**决策：完全回滚（删除所有已创建资源）**

**实施要点：**
- 部署任何阶段失败都执行完全回滚
- 回滚步骤：
  1. 删除宝塔网站
  2. 删除宝塔数据库
  3. 清理部署目录
  4. 更新网站状态为 deleted
- 记录详细的回滚日志

**新增文件：**
- `app/Services/DeploymentRollbackService.php`

**修改文件：**
- `app/Services/DeployService.php` - 集成回滚逻辑

---

### 3. 实时日志推送方案
**决策：Laravel Events + Reverb**

**实施要点：**
- 创建 `DeploymentLogUpdated` 事件
- 部署过程中触发事件推送日志
- 前端使用 Laravel Echo 监听事件
- 实时显示部署进度

**新增文件：**
- `app/Events/DeploymentLogUpdated.php`

**修改文件：**
- `app/Services/DeployService.php` - 触发事件
- `resources/views/livewire/deployments/show.blade.php` - 前端监听

**配置：**
- 安装 Laravel Reverb
- 配置 `.env` 中的 Reverb 参数

---

### 4. 并发部署控制策略
**决策：按服务器串行**

**实施要点：**
- 同一服务器同一时间只允许一个部署任务
- 不同服务器可以并发部署
- 使用 Laravel Cache 实现分布式锁
- 锁超时时间：1 小时
- 获取锁失败后延迟 30 秒重试

**新增文件：**
- `app/Services/DeploymentLockService.php`

**修改文件：**
- `app/Jobs/DeployWebsiteJob.php` - 集成锁机制

---

### 5. 部署脚本管理方式
**决策：纯数据库存储**

**实施要点：**
- 脚本内容存储在 `projects.deploy_script` 字段
- 支持变量替换：`{{DOMAIN}}`, `{{BRANCH}}`, `{{GIT_REPO}}` 等
- 执行前验证所有变量都有值
- 通过 SSH 直接执行脚本内容（不需要上传文件）

**支持的变量：**
- `{{DOMAIN}}` - 网站域名
- `{{BRANCH}}` - Git 分支
- `{{GIT_REPO}}` - Git 仓库地址
- `{{SITE_PATH}}` - 网站路径
- `{{DB_NAME}}` - 数据库名
- `{{DB_USERNAME}}` - 数据库用户名
- `{{DB_PASSWORD}}` - 数据库密码
- `{{VERTICAL_FIELD}}` - 垂直领域
- `{{PROJECT_TYPE}}` - 项目类型
- `{{SERVER_IP}}` - 服务器 IP

**新增文件：**
- `app/Services/ScriptVariableReplacer.php`

**修改文件：**
- `app/Services/DeployService.php` - 集成脚本替换

---

### 6. 部署前预检查机制
**决策：强制预检查**

**实施要点：**
- 部署前必须通过所有预检查
- 预检查项目：
  1. 服务器 SSH 连接检查
  2. 磁盘空间检查（使用率 < 90%）
  3. Git 仓库可访问性检查
  4. 域名冲突检查
  5. 宝塔 API 连接检查
- 任何一项失败都不允许部署
- 显示详细的检查结果

**新增文件：**
- `app/Services/DeploymentPreCheckService.php`
- `app/Livewire/Deployments/PreCheck.php`
- `resources/views/livewire/deployments/pre-check.blade.php`

**修改文件：**
- `app/Jobs/DeployWebsiteJob.php` - 集成预检查

---

### 7. 宝塔 API 错误处理策略
**决策：混合模式（严格 + 重试）**

**实施要点：**
- 所有 API 调用失败后自动重试 3 次
- 重试间隔：2秒、5秒、10秒（指数退避）
- 3 次重试后仍失败则终止部署
- 执行完全回滚
- 记录详细的错误日志和重试历史

**新增文件：**
- `app/Services/BaoTaService.php`

**API 方法：**
- `createSite()` - 创建网站
- `deleteSite()` - 删除网站
- `createDatabase()` - 创建数据库
- `deleteDatabase()` - 删除数据库
- `applySslCertificate()` - 申请 SSL 证书
- `testConnection()` - 测试连接

---

## 🔍 识别的关键遗漏点

### 1. 安全性方面
- ❌ 敏感信息加密实现细节缺失 → ✅ 已补充
- ❌ 权限中间件未完整实现 → ⚠️ 需要在路由中应用
- ❌ 缺少审计日志 → ⚠️ 待实现

### 2. 错误处理和容错
- ❌ 部署失败回滚机制不完整 → ✅ 已补充
- ❌ 网络超时和重试策略 → ✅ 已补充
- ❌ Git 克隆大型仓库超时 → ⚠️ 需要配置超时参数

### 3. 宝塔 API 集成
- ❌ BaoTaService 只有接口定义 → ✅ 已补充完整实现
- ❌ 缺少 API 错误处理 → ✅ 已补充重试机制
- ❌ 没有 API 调用日志 → ✅ 已补充日志记录

### 4. 部署脚本管理
- ❌ 脚本参数化替换逻辑未实现 → ✅ 已补充
- ❌ 脚本执行前的变量验证 → ✅ 已补充
- ❌ 脚本模板初始化 → ⚠️ 需要创建默认模板

### 5. 实时日志推送
- ❌ WebSocket 日志推送未实现 → ✅ 已补充
- ❌ 事件和监听器缺失 → ✅ 已补充
- ❌ 多用户并发查看日志 → ✅ 通过频道隔离解决

---

## ⚠️ 识别的潜在风险

### 1. 并发部署问题
**风险：** 同一服务器并发部署导致资源竞争
**缓解措施：** ✅ 实现服务器级部署锁

### 2. 数据一致性
**风险：** 宝塔面板手动操作导致数据不同步
**缓解措施：** ⚠️ 需要实现定期同步机制

### 3. 性能问题
**风险：** 大型项目部署时间过长
**缓解措施：** ⚠️ 需要优化 Composer 安装、添加缓存

### 4. Git 认证复杂性
**风险：** SSH 密钥管理复杂
**缓解措施：** ✅ 加密存储，使用时解密

---

## 📊 实施优先级

### 阶段 1：核心安全和可靠性（必须实现）
1. ✅ 敏感信息加密（EncryptionService）
2. ✅ 部署失败完全回滚（DeploymentRollbackService）
3. ✅ 并发部署控制（DeploymentLockService）
4. ✅ 宝塔 API 重试机制（BaoTaService）

### 阶段 2：用户体验提升（高优先级）
5. ✅ 实时日志推送（DeploymentLogUpdated Event）
6. ✅ 部署前预检查（DeploymentPreCheckService）
7. ✅ 脚本参数化替换（ScriptVariableReplacer）

### 阶段 3：功能完善（中优先级）
8. ⚠️ 权限中间件应用到路由
9. ⚠️ 操作审计日志
10. ⚠️ 部署脚本默认模板

### 阶段 4：高级功能（低优先级）
11. ⚠️ 部署回滚到历史版本
12. ⚠️ 自动备份
13. ⚠️ 监控和告警
14. ⚠️ 通知系统

---

## 📁 新增文件清单

### Services（服务层）
- `app/Services/EncryptionService.php` - 加密服务
- `app/Services/DeploymentLockService.php` - 部署锁服务
- `app/Services/DeploymentRollbackService.php` - 回滚服务
- `app/Services/ScriptVariableReplacer.php` - 脚本变量替换服务
- `app/Services/DeploymentPreCheckService.php` - 预检查服务
- `app/Services/BaoTaService.php` - 宝塔 API 服务

### Events（事件）
- `app/Events/DeploymentLogUpdated.php` - 部署日志更新事件

### Livewire Components（前端组件）
- `app/Livewire/Deployments/PreCheck.php` - 预检查组件
- `resources/views/livewire/deployments/pre-check.blade.php` - 预检查视图

---

## 🔧 需要修改的文件

### Models（模型）
- `app/Models/Server.php` - 添加加密 Accessors
- `app/Models/Project.php` - 添加加密 Accessors
- `app/Models/Website.php` - 添加加密 Accessors

### Jobs（队列任务）
- `app/Jobs/DeployWebsiteJob.php` - 集成锁、预检查

### Services（服务）
- `app/Services/DeployService.php` - 集成回滚、脚本替换、事件触发

### Views（视图）
- `resources/views/livewire/deployments/show.blade.php` - 添加实时日志监听

### Config（配置）
- `config/deploy.php` - 添加新配置项
- `.env.example` - 添加新环境变量

---

## 📝 配置更新

### config/deploy.php 新增配置

```php
// 宝塔 API 配置
'baota' => [
    'timeout' => env('DEPLOY_BAOTA_TIMEOUT', 120),
    'retry_times' => env('DEPLOY_BAOTA_RETRY_TIMES', 3),
    'retry_delays' => [2, 5, 10],
],

// 部署锁配置
'lock' => [
    'timeout' => env('DEPLOY_LOCK_TIMEOUT', 3600),
    'retry_delay' => env('DEPLOY_LOCK_RETRY_DELAY', 30),
],

// 预检查配置
'pre_check' => [
    'enabled' => env('DEPLOY_PRE_CHECK_ENABLED', true),
    'disk_usage_threshold' => env('DEPLOY_DISK_USAGE_THRESHOLD', 90),
],

// SSL 证书配置
'ssl' => [
    'email' => env('DEPLOY_SSL_EMAIL', 'admin@example.com'),
],
```

### .env 新增变量

```env
# 宝塔 API 配置
DEPLOY_BAOTA_TIMEOUT=120
DEPLOY_BAOTA_RETRY_TIMES=3

# 部署锁配置
DEPLOY_LOCK_TIMEOUT=3600
DEPLOY_LOCK_RETRY_DELAY=30

# 预检查配置
DEPLOY_PRE_CHECK_ENABLED=true
DEPLOY_DISK_USAGE_THRESHOLD=90

# SSL 证书配置
DEPLOY_SSL_EMAIL=admin@example.com

# Laravel Reverb 配置
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=your-app-id
REVERB_APP_KEY=your-app-key
REVERB_APP_SECRET=your-app-secret
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http
```

---

## ✅ 实施检查清单

### 阶段 1：基础架构
- [ ] 创建 EncryptionService
- [ ] 修改 Server 模型添加加密 Accessors
- [ ] 修改 Project 模型添加加密 Accessors
- [ ] 修改 Website 模型添加加密 Accessors
- [ ] 创建 DeploymentLockService
- [ ] 修改 DeployWebsiteJob 集成锁机制
- [ ] 测试加密/解密功能
- [ ] 测试并发部署锁

### 阶段 2：部署流程增强
- [ ] 创建 DeploymentRollbackService
- [ ] 修改 DeployService 集成回滚逻辑
- [ ] 创建 ScriptVariableReplacer
- [ ] 修改 DeployService 集成脚本替换
- [ ] 测试部署失败回滚
- [ ] 测试脚本变量替换

### 阶段 3：API 和预检查
- [ ] 创建 BaoTaService
- [ ] 实现宝塔 API 所有方法
- [ ] 实现重试机制
- [ ] 创建 DeploymentPreCheckService
- [ ] 实现所有预检查项目
- [ ] 修改 DeployWebsiteJob 集成预检查
- [ ] 创建预检查前端组件
- [ ] 测试宝塔 API 调用
- [ ] 测试预检查功能

### 阶段 4：实时日志
- [ ] 创建 DeploymentLogUpdated 事件
- [ ] 修改 DeployService 触发事件
- [ ] 安装 Laravel Reverb
- [ ] 配置 Reverb 环境变量
- [ ] 修改前端视图添加日志监听
- [ ] 测试实时日志推送

### 阶段 5：配置和文档
- [ ] 更新 config/deploy.php
- [ ] 更新 .env.example
- [ ] 编写单元测试
- [ ] 编写集成测试
- [ ] 更新 README.md
- [ ] 编写部署文档

---

## 🎯 成功标准

### 功能完整性
- ✅ 所有敏感信息都已加密存储
- ✅ 部署失败能够完全回滚
- ✅ 同一服务器不会并发部署
- ✅ 宝塔 API 调用失败会自动重试
- ✅ 部署前会执行强制预检查
- ✅ 部署日志能够实时推送
- ✅ 部署脚本支持参数化

### 性能指标
- 部署一个 Laravel 项目 < 5 分钟
- 实时日志延迟 < 1 秒
- 预检查完成时间 < 30 秒
- 宝塔 API 调用响应时间 < 5 秒

### 可靠性指标
- 部署成功率 > 95%
- 回滚成功率 = 100%
- 并发冲突率 = 0%
- 数据一致性 = 100%

---

## 📚 相关文档索引

1. **主实施计划**
   `2026-02-06-laravel-deploy-platform.md`
   包含：项目初始化、数据库设计、基础服务实现

2. **需求补充文档**
   `2026-02-06-requirements-supplement.md`
   包含：Git 认证、部署脚本、宝塔 API、用户权限、SSL 证书

3. **第二部分实施计划**
   `2026-02-06-laravel-deploy-platform-part2.md`
   包含：Livewire 组件、路由配置、队列配置

4. **详细实施增强方案**
   `2026-02-06-implementation-enhancements.md`
   包含：所有新增服务的完整代码实现

---

**文档版本:** 1.0
**创建日期:** 2026-02-06
**最后更新:** 2026-02-06
**状态:** ✅ 已完成头脑风暴，待实施



