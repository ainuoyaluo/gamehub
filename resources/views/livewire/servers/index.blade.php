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
                                    <button wire:click="testConnection({{ $server->id }})" class="text-blue-600 hover:text-blue-900 mr-3">测试连接</button>
                                    <a href="{{ route('servers.edit', $server) }}" class="text-indigo-600 hover:text-indigo-900 mr-3">编辑</a>
                                    <button wire:click="editServerMembers({{ $server->id }})" class="text-purple-600 hover:text-purple-900 mr-3">人员</button>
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

    {{-- 人员管理 Modal --}}
    @if($editingServerMembersId)
        <div class="fixed inset-0 z-[80] overflow-y-auto" wire:keydown.escape.window="cancelServerMembersEdit">
            <div class="fixed inset-0 bg-gray-900/45" wire:click="cancelServerMembersEdit"></div>

            <div class="relative flex min-h-full items-center justify-center p-4 sm:p-6">
                <div class="w-full max-w-sm rounded-2xl bg-white shadow-2xl ring-1 ring-black/5" wire:click.stop>
                    <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">管理所属人员</h3>
                        <button wire:click="cancelServerMembersEdit" class="text-sm text-gray-500 hover:text-gray-800">关闭</button>
                    </div>

                    <div class="px-6 py-5">
                        @if($personnelItems->isEmpty())
                            <div class="text-center text-gray-500 text-sm py-4">
                                暂无人员字典项，请先前往
                                <a href="{{ route('dicts.index') }}" class="text-blue-600 hover:underline">字典管理</a>
                                添加人员分类和字典项。
                            </div>
                        @else
                            <p class="text-sm text-gray-500 mb-3">选择该服务器的所属人员：</p>
                            <div class="max-h-64 overflow-y-auto border border-gray-200 rounded-md divide-y divide-gray-100">
                                @foreach($personnelItems as $item)
                                    <label class="flex items-center px-4 py-2.5 hover:bg-gray-50 cursor-pointer">
                                        <input type="checkbox"
                                               wire:model="selectedMemberIds"
                                               value="{{ $item->id }}"
                                               class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                        <span class="ml-3 text-sm text-gray-700">{{ $item->label }}</span>
                                        @if($item->remark)
                                            <span class="ml-2 text-xs text-gray-400">{{ $item->remark }}</span>
                                        @endif
                                    </label>
                                @endforeach
                            </div>
                            @if(count($selectedMemberIds) > 0)
                                <div class="mt-3 flex flex-wrap gap-1">
                                    @foreach($personnelItems->whereIn('id', $selectedMemberIds) as $selected)
                                        <span class="px-2 py-0.5 text-xs rounded-full bg-indigo-100 text-indigo-700">
                                            {{ $selected->label }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-gray-100 px-6 py-4">
                        <button wire:click="cancelServerMembersEdit" class="rounded-md px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100">
                            取消
                        </button>
                        <button wire:click="saveServerMembers"
                                wire:loading.attr="disabled"
                                wire:target="saveServerMembers"
                                class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 disabled:opacity-50">
                            <span wire:loading.remove wire:target="saveServerMembers">保存</span>
                            <span wire:loading wire:target="saveServerMembers">保存中...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
