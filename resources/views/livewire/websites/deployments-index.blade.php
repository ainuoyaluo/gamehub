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
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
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
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $website->server->name }}</td>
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

                <div class="mt-4">
                    {{ $deployments->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

