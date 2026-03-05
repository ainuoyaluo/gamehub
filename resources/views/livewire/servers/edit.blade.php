<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <h2 class="text-2xl font-semibold mb-6">编辑服务器</h2>

                <form wire:submit="save">
                    <div class="grid grid-cols-1 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">服务器名称 *</label>
                            <input wire:model="name" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('name') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">IP地址 *</label>
                            <input wire:model="ip_address" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('ip_address') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">环境类型 *</label>
                            <select wire:model="environment" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <option value="dev">开发环境</option>
                                <option value="test">测试环境</option>
                                <option value="prod">生产环境</option>
                            </select>
                            @error('environment') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">SSH端口 *</label>
                                <input wire:model="ssh_port" type="number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                @error('ssh_port') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700">SSH用户名 *</label>
                                <input wire:model="ssh_username" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                @error('ssh_username') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">SSH密码（留空表示不修改）</label>
                            <input wire:model="ssh_password" type="password" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('ssh_password') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">状态 *</label>
                            <select wire:model="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <option value="active">激活</option>
                                <option value="inactive">停用</option>
                            </select>
                            @error('status') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">描述</label>
                            <textarea wire:model="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></textarea>
                            @error('description') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">宝塔面板地址</label>
                            <input wire:model="bt_panel_url" type="text" placeholder="https://panel.example.com:8888"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('bt_panel_url') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">宝塔Api密钥</label>
                            <input wire:model="bt_panel_key" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('bt_panel_key') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        {{-- 所属人员多选区块 --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">所属人员</label>
                            @if($personnelItems->isEmpty())
                                <p class="text-sm text-gray-400">
                                    暂无人员字典项，请先前往
                                    <a href="{{ route('dicts.index') }}" class="text-blue-600 hover:underline">字典管理</a>
                                    添加人员。
                                </p>
                            @else
                                {{-- 已选人员 tags --}}
                                @if(count($selectedMemberIds) > 0)
                                    <div class="flex flex-wrap gap-1 mb-2">
                                        @foreach($personnelItems->whereIn('id', $selectedMemberIds) as $selected)
                                            <span class="px-2 py-0.5 text-xs rounded-full bg-indigo-100 text-indigo-700">
                                                {{ $selected->label }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                                <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-md divide-y divide-gray-100">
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
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end space-x-3">
                        <a href="{{ route('servers.index') }}"
                           class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
                            取消
                        </a>
                        <button type="submit"
                                class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                            更新
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
