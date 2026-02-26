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
        // 获取或创建 deployment 记录
        $deployment = Deployment::where('website_id', $this->website->id)
            ->where('type', 'create')
            ->where('status', 'pending')
            ->latest()
            ->first();

        if (!$deployment) {
            throw new \RuntimeException('部署记录不存在');
        }

        // 更新状态为运行中
        $deployment->update([
            'status' => 'running',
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
        // 获取或创建 deployment 记录
        $deployment = Deployment::where('website_id', $this->website->id)
            ->where('type', 'update')
            ->where('status', 'pending')
            ->latest()
            ->first();

        if (!$deployment) {
            throw new \RuntimeException('部署记录不存在');
        }

        // 更新状态为运行中
        $deployment->update([
            'status' => 'running',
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
        // 获取或创建 deployment 记录
        $deployment = Deployment::where('website_id', $this->website->id)
            ->where('type', 'delete')
            ->where('status', 'pending')
            ->latest()
            ->first();

        if (!$deployment) {
            throw new \RuntimeException('部署记录不存在');
        }

        // 更新状态为运行中
        $deployment->update([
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
