@props([
    'server',
    'triggerClass' => 'font-medium text-gray-900 cursor-pointer hover:text-blue-600 transition-colors',
])

<div class="text-sm relative inline-block"
     x-data="{
        showTooltip: false,
        hoverTimeout: null,
        hideDelay: 180,
        gap: 8,
        viewportPadding: 12,
        forceTopThreshold: 0.66,
        forceRightThreshold: 0.66,
        listenersAttached: false,
        viewportChangeHandler: null,
        tooltipStyle: 'left: -9999px; top: -9999px; pointer-events: auto;',
        init() {
            this.viewportChangeHandler = () => this.handleViewportChange();
        },
        cancelClose() {
            clearTimeout(this.hoverTimeout);
        },
        openTooltip() {
            this.cancelClose();
            this.showTooltip = true;
            this.$nextTick(() => {
                this.updatePosition();
                this.attachWindowListeners();
            });
        },
        closeTooltip() {
            this.cancelClose();
            this.hoverTimeout = setTimeout(() => {
                this.showTooltip = false;
                this.detachWindowListeners();
            }, this.hideDelay);
        },
        attachWindowListeners() {
            if (this.listenersAttached) return;
            window.addEventListener('scroll', this.viewportChangeHandler, true);
            window.addEventListener('resize', this.viewportChangeHandler);
            this.listenersAttached = true;
        },
        detachWindowListeners() {
            if (!this.listenersAttached) return;
            window.removeEventListener('scroll', this.viewportChangeHandler, true);
            window.removeEventListener('resize', this.viewportChangeHandler);
            this.listenersAttached = false;
        },
        handleViewportChange() {
            if (!this.showTooltip) return;
            this.updatePosition();
        },
        updatePosition() {
            if (!this.$refs.trigger || !this.$refs.tooltip) return;

            const triggerRect = this.$refs.trigger.getBoundingClientRect();
            const tooltipRect = this.$refs.tooltip.getBoundingClientRect();
            const viewportWidth = window.innerWidth;
            const viewportHeight = window.innerHeight;

            const spaceAbove = triggerRect.top;
            const spaceBelow = viewportHeight - triggerRect.bottom;
            const needHeight = tooltipRect.height + this.gap;

            const inBottomZone = triggerRect.bottom >= (viewportHeight * this.forceTopThreshold);
            const canPlaceTop = spaceAbove >= needHeight;
            const canPlaceBottom = spaceBelow >= needHeight;

            let verticalPlacement = 'bottom';
            if (inBottomZone && canPlaceTop) {
                verticalPlacement = 'top';
            } else if (!canPlaceBottom && canPlaceTop) {
                verticalPlacement = 'top';
            } else if (!canPlaceTop && canPlaceBottom) {
                verticalPlacement = 'bottom';
            } else if (inBottomZone) {
                verticalPlacement = 'top';
            } else {
                verticalPlacement = spaceBelow >= spaceAbove ? 'bottom' : 'top';
            }

            const inLowerArea = triggerRect.bottom >= (viewportHeight * this.forceRightThreshold);
            const leftAlignLeft = triggerRect.left;
            const rightAlignLeft = triggerRect.right - tooltipRect.width;
            const canLeftAlign = leftAlignLeft + tooltipRect.width <= viewportWidth - this.viewportPadding;
            const canRightAlign = rightAlignLeft >= this.viewportPadding;

            let horizontalPlacement = inLowerArea ? 'right' : 'left';
            if (horizontalPlacement === 'left' && !canLeftAlign && canRightAlign) {
                horizontalPlacement = 'right';
            } else if (horizontalPlacement === 'right' && !canRightAlign && canLeftAlign) {
                horizontalPlacement = 'left';
            }

            let left = horizontalPlacement === 'right' ? rightAlignLeft : leftAlignLeft;
            let top = verticalPlacement === 'top'
                ? triggerRect.top - tooltipRect.height - this.gap
                : triggerRect.bottom + this.gap;

            left = Math.max(
                this.viewportPadding,
                Math.min(left, viewportWidth - tooltipRect.width - this.viewportPadding)
            );
            top = Math.max(
                this.viewportPadding,
                Math.min(top, viewportHeight - tooltipRect.height - this.viewportPadding)
            );

            this.tooltipStyle = `left: ${left}px; top: ${top}px; pointer-events: auto;`;
        }
     }">
    <!-- 触发元素 -->
    <div class="{{ $triggerClass }}"
         x-ref="trigger"
         @mouseenter="openTooltip()"
         @mouseleave="closeTooltip()">
        {{ $server->ip_address }}
    </div>

    <template x-teleport="body">
        <!-- 悬浮提示框 -->
        <div x-show="showTooltip"
             x-cloak
             x-ref="tooltip"
             @mouseenter="cancelClose()"
             @mouseleave="closeTooltip()"
             x-transition:enter="transition ease-out duration-100"
             x-transition:enter-start="opacity-0 transform scale-95"
             x-transition:enter-end="opacity-100 transform scale-100"
             x-transition:leave="transition ease-in duration-75"
             x-transition:leave-start="opacity-100 transform scale-100"
             x-transition:leave-end="opacity-0 transform scale-95"
             class="fixed z-[70] w-80 bg-white rounded-lg shadow-xl border border-gray-200 p-4"
             :style="tooltipStyle">

            <div class="space-y-3">
                <!-- 服务器名称 -->
                <div class="border-b border-gray-200 pb-2">
                    <h3 class="font-semibold text-gray-900 text-base">{{ $server->name }}</h3>
                </div>

                <!-- 基本信息 -->
                <div class="space-y-2 text-sm">
                    <!-- IP 地址 -->
                    <div class="flex items-start">
                        <span class="text-gray-500 w-20 flex-shrink-0">IP地址:&nbsp;&nbsp;</span>
                        <span class="text-gray-900 font-medium">{{ $server->ip_address }}</span>
                    </div>

                    <!-- 环境 -->
                    @if($server->environment)
                        <div class="flex items-start">
                            <span class="text-gray-500 w-20 flex-shrink-0">环境:&nbsp;&nbsp;</span>
                            <x-environment-badge :environment="$server->environment" />
                        </div>
                    @endif

                    <!-- SSH 信息 -->
                    <div class="flex items-start">
                        <span class="text-gray-500 w-20 flex-shrink-0">SSH:&nbsp;&nbsp;</span>
                        <span class="text-gray-900 font-mono text-xs">
                            {{ $server->ssh_username }}{{ '@' }}{{ $server->ip_address }}:{{ $server->ssh_port }}
                        </span>
                    </div>

                    <!-- 描述 -->
                    @if($server->description)
                        <div class="flex items-start">
                            <span class="text-gray-500 w-20 flex-shrink-0">描述:&nbsp;&nbsp;</span>
                            <span class="text-gray-900">{{ $server->description }}</span>
                        </div>
                    @endif

                    <!-- 宝塔面板链接 -->
                    @if($server->bt_panel_url)
                        <div class="flex items-start pt-2 border-t border-gray-100">
                            <span class="text-gray-500 w-20 flex-shrink-0">宝塔面板:&nbsp;&nbsp;</span>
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
    </template>
</div>
