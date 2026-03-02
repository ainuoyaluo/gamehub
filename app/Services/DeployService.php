<?php

namespace App\Services;

use App\Models\Deployment;
use App\Models\Website;
use Illuminate\Support\Facades\Log;

class DeployService
{
    protected SshService $sshService;
    protected BaoTaService $baoTaService;

    public function __construct(protected Website $website)
    {
        $this->sshService = new SshService($website->server);
        $this->baoTaService = new BaoTaService(
            $website->server->bt_panel_url,
            $website->server->bt_panel_key
        );
    }

    /**
     * 获取项目类型
     */
    protected function getProjectType(): string
    {
        $projectType = $this->website->project->type;

        if (empty($projectType)) {
            throw new \RuntimeException('项目类型未设置,请先配置项目类型');
        }

        // 验证项目类型是否有效
        $validTypes = array_keys(config('deploy.project_types'));
        if (! in_array($projectType, $validTypes)) {
            throw new \RuntimeException("无效的项目类型: {$projectType}");
        }

        return $projectType;
    }

    /**
     * 获取部署脚本模板路径
     */
    protected function getScriptTemplatePath(string $action): string
    {
        $projectType = $this->getProjectType();

        // 根据项目类型和操作类型获取脚本模板
        $templateName = match ($projectType) {
            'laravel', 'laravel-news' => "laravel-{$action}.sh",
            'thinkphp' => "thinkphp-{$action}.sh",
            'wordpress' => "wordpress-{$action}.sh",
            'static' => "static-{$action}.sh",
            default => throw new \RuntimeException("不支持的项目类型: {$projectType}"),
        };

        $templatePath = storage_path("deploy-templates/{$templateName}");

        if (! file_exists($templatePath)) {
            throw new \RuntimeException("部署脚本模板不存在: {$templatePath}");
        }

        return $templatePath;
    }

    /**
     * 获取部署脚本内容
     */
    protected function getScriptContent(string $action): string
    {
        // 从项目配置中读取脚本
        $script = match ($action) {
            'create' => $this->website->project->deploy_script,
            'update' => $this->website->project->update_script,
            'delete' => $this->website->project->delete_script,
            default => null,
        };

        if (empty($script)) {
            $actionName = match ($action) {
                'create' => '创建',
                'update' => '更新',
                'delete' => '删除',
            };
            throw new \RuntimeException("项目「{$this->website->project->name}」的{$actionName}脚本未配置");
        }

        return $script;
    }

    /**
     * 执行部署脚本
     */
    protected function executeDeployScript(string $action, Deployment $deployment): array
    {
        // 获取脚本内容
        $scriptContent = $this->getScriptContent($action);

        // 创建临时脚本文件路径
        $tempScriptPath = "/tmp/deploy_{$this->website->id}_{$action}_".uniqid('', true).'.sh';

        $this->appendLog($deployment, "准备执行部署脚本 (临时文件: {$tempScriptPath})");

        // 构建脚本执行命令
        $scriptArgs = escapeshellarg($this->website->domain);
        if ($action !== 'delete') {
            // 传递 Git 仓库地址
            $project = $this->website->project;
            $gitRepo = $project->git_repository ?? '';
            $scriptArgs .= ' '.escapeshellarg($this->website->branch);
            $scriptArgs .= ' '.escapeshellarg($gitRepo);

            // 始终传递 vertical_field (即使为空),保证参数位置固定
            $scriptArgs .= ' '.escapeshellarg($this->website->vertical_field ?? '');

            // 传递 Git 认证信息
            if ($project->git_auth_type === 'password' && $project->git_username && $project->git_password) {
                $scriptArgs .= ' '.escapeshellarg($project->git_username);
                $scriptArgs .= ' '.escapeshellarg($project->git_password);
            }

            // 传递宝塔面板信息
            $scriptArgs .= ' '.escapeshellarg($this->website->server->bt_panel_url ?? '');
            $scriptArgs .= ' '.escapeshellarg($this->website->server->bt_panel_key ?? '');
        }

        // 将脚本写入临时文件并执行
        $command = sprintf(
            "cat > %s << 'DEPLOY_SCRIPT_EOF'\n%s\nDEPLOY_SCRIPT_EOF\nchmod +x %s && %s %s",
            $tempScriptPath,
            $scriptContent,
            $tempScriptPath,
            $tempScriptPath,
            $scriptArgs
        );

        $result = $this->sshService->execute($command, 3); // 最多重试 3 次

        // 清理临时文件
        $cleanupCommand = "rm -f {$tempScriptPath}";
        $this->sshService->execute($cleanupCommand);

        return $result;
    }

