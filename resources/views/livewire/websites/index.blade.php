<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-2xl font-semibold">网站管理</h2>
                    <a href="{{ route('websites.create') }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                        部署网站
                    </a>
                </div>

                @if (session()->has('message'))
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4">
                        {{ session('message') }}
                    </div>
                @endif

                @if (session()->has('error'))
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                        <span class="block sm:inline">{{ session('error') }}</span>
                    </div>
                @endif

                <div class="flex items-center gap-6 mb-6">
                    <input wire:model.live="search" type="text" placeholder="搜索域名..." class="rounded-md border-gray-300 shadow-sm text-sm w-80">
                    <select wire:model.live="filterStatus" class="rounded-md border-gray-300 shadow-sm text-sm w-36">
                        <option value="">所有状态</option>
                        <option value="running">运行中</option>
                        <option value="stopped">已暂停</option>
                        <option value="deleted">已删除</option>
                    </select>
                    <select wire:model.live="filterServer" class="rounded-md border-gray-300 shadow-sm text-sm w-52">
                        <option value="">所有服务器</option>
                        @foreach($servers as $server)
                            <option value="{{ $server->id }}">{{ $server->ip_address }}({{ $server->name }})</option>
                        @endforeach
                    </select>
                    <select wire:model.live="filterProject" class="rounded-md border-gray-300 shadow-sm text-sm w-52">
                        <option value="">所有项目</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}">{{ $project->name }}</option>
                        @endforeach
                    </select>
                </div>

                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">域名</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">服务器</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">项目</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">状态</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">最新部署</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">操作</th>
                    </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                    @forelse ($websites as $website)
                        <tr class="hover:bg-gray-50 transition-colors duration-150">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <a href="http://{{ $website->domain }}" target="_blank" rel="noopener noreferrer"
                                   class="text-blue-600 hover:text-blue-900 hover:underline">
                                    {{ $website->domain }}
                                </a>
                                <div class="text-xs text-gray-400 mt-1">
                                    {{ $website->domain_total_records }} 条记录
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($website->domain_server_count > 1)
                                    <div class="text-sm text-gray-900">{{ $website->domain_server_count }} 台服务器</div>
                                    <div class="text-xs text-gray-400 mt-1">含 {{ $website->server?->ip_address ?? '-' }} 等</div>
                                @else
                                    @if($website->server)
                                        <x-server-tooltip
                                            :server="$website->server"
                                            triggerClass="font-medium text-blue-600 cursor-pointer hover:text-blue-900 transition-colors"
                                        />
                                    @else
                                        <span class="text-sm text-gray-500">-</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($website->domain_project_count > 1)
                                    <div class="text-sm text-gray-900">{{ $website->domain_project_count }} 个项目</div>
                                    <div class="text-xs text-gray-400 mt-1">含 {{ $website->project?->name ?? '-' }} 等</div>
                                @else
                                    {{ $website->project?->name ?? '-' }}
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                        @if($website->domain_display_status === 'running') bg-green-100 text-green-800
                                        @elseif($website->domain_display_status === 'stopped') bg-yellow-100 text-yellow-800
                                        @elseif($website->domain_display_status === 'deleted') bg-rose-100 text-rose-800
                                        @else bg-gray-100 text-gray-800
                                        @endif">
                                        @if($website->domain_display_status === 'running')
                                            运行中
                                        @elseif($website->domain_display_status === 'stopped')
                                            已停止
                                        @elseif($website->domain_display_status === 'deleted')
                                            已删除
                                        @else
                                            {{ $website->domain_display_status }}
                                        @endif
                                    </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($website->domain_latest_deployment)
                                    <a href="{{ route('deployments.show', $website->domain_latest_deployment->id) }}"
                                       class="flex flex-col text-blue-600 hover:text-blue-900 hover:underline">
                                        <span class="text-xs">{{ $website->domain_latest_deployment->created_at->diffForHumans() }}</span>
                                        <span class="text-xs text-gray-400">{{ $website->domain_latest_deployment->created_at->format('Y-m-d H:i') }}</span>
                                    </a>
                                @else
                                    <span class="text-xs text-gray-400">暂无部署</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                @if($website->domain_display_status !== 'deleted')
                                    <button wire:click="deploy({{ $website->id }})" class="text-blue-600 hover:text-blue-900 mr-2">更新</button>
                                    <a href="{{ route('websites.deployments', $website->id) }}" class="text-indigo-600 hover:text-indigo-900 mr-2">日志</a>
                                    <button wire:click="delete({{ $website->id }})" wire:confirm="确定要删除吗?" class="text-red-600 hover:text-red-900">删除
                                    </button>
                                @else
                                    <a href="{{ route('websites.deployments', $website->id) }}" class="text-gray-600 hover:text-gray-900">查看历史</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                <div class="flex flex-col items-center">
                                    <svg class="w-12 h-12 text-gray-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                    </svg>
                                    <p class="text-sm font-medium">暂无网站</p>
                                    <p class="text-xs text-gray-400 mt-1">点击"部署网站"开始添加</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>

                <div class="mt-4 overflow-x-auto">
                    <div class="min-w-max flex items-center justify-between gap-6">
                    <div class="flex items-center space-x-2 whitespace-nowrap">
                        <label for="perPage" class="text-sm text-gray-700">每页显示:</label>
                        <select wire:model.live="perPage" id="perPage" class="rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span class="text-sm text-gray-700">共 {{ $websites->total() }} 个</span>
                    </div>

                    <div class="flex items-center gap-4 whitespace-nowrap">
                        <span class="text-sm text-gray-700">
                            @if($websites->count() > 0)
                                显示 {{ $websites->firstItem() }} 到 {{ $websites->lastItem() }} / 共 {{ $websites->total() }} 个
                            @else
                                显示 0 条结果
                            @endif
                        </span>
                        <div>
                            {{ $websites->links('vendor.livewire.tailwind-cn') }}
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
