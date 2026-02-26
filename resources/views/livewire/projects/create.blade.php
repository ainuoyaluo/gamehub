<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <h2 class="text-2xl font-semibold mb-6">添加项目</h2>

                <form wire:submit="save">
                    <div class="grid grid-cols-1 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">项目名称 *</label>
                            <input wire:model="name" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('name') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">项目描述</label>
                            <textarea wire:model="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></textarea>
                            @error('description') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Git 仓库地址 *</label>
                            <input wire:model="git_repository" type="text" placeholder="https://github.com/username/repo.git"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('git_repository') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Git 认证方式 *</label>
                            <select wire:model.live="git_auth_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <option value="ssh">SSH 密钥</option>
                                <option value="password">用户名密码</option>
                            </select>
                            @error('git_auth_type') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>

                        @if($git_auth_type === 'ssh')
                            <div>
                                <label class="block text-sm font-medium text-gray-700">SSH 私钥 *</label>
                                <textarea wire:model="git_ssh_key" rows="8" placeholder="-----BEGIN RSA PRIVATE KEY-----
...
-----END RSA PRIVATE KEY-----" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm font-mono text-sm"></textarea>
                                @error('git_ssh_key') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                <p class="mt-1 text-sm text-gray-500">请粘贴完整的 SSH 私钥内容</p>
                            </div>
                        @else
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Git 用户名 *</label>
                                    <input wire:model="git_username" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                    @error('git_username') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Git 密码/Token *</label>
                                    <input wire:model="git_password" type="password" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                    @error('git_password') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        @endif

                        <div>
                            <label class="block text-sm font-medium text-gray-700">项目类型 *</label>
                            <select wire:model="type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                @foreach(config('deploy.project_types') as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('type') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end space-x-3">
                        <a href="{{ route('projects.index') }}"
                           class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
                            取消
                        </a>
                        <button type="submit"
                                class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                            保存
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
