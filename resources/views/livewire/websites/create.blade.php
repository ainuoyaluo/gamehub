<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <h2 class="text-2xl font-semibold mb-6">部署新网站</h2>

                <form wire:submit="save">
                    <div class="grid grid-cols-1 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">选择服务器 *</label>
                            <select wire:model="server_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <option value="">请选择服务器</option>
                                @foreach($servers as $server)
                                    <option value="{{ $server->id }}">{{ $server->name }} ({{ $server->ip_address }})</option>
                                @endforeach
                            </select>
                            @error('server_id') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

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
                            <label class="block text-sm font-medium text-gray-700">域名 *</label>
                            <input wire:model="domain" type="text" placeholder="example.com" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('domain') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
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
