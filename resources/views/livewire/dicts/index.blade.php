<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-2xl font-semibold">字典管理</h2>
                    <button type="button" wire:click="showCreate" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-sm">
                        新增分类
                    </button>
                </div>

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

                <div class="mb-4">
                    <input wire:model.live="search" type="text" placeholder="搜索分类名称或标识..."
                           class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm w-full text-sm">
                </div>

                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">分类标识</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">名称</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">备注</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">排序</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">字典项数</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">操作</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        {{-- 行内新增表单 --}}
                        @if($showCreateForm)
                            <tr class="bg-blue-50">
                                <td class="px-6 py-3">
                                    <input wire:model="newCode" type="text" placeholder="如 personnel"
                                           class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                    @error('newCode') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </td>
                                <td class="px-6 py-3">
                                    <input wire:model="newName" type="text" placeholder="如 人员"
                                           class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                    @error('newName') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </td>
                                <td class="px-6 py-3">
                                    <input wire:model="newRemark" type="text" placeholder="备注（可选）"
                                           class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                </td>
                                <td class="px-6 py-3">
                                    <input wire:model="newSortOrder" type="number" min="0"
                                           class="w-20 border-gray-300 rounded-md shadow-sm text-sm">
                                </td>
                                <td class="px-6 py-3">-</td>
                                <td class="px-6 py-3 whitespace-nowrap">
                                    <button type="button" wire:click="create" class="text-green-600 hover:text-green-800 text-sm font-medium mr-3">保存</button>
                                    <button type="button" wire:click="cancelCreate" class="text-gray-500 hover:text-gray-700 text-sm">取消</button>
                                </td>
                            </tr>
                        @endif

                        @forelse($categories as $category)
                            @if($editingId === $category->id)
                                {{-- 行内编辑状态 --}}
                                <tr wire:key="dict-category-edit-{{ $category->id }}" class="bg-yellow-50">
                                    <td class="px-6 py-3 text-sm text-gray-500">{{ $category->code }}</td>
                                    <td class="px-6 py-3">
                                        <input wire:model="editingName" type="text"
                                               class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                        @error('editingName') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                    </td>
                                    <td class="px-6 py-3">
                                        <input wire:model="editingRemark" type="text"
                                               class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                    </td>
                                    <td class="px-6 py-3">
                                        <input wire:model="editingSortOrder" type="number" min="0"
                                               class="w-20 border-gray-300 rounded-md shadow-sm text-sm">
                                    </td>
                                    <td class="px-6 py-3 text-sm text-gray-500">{{ $category->items_count }}</td>
                                    <td class="px-6 py-3 whitespace-nowrap">
                                        <button type="button" wire:click="saveEdit" class="text-green-600 hover:text-green-800 text-sm font-medium mr-3">保存</button>
                                        <button type="button" wire:click="cancelEdit" class="text-gray-500 hover:text-gray-700 text-sm">取消</button>
                                    </td>
                                </tr>
                            @else
                                {{-- 正常展示行 --}}
                                <tr wire:key="dict-category-view-{{ $category->id }}" class="hover:bg-gray-50">
                                    <td class="px-6 py-4 text-sm font-mono text-gray-600">{{ $category->code }}</td>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $category->name }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-500">{{ $category->remark ?: '-' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-500">{{ $category->sort_order }}</td>
                                    <td class="px-6 py-4">
                                        <a href="{{ route('dicts.show', $category) }}"
                                           class="text-blue-600 hover:text-blue-900 text-sm font-medium">
                                            {{ $category->items_count }} 项
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="{{ route('dicts.show', $category) }}" class="text-indigo-600 hover:text-indigo-900 mr-3">查看</a>
                                        <button type="button" wire:click="editCategory({{ $category->id }})" class="text-amber-600 hover:text-amber-900 mr-3">编辑</button>
                                        <button type="button" wire:click="deleteCategory({{ $category->id }})"
                                                wire:confirm="确定要删除分类「{{ $category->name }}」吗？"
                                                class="text-red-600 hover:text-red-900">删除</button>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500 text-sm">暂无字典分类</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $categories->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
