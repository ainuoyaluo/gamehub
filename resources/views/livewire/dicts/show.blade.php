<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <a href="{{ route('dicts.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← 返回字典管理</a>
                        <h2 class="text-2xl font-semibold mt-1">
                            {{ $dictCategory->name }}
                            <span class="text-sm font-normal text-gray-400 font-mono">{{ $dictCategory->code }}</span>
                        </h2>
                    </div>
                    <button type="button" wire:click="showCreate" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-sm">
                        新增字典项
                    </button>
                </div>

                @if($dictCategory->remark)
                    <p class="text-sm text-gray-500 mb-4">{{ $dictCategory->remark }}</p>
                @endif

                @if (session()->has('message'))
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4">
                        {{ session('message') }}
                    </div>
                @endif

                @if (session()->has('error'))
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4">
                        {{ session('error') }}
                    </div>
                @endif

                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">名称 (label)</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">值 (value)</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">备注</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">排序</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">状态</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">引用</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">操作</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        {{-- 行内新增表单 --}}
                        @if($showCreateForm)
                            <tr class="bg-blue-50">
                                <td class="px-6 py-3">
                                    <input wire:model="newLabel" type="text" placeholder="名称（必填）"
                                           class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                    @error('newLabel') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </td>
                                <td class="px-6 py-3">
                                    <input wire:model="newValue" type="text" placeholder="值（可选）"
                                           class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                </td>
                                <td class="px-6 py-3">
                                    <input wire:model="newRemark" type="text" placeholder="备注（可选）"
                                           class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                </td>
                                <td class="px-6 py-3">
                                    <input wire:model="newSortOrder" type="number" min="0"
                                           class="w-20 border-gray-300 rounded-md shadow-sm text-sm">
                                </td>
                                <td class="px-6 py-3 text-sm text-gray-400">-</td>
                                <td class="px-6 py-3 text-sm text-gray-400">-</td>
                                <td class="px-6 py-3 whitespace-nowrap">
                                    <button type="button" wire:click="create" class="text-green-600 hover:text-green-800 text-sm font-medium mr-3">保存</button>
                                    <button type="button" wire:click="cancelCreate" class="text-gray-500 hover:text-gray-700 text-sm">取消</button>
                                </td>
                            </tr>
                        @endif

                        @forelse($items as $item)
                            @if($editingId === $item->id)
                                {{-- 行内编辑状态 --}}
                                <tr wire:key="dict-item-edit-{{ $item->id }}" class="bg-yellow-50">
                                    <td class="px-6 py-3">
                                        <input wire:model="editingLabel" type="text"
                                               class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                        @error('editingLabel') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                    </td>
                                    <td class="px-6 py-3">
                                        <input wire:model="editingValue" type="text"
                                               class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                    </td>
                                    <td class="px-6 py-3">
                                        <input wire:model="editingRemark" type="text"
                                               class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                    </td>
                                    <td class="px-6 py-3">
                                        <input wire:model="editingSortOrder" type="number" min="0"
                                               class="w-20 border-gray-300 rounded-md shadow-sm text-sm">
                                    </td>
                                    <td class="px-6 py-3 text-sm text-gray-400">-</td>
                                    <td class="px-6 py-3 text-sm text-gray-400">-</td>
                                    <td class="px-6 py-3 whitespace-nowrap">
                                        <button type="button" wire:click="saveEdit" class="text-green-600 hover:text-green-800 text-sm font-medium mr-3">保存</button>
                                        <button type="button" wire:click="cancelEdit" class="text-gray-500 hover:text-gray-700 text-sm">取消</button>
                                    </td>
                                </tr>
                            @else
                                {{-- 正常展示行 --}}
                                <tr wire:key="dict-item-view-{{ $item->id }}" class="hover:bg-gray-50 {{ !$item->is_active ? 'opacity-60' : '' }}">
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $item->label }}</td>
                                    <td class="px-6 py-4 text-sm font-mono text-gray-500">{{ $item->value ?: '-' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-500">{{ $item->remark ?: '-' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-500">{{ $item->sort_order }}</td>
                                    <td class="px-6 py-4">
                                        <button type="button" wire:click="toggleActive({{ $item->id }})"
                                                class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                                {{ $item->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $item->is_active ? '启用' : '停用' }}
                                        </button>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-gray-400">
                                        @if($item->servers_count > 0 || $item->domains_count > 0)
                                            @if($item->servers_count > 0)
                                                <span>{{ $item->servers_count }} 台服务器</span>
                                            @endif
                                            @if($item->domains_count > 0)
                                                <span class="ml-1">{{ $item->domains_count }} 个域名</span>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <button type="button" wire:click="editItem({{ $item->id }})" class="text-amber-600 hover:text-amber-900 mr-3">编辑</button>
                                        <button type="button" wire:click="deleteItem({{ $item->id }})"
                                                wire:confirm="确定要删除「{{ $item->label }}」吗？"
                                                class="text-red-600 hover:text-red-900">删除</button>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500 text-sm">暂无字典项，点击「新增字典项」开始添加</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $items->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
