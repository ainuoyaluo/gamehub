<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <h2 class="text-2xl font-semibold mb-6">添加项目</h2>

                @if (session()->has('message'))
                    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                        {{ session('message') }}
                    </div>
                @endif

                @if (session()->has('error'))
                    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                        {{ session('error') }}
                    </div>
                @endif

                <!-- 标签页导航 -->
                <div class="mb-6 border-b border-gray-200">
                    <nav class="-mb-px flex space-x-8">
                        <button
                            type="button"
                            wire:click="switchTab('basic')"
                            class="@if($activeTab === 'basic') border-blue-500 text-blue-600 @else border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 @endif whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                            基本信息
                        </button>
                        <button
                            type="button"
                            wire:click="switchTab('scripts')"
                            class="@if($activeTab === 'scripts') border-blue-500 text-blue-600 @else border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 @endif whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                            部署脚本
                        </button>
                    </nav>
                </div>

                <form wire:submit="save">
                    <!-- 基本信息标签页 -->
                    <div class="@if($activeTab !== 'basic') hidden @endif">
                        <div class="grid grid-cols-1 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">项目名称 *</label>
                                <input wire:model="name" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                @error('name') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700">项目类型 *</label>
                                <select wire:model="type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                    @foreach(config('deploy.project_types') as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('type') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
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

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Git 用户名 *</label>
                                    <input wire:model="git_username" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                    @error('git_username') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Git 密码/Token *</label>
                                    <div class="relative mt-1" x-data="{ show: false }">
                                        <input wire:model="git_password" :type="show ? 'text' : 'password'" class="block w-full rounded-md border-gray-300 shadow-sm pr-10">
                                        <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">
                                            <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <svg x-show="show" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                            </svg>
                                        </button>
                                    </div>
                                    @error('git_password') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 部署脚本标签页 -->
                    <div class="@if($activeTab !== 'scripts') hidden @endif">
                        <div class="space-y-6">
                            <!-- 创建脚本 -->
                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <label class="block text-sm font-medium text-gray-700">创建网站脚本</label>
                                    <div class="space-x-2">
                                        <button type="button"
                                                wire:click="validateScript('deploy')"
                                                class="text-sm text-green-600 hover:text-green-800">
                                            ✓ 验证脚本
                                        </button>
                                        <button type="button"
                                                wire:click="loadTemplate('deploy')"
                                                class="text-sm text-blue-600 hover:text-blue-800">
                                            📋 加载模板
                                        </button>
                                    </div>
                                </div>
                                <textarea wire:model="deploy_script"
                                          rows="12"
                                          placeholder="#!/bin/bash&#10;DOMAIN=$1&#10;echo &quot;开始创建网站: $DOMAIN&quot;"
                                          class="mt-1 block w-full rounded-md border-gray-300 shadow-sm font-mono text-sm"></textarea>
                                @error('deploy_script') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                <p class="mt-1 text-sm text-gray-500">脚本将接收域名作为第一个参数 ($1)</p>

                                @if($validationResults['deploy'])
                                    <div class="mt-2">
                                        @if(!$validationResults['deploy']['valid'])
                                            <div class="bg-red-50 border border-red-200 rounded p-3">
                                                <p class="text-sm font-medium text-red-800 mb-2">❌ 发现错误:</p>
                                                <ul class="list-disc list-inside text-sm text-red-700 space-y-1">
                                                    @foreach($validationResults['deploy']['errors'] as $error)
                                                        <li>{{ $error }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                        @if(!empty($validationResults['deploy']['warnings']))
                                            <div class="bg-yellow-50 border border-yellow-200 rounded p-3 mt-2">
                                                <p class="text-sm font-medium text-yellow-800 mb-2">⚠️ 警告:</p>
                                                <ul class="list-disc list-inside text-sm text-yellow-700 space-y-1">
                                                    @foreach($validationResults['deploy']['warnings'] as $warning)
                                                        <li>{{ $warning }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                        @if($validationResults['deploy']['valid'] && empty($validationResults['deploy']['warnings']))
                                            <div class="bg-green-50 border border-green-200 rounded p-3">
                                                <p class="text-sm text-green-700">✓ 脚本验证通过,未发现问题</p>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <!-- 更新脚本 -->
                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <label class="block text-sm font-medium text-gray-700">更新网站脚本</label>
                                    <div class="space-x-2">
                                        <button type="button"
                                                wire:click="validateScript('update')"
                                                class="text-sm text-green-600 hover:text-green-800">
                                            ✓ 验证脚本
                                        </button>
                                        <button type="button"
                                                wire:click="loadTemplate('update')"
                                                class="text-sm text-blue-600 hover:text-blue-800">
                                            📋 加载模板
                                        </button>
                                    </div>
                                </div>
                                <textarea wire:model="update_script"
                                          rows="12"
                                          placeholder="#!/bin/bash&#10;DOMAIN=$1&#10;echo &quot;开始更新网站: $DOMAIN&quot;"
                                          class="mt-1 block w-full rounded-md border-gray-300 shadow-sm font-mono text-sm"></textarea>
                                @error('update_script') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                <p class="mt-1 text-sm text-gray-500">脚本将接收域名作为第一个参数 ($1)</p>

                                @if($validationResults['update'])
                                    <div class="mt-2">
                                        @if(!$validationResults['update']['valid'])
                                            <div class="bg-red-50 border border-red-200 rounded p-3">
                                                <p class="text-sm font-medium text-red-800 mb-2">❌ 发现错误:</p>
                                                <ul class="list-disc list-inside text-sm text-red-700 space-y-1">
                                                    @foreach($validationResults['update']['errors'] as $error)
                                                        <li>{{ $error }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                        @if(!empty($validationResults['update']['warnings']))
                                            <div class="bg-yellow-50 border border-yellow-200 rounded p-3 mt-2">
                                                <p class="text-sm font-medium text-yellow-800 mb-2">⚠️ 警告:</p>
                                                <ul class="list-disc list-inside text-sm text-yellow-700 space-y-1">
                                                    @foreach($validationResults['update']['warnings'] as $warning)
                                                        <li>{{ $warning }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                        @if($validationResults['update']['valid'] && empty($validationResults['update']['warnings']))
                                            <div class="bg-green-50 border border-green-200 rounded p-3">
                                                <p class="text-sm text-green-700">✓ 脚本验证通过,未发现问题</p>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <!-- 删除脚本 -->
                            <div>
                                <div class="flex justify-between items-center mb-2">
                                    <label class="block text-sm font-medium text-gray-700">删除网站脚本</label>
                                    <div class="space-x-2">
                                        <button type="button"
                                                wire:click="validateScript('delete')"
                                                class="text-sm text-green-600 hover:text-green-800">
                                            ✓ 验证脚本
                                        </button>
                                        <button type="button"
                                                wire:click="loadTemplate('delete')"
                                                class="text-sm text-blue-600 hover:text-blue-800">
                                            📋 加载模板
                                        </button>
                                    </div>
                                </div>
                                <textarea wire:model="delete_script"
                                          rows="12"
                                          placeholder="#!/bin/bash&#10;DOMAIN=$1&#10;echo &quot;开始删除网站: $DOMAIN&quot;"
                                          class="mt-1 block w-full rounded-md border-gray-300 shadow-sm font-mono text-sm"></textarea>
                                @error('delete_script') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                                <p class="mt-1 text-sm text-gray-500">脚本将接收域名作为第一个参数 ($1)</p>

                                @if($validationResults['delete'])
                                    <div class="mt-2">
                                        @if(!$validationResults['delete']['valid'])
                                            <div class="bg-red-50 border border-red-200 rounded p-3">
                                                <p class="text-sm font-medium text-red-800 mb-2">❌ 发现错误:</p>
                                                <ul class="list-disc list-inside text-sm text-red-700 space-y-1">
                                                    @foreach($validationResults['delete']['errors'] as $error)
                                                        <li>{{ $error }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                        @if(!empty($validationResults['delete']['warnings']))
                                            <div class="bg-yellow-50 border border-yellow-200 rounded p-3 mt-2">
                                                <p class="text-sm font-medium text-yellow-800 mb-2">⚠️ 警告:</p>
                                                <ul class="list-disc list-inside text-sm text-yellow-700 space-y-1">
                                                    @foreach($validationResults['delete']['warnings'] as $warning)
                                                        <li>{{ $warning }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                        @if($validationResults['delete']['valid'] && empty($validationResults['delete']['warnings']))
                                            <div class="bg-green-50 border border-green-200 rounded p-3">
                                                <p class="text-sm text-green-700">✓ 脚本验证通过,未发现问题</p>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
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
