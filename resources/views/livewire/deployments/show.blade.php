<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <h2 class="text-2xl font-semibold mb-6">部署详情</h2>

                <div class="mb-6 grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-sm text-gray-600">网站域名</p>
                        <p class="font-medium">{{ $deployment->website->domain }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">服务器</p>
                        <p class="font-medium">{{ $deployment->website->server->name }}</p>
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
                </div>

                @if($deployment->error_message)
                    <div class="mb-6 bg-red-50 border border-red-200 rounded-md p-4">
                        <p class="text-sm font-medium text-red-800">错误信息</p>
                        <p class="text-sm text-red-600 mt-1">{{ $deployment->error_message }}</p>
                    </div>
                @endif

                <div class="bg-gray-900 rounded-md p-4">
                    <p class="text-sm font-medium text-gray-200 mb-2">部署日志</p>
                    <pre class="text-xs text-green-400 font-mono overflow-x-auto">{{ $deployment->log ?? '暂无日志' }}</pre>
                </div>

                <div class="mt-6">
                    <a href="{{ route('websites.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
                        返回列表
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
