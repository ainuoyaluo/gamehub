<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <h2 class="text-2xl font-semibold mb-6">部署新网站</h2>

                <form wire:submit="save">
                    <div class="grid grid-cols-1 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">域名 *</label>
                            <input wire:model="domain" type="text" placeholder="example.com" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('domain') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">选择服务器 *</label>
                            <div class="mt-1">
                                <x-server-select
                                    :servers="$servers"
                                    wire-model="server_id"
                                    placeholder="请选择服务器"
                                />
                            </div>
                            @error('server_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        @if($server_id)
                            <div>
                                <label class="block text-sm font-medium text-gray-700">所属人员</label>
                                @if($personnelItems->isEmpty())
                                    <p class="mt-1 text-xs text-gray-400">
                                        暂无人员字典项，请先前往
                                        <a href="{{ route('dicts.index') }}" class="text-blue-600 hover:underline">字典管理</a>
                                        添加人员。
                                    </p>
                                @else
                                    @if(count($memberIds) > 0)
                                        <div class="mt-2 flex flex-wrap gap-1">
                                            @foreach($personnelItems->whereIn('id', $memberIds) as $selected)
                                                <span class="px-2 py-0.5 text-xs rounded-full bg-indigo-100 text-indigo-700">
                                                    {{ $selected->label }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                    <div class="mt-2 max-h-40 overflow-y-auto border border-gray-200 rounded-md divide-y divide-gray-100">
                                        @foreach($personnelItems as $item)
                                            <label class="flex items-center px-4 py-2 hover:bg-gray-50 cursor-pointer">
                                                <input type="checkbox"
                                                       wire:model="memberIds"
                                                       value="{{ $item->id }}"
                                                       class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                                <span class="ml-3 text-sm text-gray-700">{{ $item->label }}</span>
                                                @if($item->remark)
                                                    <span class="ml-2 text-xs text-gray-400">{{ $item->remark }}</span>
                                                @endif
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('memberIds.*') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                @endif
                            </div>
                        @endif

                        <div>
                            <label class="block text-sm font-medium text-gray-700">选择项目 *</label>
                            <select wire:model="project_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <option value="">请选择项目</option>
                                @foreach($projects as $project)
                                    <option value="{{ $project->id }}">{{ $project->name }} ({{ config('deploy.project_types')[$project->type] }})</option>
                                @endforeach
                            </select>
                            @error('project_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Git 分支 *</label>
                            <input wire:model="branch" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('branch') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex items-center">
                            <input wire:model="has_database" type="checkbox" class="rounded border-gray-300">
                            <label class="ml-2 text-sm text-gray-700">创建数据库</label>
                        </div>

                        <div class="flex items-center">
                            <input wire:model="has_ssl" type="checkbox" class="rounded border-gray-300">
                            <label class="ml-2 text-sm text-gray-700">启用 SSL</label>
                        </div>

                        @if($has_ssl)
                            <div>
                                <label class="block text-sm font-medium text-gray-700">SSL 类型</label>
                                <select wire:model="ssl_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                    <option value="none">无</option>
                                    <option value="letsencrypt">Let's Encrypt</option>
                                    <option value="custom">自定义证书</option>
                                </select>
                            </div>
                        @endif

                        <div>
                            <label class="block text-sm font-medium text-gray-700">垂直领域（资讯类项目）</label>
                            <input wire:model="vertical_field" type="text" placeholder="如：科技、财经等" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('vertical_field') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end space-x-3">
                        <a href="{{ route('websites.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
                            取消
                        </a>
                        <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                            开始部署
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