    /**
     * 配置数据库连接
     */
    protected function configureDatabaseConnection(Deployment $deployment, array $databaseInfo): void
    {
        $this->appendLog($deployment, '配置数据库连接...');

        $envPath = "/www/wwwroot/{$this->website->domain}/larahub/.env";

        $commands = [
            "sed -i 's/DB_DATABASE=.*/DB_DATABASE={$databaseInfo['name']}/' {$envPath}",
            "sed -i 's/DB_USERNAME=.*/DB_USERNAME={$databaseInfo['username']}/' {$envPath}",
            "sed -i 's/DB_PASSWORD=.*/DB_PASSWORD={$databaseInfo['password']}/' {$envPath}",
        ];

        foreach ($commands as $cmd) {
            $result = $this->sshService->execute($cmd);
            if (! $result['success']) {
                throw new \RuntimeException("配置数据库失败: {$result['error']}");
            }
        }

        $this->appendLog($deployment, '✓ 数据库配置完成');
    }

    /**
     * 创建网站
     */
    public function create(): Deployment
    {
        // 获取或创建 deployment 记录
        $deployment = Deployment::where('website_id', $this->website->id)
            ->where('type', 'create')
            ->where('status', 'pending')
            ->latest()
            ->first();

        if (! $deployment) {
            throw new \RuntimeException('部署记录不存在');
        }

        // 更新状态为运行中
        $deployment->update([
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $projectType = $this->getProjectType();
            $projectTypeName = config("deploy.project_types.{$projectType}");

            $this->appendLog($deployment, "开始创建网站: {$this->website->domain}");
            $this->appendLog($deployment, "项目: {$this->website->project->name}");
            $this->appendLog($deployment, "项目类型: {$projectTypeName} ({$projectType})");

            // 0. 检查宝塔面板中是否已存在该网站
            $this->appendLog($deployment, '[0/3] 检查并清理已存在的资源...');

            try {
                $existingSite = $this->baoTaService->getWebsiteByDomain($this->website->domain);
                if ($existingSite) {
                    $this->appendLog($deployment, "⚠ 检测到宝塔面板中已存在该网站 (ID: {$existingSite['id']})");
                    $this->appendLog($deployment, "正在通过宝塔 API 删除旧网站...");

                    $this->baoTaService->deleteWebsite(
                        siteId: $existingSite['id'],
                        deleteFiles: true,  // 宝塔会同时删除目录、配置和数据库
                    );

                    $this->appendLog($deployment, "✓ 旧网站已删除(包括目录和配置)");

                    // 等待宝塔删除完成
                    sleep(3);
                } else {
                    $this->appendLog($deployment, "✓ 宝塔面板中无同名网站");
                }
            } catch (\Exception $e) {
                // 查询失败不影响继续部署
                $this->appendLog($deployment, "⚠ 检查宝塔网站记录时出错: {$e->getMessage()}");
            }

            // 1. 通过宝塔 API 创建网站和数据库
            $this->appendLog($deployment, '[1/3] 调用宝塔 API 创建网站和数据库...');

            $baoTaResult = $this->baoTaService->createWebsite(
                domain: $this->website->domain,
                phpVersion: '82',  // 使用 PHP 8.2
                createDatabase: $this->website->has_database,
                databaseUsername: $this->website->domain,  // 用户名使用域名
                databasePassword: $this->website->domain   // 密码使用域名
            );

            $this->appendLog($deployment, "✓ 网站创建成功 (ID: {$baoTaResult['site_id']})");

            // 保存数据库信息
            if (isset($baoTaResult['database'])) {
                $this->website->update([
                    'db_name' => $baoTaResult['database']['name'],
                    'db_username' => $baoTaResult['database']['username'],
                    'db_password' => $baoTaResult['database']['password'],
                ]);
                $this->appendLog($deployment, "✓ 数据库创建成功: {$baoTaResult['database']['name']}");
            }

            // 2. 等待网站目录创建（可选,失败不中断）
            $this->appendLog($deployment, '[2/3] 等待网站目录创建...');
            try {
                $this->waitForDirectory($deployment, "/www/wwwroot/{$this->website->domain}", 30);
            } catch (\Exception $e) {
                // 目录检查失败,但宝塔 API 已返回成功,继续执行
                $this->appendLog($deployment, "⚠ 目录检查失败: {$e->getMessage()}");
                $this->appendLog($deployment, "宝塔 API 已返回成功,继续执行部署脚本...");
            }

            // 3. 执行部署脚本
            $this->appendLog($deployment, '[3/3] 执行部署脚本...');
            $result = $this->executeDeployScript('create', $deployment);

            if ($result['success']) {
                $this->appendLog($deployment, $result['output']);
                $this->appendLog($deployment, '✓ 网站创建成功');

                $deployment->update([
                    'status' => 'success',
                    'finished_at' => now(),
                ]);

                $this->website->update([
                    'status' => 'running',
                    'deployed_at' => now(),
                ]);
            } else {
                $this->appendLog($deployment, '✗ 错误: '.$result['error']);

                $deployment->update([
                    'status' => 'failed',
                    'error_message' => $result['error'],
                    'finished_at' => now(),
                ]);
            }
        } catch (\Exception $e) {
            $this->appendLog($deployment, '✗ 异常: '.$e->getMessage());

            $deployment->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            Log::error('部署失败', [
                'website_id' => $this->website->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }

        return $deployment;
    }

    /**
     * 等待目录创建
     */
    protected function waitForDirectory(Deployment $deployment, string $path, int $timeout = 30): void
    {
        $startTime = time();
        $attemptCount = 0;

        while (time() - $startTime < $timeout) {
            $attemptCount++;
            $result = $this->sshService->execute("[ -d '{$path}' ] && echo 'exists' || echo 'not_exists'");

            if ($result['success']) {
                if (str_contains($result['output'], 'exists')) {
                    $this->appendLog($deployment, "✓ 目录已创建: {$path}");
                    return;
                }
                // 目录不存在,继续等待
                $this->appendLog($deployment, "等待中... (尝试 {$attemptCount}/30)");
            } else {
                // SSH 执行失败,记录错误但继续尝试
                $this->appendLog($deployment, "⚠ SSH 检查失败 (尝试 {$attemptCount}): {$result['error']}");
            }

            sleep(1);
        }

        throw new \RuntimeException("等待目录创建超时: {$path}");
    }

    /**
     * 更新网站
     */
    public function update(): Deployment
    {
        // 获取或创建 deployment 记录
        $deployment = Deployment::where('website_id', $this->website->id)
            ->where('type', 'update')
            ->where('status', 'pending')
            ->latest()
            ->first();

        if (! $deployment) {
            throw new \RuntimeException('部署记录不存在');
        }

        // 更新状态为运行中
        $deployment->update([
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $projectType = $this->getProjectType();
            $projectTypeName = config("deploy.project_types.{$projectType}");

            $this->appendLog($deployment, "开始更新网站: {$this->website->domain}");
            $this->appendLog($deployment, "项目: {$this->website->project->name}");
            $this->appendLog($deployment, "项目类型: {$projectTypeName} ({$projectType})");

            // 执行更新脚本
            $result = $this->executeDeployScript('update', $deployment);

            if ($result['success']) {
                $this->appendLog($deployment, $result['output']);
                $this->appendLog($deployment, '✓ 网站更新成功');

                $deployment->update([
                    'status' => 'success',
                    'finished_at' => now(),
                ]);

                $this->website->update([
                    'deployed_at' => now(),
                ]);
            } else {
                $this->appendLog($deployment, '✗ 错误: '.$result['error']);

                $deployment->update([
                    'status' => 'failed',
                    'error_message' => $result['error'],
                    'finished_at' => now(),
                ]);
            }
        } catch (\Exception $e) {
            $this->appendLog($deployment, '✗ 异常: '.$e->getMessage());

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
        // 获取或创建 deployment 记录
        $deployment = Deployment::where('website_id', $this->website->id)
            ->where('type', 'delete')
            ->where('status', 'pending')
            ->latest()
            ->first();

        if (! $deployment) {
            throw new \RuntimeException('部署记录不存在');
        }

        // 更新状态为运行中
        $deployment->update([
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $projectType = $this->getProjectType();
            $projectTypeName = config("deploy.project_types.{$projectType}");

            $this->appendLog($deployment, "开始删除网站: {$this->website->domain}");
            $this->appendLog($deployment, "项目: {$this->website->project->name}");
            $this->appendLog($deployment, "项目类型: {$projectTypeName} ({$projectType})");

            // 1. 先执行删除脚本 (停止服务、清理配置)
            $this->appendLog($deployment, '[1/2] 执行删除脚本清理资源...');
            $scriptResult = $this->executeDeployScript('delete', $deployment);

            if ($scriptResult['success']) {
                $this->appendLog($deployment, $scriptResult['output']);
            } else {
                // 脚本清理失败不中断流程,继续删除网站
                $this->appendLog($deployment, '⚠ 脚本清理失败: '.$scriptResult['error']);
                $this->appendLog($deployment, '继续删除网站和数据库...');
            }

            // 2. 再通过宝塔 API 删除网站、数据库和文件
            $this->appendLog($deployment, '[2/2] 调用宝塔 API 删除网站和数据库...');

            // 获取网站 ID
            $siteInfo = $this->baoTaService->getWebsiteByDomain($this->website->domain);

            if ($siteInfo) {
                // 准备数据库名称(如果有)
                $databaseName = null;
                if ($this->website->has_database && $this->website->db_name) {
                    $databaseName = $this->website->db_name;
                    $this->appendLog($deployment, "准备删除数据库: {$databaseName}");
                }

                try {
                    // 删除网站(会先尝试删除数据库)
                    $result = $this->baoTaService->deleteWebsite(
                        siteId: $siteInfo['id'],
                        deleteFiles: true,
                        databaseName: $databaseName
                    );

                    // 显示数据库删除结果
                    if ($result['database_attempted']) {
                        if ($result['database_status'] === 'success') {
                            $this->appendLog($deployment, "✓ 数据库删除成功: {$databaseName}");
                        } elseif ($result['database_status'] === 'failed') {
                            $this->appendLog($deployment, "✗ 数据库删除失败: {$result['database_error']}");
                            $this->appendLog($deployment, "⚠ 继续删除网站...");
                        }
                    }

                    $this->appendLog($deployment, '✓ 网站删除成功');
                } catch (\Exception $e) {
                    // 宝塔删除失败,记录错误
                    $this->appendLog($deployment, '✗ 宝塔删除失败: '.$e->getMessage());
                }
            } else {
                $this->appendLog($deployment, '⚠ 警告: 在宝塔面板中未找到该网站');
            }

            // 最终状态更新
            $deployment->update([
                'status' => 'success',
                'finished_at' => now(),
            ]);

            // 标记网站为已删除状态(保留记录和部署历史)
            $this->website->update([
                'status' => 'deleted',
            ]);

            $this->appendLog($deployment, '✓ 网站删除完成');
        } catch (\Exception $e) {
            $this->appendLog($deployment, '✗ 异常: '.$e->getMessage());

            $deployment->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            Log::error('删除失败', [
                'website_id' => $this->website->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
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
            'log' => ($deployment->log ?? '').$logEntry,
        ]);
    }
}
