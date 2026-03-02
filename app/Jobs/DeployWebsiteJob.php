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

    /**
     * 任务超时时间（秒）
     */
    public int $timeout = 1800; // 30 分钟

    /**
     * 最大尝试次数
     */
    public int $tries = 3;

    /**
     * 创建新的任务实例
     */
    public function __construct(
        public Website $website,
        public string $action = 'create'
    ) {}

    /**
     * 执行任务
     */
    public function handle(): void
    {
        $deployService = new DeployService($this->website);

        match ($this->action) {
            'create' => $deployService->create(),
            'update' => $deployService->update(),
            'delete' => $deployService->delete(),
            default => throw new \InvalidArgumentException("无效的操作: {$this->action}"),
        };
    }
}
