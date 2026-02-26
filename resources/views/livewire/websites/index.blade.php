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

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <input wire:model.live="search" type="text" placeholder="搜索域名..." class="rounded-md border-gray-300 shadow-sm">
                    <select wire:model.live="filterStatus" class="rounded-md border-gray-300 shadow-sm">
                        <option value="">所有状态</option>
                        <option value="running">运行中</option>
                        <option value="stopped">已停止</option>
                        <option value="deleted">已删除</option>
                    </select>
                    <select wire:model.live="filterServer" class="rounded-md border-gray-300 shadow-sm">
                        <option value="">所有服务器</option>
                        @foreach($servers as $server)
                            <option value="{{ $server->id }}">{{ $server->name }}</option>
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
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">操作</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach ($websites as $website)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $website->domain }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $website->server->name }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $website->project->name }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                        @if($website->status === 'running') bg-green-100 text-green-800
                                        @elseif($website->status === 'stopped') bg-yellow-100 text-yellow-800
                                        @elseif($website->status === 'deleted') bg-gray-100 text-gray-800
                                        @else bg-gray-100 text-gray-800
                                        @endif">
                                        @if($website->status === 'running') 运行中
                                        @elseif($website->status === 'stopped') 已停止
                                        @elseif($website->status === 'deleted') 已删除
                                        @else {{ $website->status }}
                                        @endif
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    @if($website->status !== 'deleted')
                                        <button wire:click="deploy({{ $website->id }})" class="text-blue-600 hover:text-blue-900 mr-2">更新</button>
                                        <a href="{{ route('websites.deployments', $website->id) }}" class="text-indigo-600 hover:text-indigo-900 mr-2">日志</a>
                                        <button wire:click="delete({{ $website->id }})" wire:confirm="确定要删除吗?" class="text-red-600 hover:text-red-900">删除</button>
                                    @else
                                        <a href="{{ route('websites.deployments', $website->id) }}" class="text-gray-600 hover:text-gray-900">查看历史</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $websites->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
