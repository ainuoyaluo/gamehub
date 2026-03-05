<div class="py-12">
    <div class="max-w-[1400px] mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-visible shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-2xl font-semibold">网站管理</h2>
                    <a href="{{ route('websites.create') }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                        部署网站
                    </a>
                </div>

                @if (session()->has('message'))
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4">
                        {{ session('message') }}
                    </div>
                @endif

                @if (session()->has('error'))
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                        <span class="block sm:inline">{{ session('error') }}</span>
                    </div>
                @endif

                <div class="flex items-center gap-3 mb-6">
                    <input wire:model.live="search" type="text" placeholder="搜索域名..." class="rounded-md border-gray-300 shadow-sm text-sm w-48">
                    <select wire:model.live="filterStatus" class="rounded-md border-gray-300 shadow-sm text-sm w-28">
                        <option value="">所有状态</option>
                        <option value="running">运行中</option>
                        <option value="stopped">已暂停</option>
                        <option value="deleted">已删除</option>
                    </select>
                    <select wire:model.live="filterApproval" class="rounded-md border-gray-300 shadow-sm text-sm w-28">
                        <option value="">是否过审</option>
                        <option value="1">已过审</option>
                        <option value="0">未过审</option>
                    </select>
                    {{-- 可搜索的服务器下拉选择器 --}}
                    <div class="relative" x-data="{
                        open: false,
                        search: '',
                        servers: @js($servers->map(fn($s) => ['id' => $s->id, 'label' => $s->ip_address . '(' . $s->name . ')'])),
                        get filtered() {
                            if (!this.search) return this.servers;
                            const q = this.search.toLowerCase();
                            return this.servers.filter(s => s.label.toLowerCase().includes(q));
                        },
                        get selectedLabel() {
                            const id = $wire.filterServer;
                            if (!id) return '所有服务器';
                            const s = this.servers.find(s => s.id == id);
                            return s ? s.label : '所有服务器';
                        },
                        select(id) {
                            $wire.set('filterServer', id);
                            this.open = false;
                            this.search = '';
                        },
                        toggle() {
                            this.open = !this.open;
                            if (this.open) {
                                this.$nextTick(() => this.$refs.searchInput?.focus());
                            }
                        }
                    }" @click.outside="open = false; search = ''">
                        <button type="button"
                                @click="toggle()"
                                class="inline-flex items-center justify-between gap-1 rounded-md border border-gray-300 bg-white shadow-sm px-3 py-[7px] text-sm text-gray-700 w-44 hover:border-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <span class="truncate" x-text="selectedLabel"></span>
                            <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="open"
                             x-cloak
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             class="absolute left-0 z-50 mt-1 w-56 rounded-lg border border-gray-200 bg-white shadow-lg">
                            {{-- 搜索输入框 --}}
                            <div class="p-2 border-b border-gray-100">
                                <input x-ref="searchInput"
                                       x-model="search"
                                       @keydown.escape="open = false; search = ''"
                                       type="text"
                                       placeholder="搜索服务器..."
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm py-1.5 px-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            {{-- 选项列表 --}}
                            <div class="max-h-48 overflow-y-auto py-1">
                                <div @click="select('')"
                                     class="px-3 py-2 text-sm cursor-pointer hover:bg-blue-50 hover:text-blue-700"
                                     :class="{ 'bg-blue-50 text-blue-700 font-medium': !$wire.filterServer }">
                                    全部
                                </div>
                                <template x-for="server in filtered" :key="server.id">
                                    <div @click="select(server.id)"
                                         class="px-3 py-2 text-sm cursor-pointer hover:bg-blue-50 hover:text-blue-700"
                                         :class="{ 'bg-blue-50 text-blue-700 font-medium': $wire.filterServer == server.id }"
                                         x-text="server.label">
                                    </div>
                                </template>
                                <div x-show="filtered.length === 0" class="px-3 py-2 text-sm text-gray-400">
                                    无匹配结果
                                </div>
                            </div>
                        </div>
                    </div>
                    <select wire:model.live="filterProject" class="rounded-md border-gray-300 shadow-sm text-sm w-36">
                        <option value="">所有项目</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}">{{ $project->name }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="filterMember" class="rounded-md border-gray-300 shadow-sm text-sm w-28">
                        <option value="">所属人员</option>
                        @foreach($personnelItems as $item)
                            <option value="{{ $item->id }}">{{ $item->label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="overflow-x-auto">
                <table class="min-w-[1480px] w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">域名</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">项目类型</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">服务器</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">状态</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">是否过审</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">备注</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">域名到期</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">最新部署</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">所属人员</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">操作</th>
                    </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                    @forelse ($websites as $website)
                        <tr class="hover:bg-gray-50 transition-colors duration-150">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <x-domain-tooltip
                                    :domain="$website->domain_name"
                                    :remark="$website->domain_remark"
                                    :is-approved="$website->domain_is_approved"
                                    :domain-expires-at="$website->domain_expires_at"
                                    :record-count="$website->domain_total_records"
                                    :server-count="$website->domain_server_count"
                                    :project-count="$website->domain_project_count"
                                    triggerClass="font-medium text-blue-600 cursor-pointer hover:text-blue-900 transition-colors"
                                />
                                <div class="text-xs text-gray-400 mt-1">
                                    {{ $website->domain_total_records }} 条记录
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($website->domain_project_count > 1)
                                    <div class="text-sm text-gray-900">{{ $website->domain_project_count }} 个项目</div>
                                    <div class="text-xs text-gray-400 mt-1">含 {{ $website->project?->name ?? '-' }} 等</div>
                                @else
                                    {{ $website->project?->name ?? '-' }}
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($website->domain_server_count > 1)
                                    <div class="text-sm text-gray-900">{{ $website->domain_server_count }} 台服务器</div>
                                    <div class="text-xs text-gray-400 mt-1">含 {{ $website->server?->ip_address ?? '-' }} 等</div>
                                @else
                                    @if($website->server)
                                        <x-server-tooltip
                                            :server="$website->server"
                                            triggerClass="font-medium text-blue-600 cursor-pointer hover:text-blue-900 transition-colors"
                                        />
                                    @else
                                        <span class="text-sm text-gray-500">-</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                        @if($website->domain_display_status === 'running') bg-green-100 text-green-800
                                        @elseif($website->domain_display_status === 'stopped') bg-yellow-100 text-yellow-800
                                        @elseif($website->domain_display_status === 'deleted') bg-rose-100 text-rose-800
                                        @else bg-gray-100 text-gray-800
                                        @endif">
                                        @if($website->domain_display_status === 'running')
                                            运行中
                                        @elseif($website->domain_display_status === 'stopped')
                                            已停止
                                        @elseif($website->domain_display_status === 'deleted')
                                            已删除
                                        @else
                                            {{ $website->domain_display_status }}
                                        @endif
                                    </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($website->domain_is_approved)
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">已过审</span>
                                @else
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-700">未过审</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700 max-w-xs">
                                <div class="truncate" title="{{ $website->domain_remark }}">
                                    {{ $website->domain_remark ?: '-' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($website->domain_expires_at)
                                    @php
                                        $expiresAt = $website->domain_expires_at;
                                        $isUrgent = $expiresAt->isFuture() && $expiresAt->lte(now()->addDays(3));
                                        $expiresColor = (!$expiresAt->isFuture() || $isUrgent) ? 'text-red-600' : 'text-blue-600';
                                    @endphp
                                    <div class="text-xs {{ $expiresColor }}">
                                        {{ $website->domain_expires_at->isFuture() ? $website->domain_expires_at->diffForHumans() : '已过期' }}
                                    </div>
                                    <div class="text-xs text-gray-400">{{ $website->domain_expires_at->format('Y-m-d') }}</div>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($website->domain_latest_deployment)
                                    <a href="{{ route('deployments.show', $website->domain_latest_deployment->id) }}"
                                       class="flex flex-col text-blue-600 hover:text-blue-900 hover:underline">
                                        <span class="text-sm font-medium">{{ $website->domain_latest_deployment->created_at->diffForHumans() }}</span>
                                        <span class="text-xs text-gray-400">{{ $website->domain_latest_deployment->created_at->format('Y-m-d H:i') }}</span>
                                    </a>
                                @else
                                    <span class="text-xs text-gray-400">暂无部署</span>
                                @endif
                            </td>
                            {{-- 所属人员列 --}}
                            <td class="px-6 py-4">
                                @if($website->domain_members->isNotEmpty())
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($website->domain_members->take(3) as $member)
                                            <span class="px-1.5 py-0.5 text-xs rounded-full bg-indigo-100 text-indigo-700 whitespace-nowrap">
                                                {{ $member->label }}
                                            </span>
                                        @endforeach
                                        @if($website->domain_members->count() > 3)
                                            <span class="text-xs text-gray-400 self-center">+{{ $website->domain_members->count() - 3 }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center gap-3">
                                    <a href="{{ route('websites.deployments', $website->id) }}"
                                       class="text-sm font-medium text-indigo-600 hover:text-indigo-900">
                                        {{ $website->domain_display_status !== 'deleted' ? '日志' : '查看历史' }}
                                    </a>
                                    @if($website->domain_display_status !== 'deleted')
                                        <button wire:click="editDomainMeta({{ $website->id }})"
                                                class="text-sm font-medium text-amber-700 hover:text-amber-900">
                                            编辑
                                        </button>
                                        <div class="relative" x-data="{ open: false }">
                                            <button type="button"
                                                    @click="open = !open"
                                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 shadow-sm transition hover:bg-gray-50 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M10 3a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm0 5.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM8.5 15a1.5 1.5 0 103 0 1.5 1.5 0 00-3 0z"></path>
                                                </svg>
                                            </button>

                                            <div x-show="open"
                                                 x-cloak
                                                 @click.outside="open = false"
                                                 x-transition:enter="transition ease-out duration-120"
                                                 x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                                 x-transition:leave="transition ease-in duration-90"
                                                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                                 x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                                                 class="absolute right-0 z-50 mt-2 w-40 origin-top-right rounded-xl border border-gray-200 bg-white p-1 shadow-xl ring-1 ring-black/5">
                                                <button wire:click="deploy({{ $website->id }})"
                                                        @click="open = false"
                                                        class="flex w-full items-center rounded-lg px-3 py-2 text-left text-sm font-medium text-blue-700 hover:bg-blue-50">
                                                    更新
                                                </button>
                                                <button wire:click="delete({{ $website->id }})"
                                                        wire:confirm="确定要删除吗?"
                                                        @click="open = false"
                                                        class="flex w-full items-center rounded-lg px-3 py-2 text-left text-sm font-medium text-red-700 hover:bg-red-50">
                                                    删除
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-6 py-8 text-center text-gray-500">
                                <div class="flex flex-col items-center">
                                    <svg class="w-12 h-12 text-gray-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                    </svg>
                                    <p class="text-sm font-medium">暂无网站</p>
                                    <p class="text-xs text-gray-400 mt-1">点击"部署网站"开始添加</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <div class="min-w-max flex items-center justify-between gap-6">
                    <div class="flex items-center space-x-2 whitespace-nowrap">
                        <label for="perPage" class="text-sm text-gray-700">每页显示:</label>
                        <select wire:model.live="perPage" id="perPage" class="rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span class="text-sm text-gray-700">共 {{ $websites->total() }} 个</span>
                    </div>

                    <div class="flex items-center gap-4 whitespace-nowrap">
                        <span class="text-sm text-gray-700">
                            @if($websites->count() > 0)
                                显示 {{ $websites->firstItem() }} 到 {{ $websites->lastItem() }} / 共 {{ $websites->total() }} 个
                            @else
                                显示 0 条结果
                            @endif
                        </span>
                        <div>
                            {{ $websites->links('vendor.livewire.tailwind-cn') }}
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($editingDomainId)
        <div class="fixed inset-0 z-[80] overflow-y-auto" wire:keydown.escape.window="cancelDomainMetaEdit">
            <div class="fixed inset-0 bg-gray-900/45" wire:click="cancelDomainMetaEdit"></div>

            <div class="relative flex min-h-full items-center justify-center p-4 sm:p-6">
                <div class="w-full max-w-3xl rounded-2xl bg-white shadow-2xl ring-1 ring-black/5" wire:click.stop>
                    <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">编辑域名设置：{{ $editingDomainName }}</h3>
                        <button wire:click="cancelDomainMetaEdit" class="text-sm text-gray-500 hover:text-gray-800">取消编辑</button>
                    </div>

                    <div class="space-y-5 px-6 py-5">
                        <div>
                            <label for="domainRemark" class="mb-1.5 block text-xs font-medium text-gray-600">备注</label>
                            <input id="domainRemark" wire:model.defer="domainRemark" type="text" class="w-full rounded-md border-gray-300 shadow-sm text-sm" placeholder="填写域名备注">
                            @error('domainRemark') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label for="domainIsApproved" class="mb-1.5 block text-xs font-medium text-gray-600">是否过审</label>
                                <select id="domainIsApproved" wire:model.defer="domainIsApproved" class="w-full rounded-md border-gray-300 shadow-sm text-sm">
                                    <option value="0">未过审</option>
                                    <option value="1">已过审</option>
                                </select>
                                @error('domainIsApproved') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="domainExpiresAt" class="mb-1.5 block text-xs font-medium text-gray-600">域名到期</label>
                                <input id="domainExpiresAt" wire:model.defer="domainExpiresAt" type="date" class="w-full rounded-md border-gray-300 shadow-sm text-sm">
                                @error('domainExpiresAt') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label for="domainSslExpiresAt" class="mb-1.5 block text-xs font-medium text-gray-600">证书到期</label>
                                <input id="domainSslExpiresAt" wire:model.defer="domainSslExpiresAt" type="date" class="w-full rounded-md border-gray-300 shadow-sm text-sm">
                                @error('domainSslExpiresAt') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        {{-- 所属人员选择区块 --}}
                        <div>
                            <label class="mb-1.5 block text-xs font-medium text-gray-600">所属人员</label>
                            @if($domainMembersInherited)
                                <div class="mb-2 text-xs text-amber-600 bg-amber-50 border border-amber-200 rounded px-3 py-1.5">
                                    以下人员从最新部署服务器自动继承，可按需修改后保存。
                                </div>
                            @endif
                            @if($personnelItems->isEmpty())
                                <p class="text-xs text-gray-400">
                                    暂无人员字典项，请先前往
                                    <a href="{{ route('dicts.index') }}" class="text-blue-600 hover:underline">字典管理</a>
                                    添加人员。
                                </p>
                            @else
                                @if(count($domainMemberIds) > 0)
                                    <div class="flex flex-wrap gap-1 mb-2">
                                        @foreach($personnelItems->whereIn('id', $domainMemberIds) as $selected)
                                            <span class="px-2 py-0.5 text-xs rounded-full bg-indigo-100 text-indigo-700">
                                                {{ $selected->label }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                                <div class="max-h-40 overflow-y-auto border border-gray-200 rounded-md divide-y divide-gray-100">
                                    @foreach($personnelItems as $item)
                                        <label class="flex items-center px-4 py-2 hover:bg-gray-50 cursor-pointer">
                                            <input type="checkbox"
                                                   wire:model="domainMemberIds"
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

                    <div class="flex items-center justify-end gap-3 border-t border-gray-100 px-6 py-4">
                        <button wire:click="cancelDomainMetaEdit" class="rounded-md px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-900">
                            取消
                        </button>
                        <button
                            wire:click="saveDomainMeta"
                            wire:loading.attr="disabled"
                            wire:target="saveDomainMeta"
                            class="inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="saveDomainMeta">保存设置</span>
                            <span wire:loading wire:target="saveDomainMeta">保存中...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
