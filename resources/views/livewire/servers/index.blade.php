<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-2xl font-semibold">服务器管理</h2>
                    <a href="{{ route('servers.create') }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                        添加服务器
                    </a>
                </div>

                @if (session()->has('message'))
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                        <span class="block sm:inline">{{ session('message') }}</span>
                    </div>
                @endif

                @if (session()->has('error'))
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                        <span class="block sm:inline">{{ session('error') }}</span>
                    </div>
                @endif

                <div class="flex items-center gap-3 mb-4">
                    <input wire:model.live="search" type="text" placeholder="搜索服务器名称或IP..."
                           class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm w-64">
                    <select wire:model.live="filterMember" class="rounded-md border-gray-300 shadow-sm text-sm w-36">
                        <option value="">所属人员</option>
                        @foreach($personnelItems as $item)
                            <option value="{{ $item->id }}">{{ $item->label }}</option>
                        @endforeach
                    </select>
                </div>

                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">名称</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP地址</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">环境</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">状态</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">所属人员</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">操作</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach ($servers as $server)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $server->name }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($server->bt_panel_url)
                                        <a href="{{ $server->bt_panel_url }}" target="_blank" rel="noopener noreferrer"
                                           class="text-blue-600 hover:text-blue-900 hover:underline">
                                            {{ $server->ip_address }}
                                        </a>
                                    @else
                                        {{ $server->ip_address }}
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                        {{ $server->environment === 'prod' ? 'bg-red-100 text-red-800' : '' }}
                                        {{ $server->environment === 'test' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                        {{ $server->environment === 'dev' ? 'bg-green-100 text-green-800' : '' }}">
                                        {{ $server->environment === 'prod' ? '生产' : ($server->environment === 'test' ? '测试' : '开发') }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                        {{ $server->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                        {{ $server->status === 'active' ? '激活' : '停用' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    {{-- 最多展示 3 个人员 tag，多余的显示 +N --}}
                                    @php $members = $server->members; @endphp
                                    @if($members->isNotEmpty())
                                        <div class="flex flex-wrap gap-1 items-center">
                                            @foreach($members->take(3) as $member)
                                                <span class="px-2 py-0.5 text-xs rounded-full bg-indigo-100 text-indigo-700">
                                                    {{ $member->label }}
                                                </span>
                                            @endforeach
                                            @if($members->count() > 3)
                                                <span class="text-xs text-gray-400">+{{ $members->count() - 3 }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400">未设置</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button type="button" wire:click="testConnection({{ $server->id }})" class="text-blue-600 hover:text-blue-900 mr-3">测试连接</button>
                                    <a href="{{ route('servers.edit', $server) }}" class="text-indigo-600 hover:text-indigo-900 mr-3">编辑</a>
                                    <button type="button" wire:click="delete({{ $server->id }})" wire:confirm="确定要删除这个服务器吗?" class="text-red-600 hover:text-red-900">删除</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="mt-4 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <label for="perPage" class="text-sm text-gray-700">每页显示:</label>
                        <select wire:model.live="perPage" id="perPage" class="rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                        <span class="text-sm text-gray-700">共 {{ $servers->total() }} 台</span>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="text-sm text-gray-700">
                            @if($servers->count() > 0)
                                显示 {{ $servers->firstItem() }} 到 {{ $servers->lastItem() }} / 共 {{ $servers->total() }} 台
                            @else
                                显示 0 条结果
                            @endif
                        </span>
                        <div>
                            {{ $servers->links('vendor.livewire.tailwind-cn') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
