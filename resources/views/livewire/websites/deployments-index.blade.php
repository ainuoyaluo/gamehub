<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <div class="mb-6">
                    <div class="flex justify-between items-start mb-4">
                        <h2 class="text-2xl font-semibold">部署历史</h2>
                        <a href="{{ route('websites.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
                            返回列表
                        </a>
                    </div>

                    <!-- 网站信息卡片 -->
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-lg p-6 mb-4 shadow-sm">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="flex items-start space-x-3">
                                <div class="flex-shrink-0">
                                    <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path>
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">域名</p>
                                    <p class="text-base font-semibold text-gray-900 truncate" title="{{ $domain }}">
                                        {{ $domain }}
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1">共 {{ $websiteCount }} 个网站记录</p>
                                </div>
                            </div>
                            <div class="flex items-start space-x-3">
                                <div class="flex-shrink-0">
                                    <svg class="h-6 w-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">涉及项目</p>
                                    <p class="text-base font-semibold text-gray-900 truncate">
                                        {{ $projectCount }} 个项目
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-start space-x-3">
                                <div class="flex-shrink-0">
                                    <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"></path>
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-1">涉及服务器</p>
                                    <p class="text-base font-semibold text-gray-900 truncate">
                                        {{ $serverCount }} 台服务器
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <select wire:model.live="filterType" class="rounded-md border-gray-300 shadow-sm">
                        <option value="">所有操作类型</option>
                        <option value="create">创建</option>
                        <option value="update">更新</option>
                        <option value="delete">删除</option>
                    </select>
                    <select wire:model.live="filterStatus" class="rounded-md border-gray-300 shadow-sm">
                        <option value="">所有状态</option>
                        <option value="pending">等待中</option>
                        <option value="running">运行中</option>
                        <option value="success">成功</option>
                        <option value="failed">失败</option>
                    </select>
                    <select wire:model.live="filterServer" class="rounded-md border-gray-300 shadow-sm">
                        <option value="">所有服务器</option>
                        @foreach($servers as $server)
                            <option value="{{ $server->id }}">{{ $server->name }} ({{ $server->ip_address }})</option>
                        @endforeach
                    </select>
                </div>

                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">操作类型</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">服务器</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">状态</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">分支</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">操作人</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">开始时间</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">耗时</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">操作</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($deployments as $deployment)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">#{{ $deployment->id }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $deployment->type === 'create' ? '创建' : ($deployment->type === 'update' ? '更新' : '删除') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $deployment->website?->server?->name ?? '-' }}
                                    @if($deployment->website?->server?->ip_address)
                                        <div class="text-xs text-gray-400 mt-1">{{ $deployment->website->server->ip_address }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                        {{ $deployment->status === 'success' ? 'bg-green-100 text-green-800' : '' }}
                                        {{ $deployment->status === 'failed' ? 'bg-red-100 text-red-800' : '' }}
                                        {{ $deployment->status === 'running' ? 'bg-blue-100 text-blue-800' : '' }}
                                        {{ $deployment->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : '' }}">
                                        {{ $deployment->status === 'success' ? '成功' : ($deployment->status === 'failed' ? '失败' : ($deployment->status === 'running' ? '运行中' : '等待中')) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $deployment->branch ?? '-' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $deployment->user->name ?? '-' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $deployment->started_at?->format('Y-m-d H:i:s') ?? $deployment->created_at->format('Y-m-d H:i:s') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    @if($deployment->started_at && $deployment->finished_at)
                                        {{ $deployment->started_at->diffForHumans($deployment->finished_at, true) }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="{{ route('deployments.show', $deployment->id) }}" class="text-indigo-600 hover:text-indigo-900">查看详情</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-4 text-center text-sm text-gray-500">
                                    暂无部署记录
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4 overflow-x-auto">
                    <div class="min-w-max flex items-center justify-between gap-6">
                    <div class="flex items-center space-x-2 whitespace-nowrap">
                        <label for="deploymentPerPage" class="text-sm text-gray-700">每页显示:</label>
                        <select wire:model.live="perPage" id="deploymentPerPage" class="rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span class="text-sm text-gray-700">共 {{ $deployments->total() }} 条记录</span>
                    </div>

                    <div class="flex items-center gap-4 whitespace-nowrap">
                        <span class="text-sm text-gray-700">
                            @if($deployments->count() > 0)
                                显示 {{ $deployments->firstItem() }} 到 {{ $deployments->lastItem() }} / 共 {{ $deployments->total() }} 条
                            @else
                                显示 0 条结果
                            @endif
                        </span>
                        <div>
                            {{ $deployments->links('vendor.livewire.tailwind-cn') }}
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
