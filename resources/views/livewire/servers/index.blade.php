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

                <div class="mb-4">
                    <input wire:model.live="search" type="text" placeholder="搜索服务器名称或IP..."
                           class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm w-full">
                </div>

                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">名称</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP地址</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">环境</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">状态</th>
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
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button wire:click="testConnection({{ $server->id }})" class="text-blue-600 hover:text-blue-900 mr-3">测试连接</button>
                                    <a href="{{ route('servers.edit', $server) }}" class="text-indigo-600 hover:text-indigo-900 mr-3">编辑</a>
                                    <button wire:click="delete({{ $server->id }})" wire:confirm="确定要删除这个服务器吗?" class="text-red-600 hover:text-red-900">删除</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $servers->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
