@props([
    'server',
    'triggerClass' => 'font-medium text-gray-900 cursor-pointer hover:text-blue-600 transition-colors',
])

<div class="text-sm relative" x-data="{ showTooltip: false, hoverTimeout: null }">
    <!-- 触发元素 -->
    <div class="{{ $triggerClass }}"
         @mouseenter="clearTimeout(hoverTimeout); showTooltip = true;"
         @mouseleave="hoverTimeout = setTimeout(() => { showTooltip = false; }, 100);">
        {{ $server->ip_address }}
    </div>

    <!-- 悬浮提示框 -->
    <div x-show="showTooltip"
         @mouseenter="clearTimeout(hoverTimeout); showTooltip = true;"
         @mouseleave="hoverTimeout = setTimeout(() => { showTooltip = false; }, 100);"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 transform scale-95"
         x-transition:enter-end="opacity-100 transform scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 transform scale-100"
         x-transition:leave-end="opacity-0 transform scale-95"
         class="absolute z-50 left-0 top-full mt-2 w-80 bg-white rounded-lg shadow-xl border border-gray-200 p-4"
         style="pointer-events: auto;">

        <div class="space-y-3">
            <!-- 服务器名称 -->
            <div class="border-b border-gray-200 pb-2">
                <h3 class="font-semibold text-gray-900 text-base">{{ $server->name }}</h3>
            </div>

            <!-- 基本信息 -->
            <div class="space-y-2 text-sm">
                <!-- IP 地址 -->
                <div class="flex items-start">
                    <span class="text-gray-500 w-20 flex-shrink-0">IP地址:</span>
                    <span class="text-gray-900 font-medium">{{ $server->ip_address }}</span>
                </div>

                <!-- 环境 -->
                @if($server->environment)
                    <div class="flex items-start">
                        <span class="text-gray-500 w-20 flex-shrink-0">环境:</span>
                        <x-environment-badge :environment="$server->environment" />
                    </div>
                @endif

                <!-- SSH 信息 -->
                <div class="flex items-start">
                    <span class="text-gray-500 w-20 flex-shrink-0">SSH:</span>
                    <span class="text-gray-900 font-mono text-xs">
                        {{ $server->ssh_username }}{{ '@' }}{{ $server->ip_address }}:{{ $server->ssh_port }}
                    </span>
                </div>

                <!-- 描述 -->
                @if($server->description)
                    <div class="flex items-start">
                        <span class="text-gray-500 w-20 flex-shrink-0">描述:</span>
                        <span class="text-gray-900">{{ $server->description }}</span>
                    </div>
                @endif

                <!-- 宝塔面板链接 -->
                @if($server->bt_panel_url)
                    <div class="flex items-start pt-2 border-t border-gray-100">
                        <span class="text-gray-500 w-20 flex-shrink-0">宝塔面板:</span>
                        <a href="{{ $server->bt_panel_url }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="text-blue-600 hover:text-blue-800 hover:underline flex items-center gap-1">
                            打开面板
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                            </svg>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
