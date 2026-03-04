<div class="py-12" @if($isPolling) wire:poll.{{ config('deploy.polling.interval', 2) }}s="refreshDeployment" @endif>
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-semibold">部署详情</h2>
                    @if($deployment->isRunning() || $deployment->isPending())
                        <span class="flex items-center text-blue-600">
                            <svg class="animate-spin h-5 w-5 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            部署进行中...
                        </span>
                    @endif
                </div>

                <div class="mb-6 grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-sm text-gray-600">网站域名</p>
                        <x-domain-tooltip
                            :domain="$domainName ?? $deployment->website->domain_name"
                            :remark="$domainRemark"
                            :is-approved="$domainIsApproved"
                            :domain-expires-at="$domainExpiresAt"
                            :ssl-expires-at="$domainSslExpiresAt"
                            :record-count="$domainRecordCount"
                            :server-count="$domainServerCount"
                            :project-count="$domainProjectCount"
                            :show-stats="false"
                            :show-expiry="true"
                            triggerClass="font-medium text-blue-600 cursor-pointer hover:text-blue-900 transition-colors"
                        />
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">服务器 IP</p>
                        <x-server-tooltip
                            :server="$deployment->website->server"
                            triggerClass="font-medium text-blue-600 cursor-pointer hover:text-blue-900 transition-colors"
                        />
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">项目</p>
                        <p class="font-medium">{{ $deployment->website->project->name }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">操作类型</p>
                        <p class="font-medium">
                            {{ $deployment->type === 'create' ? '创建' : ($deployment->type === 'update' ? '更新' : '删除') }}
                        </p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">状态</p>
                        <p class="font-medium">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                {{ $deployment->status === 'success' ? 'bg-green-100 text-green-800' : '' }}
                                {{ $deployment->status === 'failed' ? 'bg-red-100 text-red-800' : '' }}
                                {{ $deployment->status === 'running' ? 'bg-blue-100 text-blue-800' : '' }}
                                {{ $deployment->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : '' }}">
                                {{ $deployment->status === 'success' ? '成功' : ($deployment->status === 'failed' ? '失败' : ($deployment->status === 'running' ? '运行中' : '等待中')) }}
                            </span>
                        </p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">开始时间</p>
                        <p class="font-medium">{{ $deployment->started_at?->format('Y-m-d H:i:s') ?? '-' }}</p>
                    </div>
                    @if($deployment->finished_at)
                        <div>
                            <p class="text-sm text-gray-600">完成时间</p>
                            <p class="font-medium">{{ $deployment->finished_at->format('Y-m-d H:i:s') }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">耗时</p>
                            <p class="font-medium">{{ $deployment->started_at?->diffForHumans($deployment->finished_at, true) ?? '-' }}</p>
                        </div>
                    @endif
                </div>

                @if($deployment->error_message)
                    <div class="mb-6 bg-red-50 border border-red-200 rounded-md p-4">
                        <p class="text-sm font-medium text-red-800">错误信息</p>
                        <p class="text-sm text-red-600 mt-1">{{ $deployment->error_message }}</p>
                    </div>
                @endif

                <div class="bg-gray-900 rounded-md p-4 mb-6">
                    <p class="text-sm font-medium text-gray-200 mb-2">部署日志</p>
                    <div id="log-container" class="max-h-96 overflow-y-auto">
                        <pre class="text-xs text-green-400 font-mono whitespace-pre-wrap">{{ $deployment->log ?? '等待部署开始...' }}</pre>
                    </div>
                </div>

                <div class="flex justify-between items-center">
                    <a href="{{ route('websites.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
                        返回列表
                    </a>

                    @if($deployment->isSuccess())
                        <span class="text-green-600 font-semibold">✓ 部署成功</span>
                    @elseif($deployment->isFailed())
                        <span class="text-red-600 font-semibold">✗ 部署失败</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @script
    <script>
        // 自动滚动到日志底部
        function scrollToBottom() {
            const container = document.getElementById('log-container');
            if (container) {
                container.scrollTop = container.scrollHeight;
            }
        }

        // 页面加载时滚动
        scrollToBottom();

        // Livewire 更新后滚动
        Livewire.hook('commit', ({ component, respond }) => {
            respond(() => {
                setTimeout(scrollToBottom, 100);
            });
        });
    </script>
    @endscript
</div>
