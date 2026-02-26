<?php

namespace App\Console\Commands;

use App\Models\Deployment;
use App\Models\Website;
use App\Services\DeployService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExecuteDeployment extends Command
{
    /**
     * 命令签名
     */
    protected $signature = 'deploy:execute {deploymentId} {action}';

    /**
     * 命令描述
     */
    protected $description = '执行网站部署任务';

    /**
     * 执行命令
     */
    public function handle(): int
    {
        $deploymentId = $this->argument('deploymentId');
        $action = $this->argument('action');

        try {
            $deployment = Deployment::findOrFail($deploymentId);
            $website = Website::findOrFail($deployment->website_id);

            $this->info("开始执行部署任务 #{$deploymentId}，操作类型: {$action}");

            $deployService = new DeployService($website);

            // 根据操作类型执行相应的部署方法
            match ($action) {
                'create' => $deployService->create(),
                'update' => $deployService->update(),
                'delete' => $deployService->delete(),
                default => throw new \InvalidArgumentException("无效的操作类型: {$action}"),
            };

            $this->info("部署任务 #{$deploymentId} 执行完成");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("部署任务执行失败: {$e->getMessage()}");
            Log::error('部署命令执行失败', [
                'deployment_id' => $deploymentId ?? null,
                'action' => $action ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return Command::FAILURE;
        }
    }
}
