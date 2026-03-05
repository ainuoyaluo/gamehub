@props([
    'domain',
    'url' => null,
    'remark' => null,
    'isApproved' => false,
    'domainExpiresAt' => null,
    'sslExpiresAt' => null,
    'recordCount' => 0,
    'serverCount' => 0,
    'projectCount' => 0,
    'showStats' => true,
    'showExpiry' => false,
    'triggerClass' => 'text-blue-600 hover:text-blue-900 hover:underline',
])

@php
    $domainUrl = $url ?: $domain;
    if (!str_starts_with($domainUrl, 'http://') && !str_starts_with($domainUrl, 'https://')) {
        $domainUrl = 'http://' . $domainUrl;
    }
    $adminUrl = rtrim($domainUrl, '/') . '/admin';
    $normalizedDomainExpiresAt = $domainExpiresAt instanceof \Illuminate\Support\Carbon
        ? $domainExpiresAt
        : ($domainExpiresAt ? \Illuminate\Support\Carbon::parse($domainExpiresAt) : null);
    $normalizedSslExpiresAt = $sslExpiresAt instanceof \Illuminate\Support\Carbon
        ? $sslExpiresAt
        : ($sslExpiresAt ? \Illuminate\Support\Carbon::parse($sslExpiresAt) : null);
@endphp

<div class="text-sm relative inline-block"
     x-data="{
        showTooltip: false,
        copied: false,
        copyTimer: null,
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
        copyDomain(domain) {
            const value = String(domain || '').trim();
            if (!value) return;

            const done = () => {
                this.copied = true;
                if (this.copyTimer) clearTimeout(this.copyTimer);
                this.copyTimer = setTimeout(() => this.copied = false, 1500);
            };

            const fallbackCopy = () => {
                const textarea = document.createElement('textarea');
                textarea.value = value;
                textarea.setAttribute('readonly', '');
                textarea.style.position = 'absolute';
                textarea.style.left = '-9999px';
                document.body.appendChild(textarea);
                textarea.select();
                try {
                    document.execCommand('copy');
                    done();
                } catch (e) {}
                document.body.removeChild(textarea);
            };

            if (navigator.clipboard && navigator.clipboard.writeText && window.isSecureContext) {
                navigator.clipboard.writeText(value).then(done).catch(() => fallbackCopy());
                return;
            }

            fallbackCopy();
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
    <div
        x-ref="trigger"
        class="inline-block"
        @mouseenter="openTooltip()"
        @mouseleave="closeTooltip()"
    >
        <a href="{{ $domainUrl }}"
           target="_blank"
           rel="noopener noreferrer"
           class="{{ $triggerClass }}">
            {{ $domain }}
        </a>
    </div>

    <template x-teleport="body">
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
             class="fixed z-[70] w-96 bg-white rounded-lg shadow-xl border border-gray-200 p-4"
            :style="tooltipStyle">
            <div class="space-y-3">
                <div class="border-b border-gray-200 pb-2">
                    <div class="flex items-start gap-1.5">
                        <h3 class="font-semibold text-gray-900 text-base break-all min-w-0">{{ $domain }}</h3>
                        <button
                            type="button"
                            @click.stop="copyDomain(@js($domain))"
                            class="mt-0.5 inline-flex shrink-0 items-center gap-1 rounded-md border border-gray-200 bg-gray-50 px-2 py-1 text-xs text-gray-700 transition hover:border-gray-300 hover:bg-white hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500"
                            title="复制域名"
                            aria-label="复制域名"
                        >
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <rect x="9" y="9" width="10" height="12" rx="2" stroke-width="1.8"></rect>
                                <path d="M15 9V7a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2" stroke-width="1.8" stroke-linecap="round"></path>
                            </svg>
                            <span x-text="copied ? '已复制' : '复制'"></span>
                        </button>
                    </div>
                </div>

                <div class="space-y-2 text-sm">
                    <div class="flex items-start">
                        <span class="text-gray-500 w-24 flex-shrink-0">过审状态:&nbsp;&nbsp;</span>
                        @if($isApproved)
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">已过审</span>
                        @else
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-700">未过审</span>
                        @endif
                    </div>

                    @if($showStats)
                        <div class="flex items-start">
                            <span class="text-gray-500 w-24 flex-shrink-0">部署记录:&nbsp;&nbsp;</span>
                            <span class="text-gray-900">{{ $recordCount }}&nbsp;条</span>
                        </div>

                        <div class="flex items-start">
                            <span class="text-gray-500 w-24 flex-shrink-0">服务器数:&nbsp;&nbsp;</span>
                            <span class="text-gray-900">{{ $serverCount }}&nbsp;台</span>
                        </div>

                        <div class="flex items-start">
                            <span class="text-gray-500 w-24 flex-shrink-0">项目数:&nbsp;&nbsp;</span>
                            <span class="text-gray-900">{{ $projectCount }}&nbsp;个</span>
                        </div>
                    @endif

                    @if($showExpiry)
                        <div class="flex items-start">
                            <span class="text-gray-500 w-24 flex-shrink-0">域名到期:&nbsp;&nbsp;</span>
                            <span class="{{ $normalizedDomainExpiresAt && (!$normalizedDomainExpiresAt->isFuture() || $normalizedDomainExpiresAt->lte(now()->addDays(3))) ? 'text-red-600' : 'text-blue-600' }}">
                                {{ $normalizedDomainExpiresAt ? ($normalizedDomainExpiresAt->isFuture() ? $normalizedDomainExpiresAt->diffForHumans() : '已过期') : '-' }}
                            </span>
                        </div>
                        <div class="flex items-start -mt-1">
                            <span class="text-gray-500 w-24 flex-shrink-0"></span>
                            <span class="text-xs text-gray-400">{{ $normalizedDomainExpiresAt?->format('Y-m-d') ?? '-' }}</span>
                        </div>

                        <div class="flex items-start">
                            <span class="text-gray-500 w-24 flex-shrink-0">证书到期:&nbsp;&nbsp;</span>
                            <span class="{{ $normalizedSslExpiresAt && (!$normalizedSslExpiresAt->isFuture() || $normalizedSslExpiresAt->lte(now()->addDays(3))) ? 'text-red-600' : 'text-blue-600' }}">
                                {{ $normalizedSslExpiresAt ? ($normalizedSslExpiresAt->isFuture() ? $normalizedSslExpiresAt->diffForHumans() : '已过期') : '-' }}
                            </span>
                        </div>
                        <div class="flex items-start -mt-1">
                            <span class="text-gray-500 w-24 flex-shrink-0"></span>
                            <span class="text-xs text-gray-400">{{ $normalizedSslExpiresAt?->format('Y-m-d H:i') ?? '-' }}</span>
                        </div>
                    @endif

                    <div class="flex items-start pt-2 border-t border-gray-100">
                        <a href="{{ $adminUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="text-blue-600 hover:text-blue-800 hover:underline flex items-center gap-1">
                            打开后台
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
