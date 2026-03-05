@props([
    'servers',           // Server 集合
    'wireModel',         // Livewire 属性名，如 'server_id' 或 'filterServer'
    'placeholder' => '请选择服务器',  // 未选中时的占位文字
    'showAllOption' => false,        // 是否显示"全部"选项（用于筛选场景）
    'allLabel' => '全部',            // "全部"选项的文字
    'width' => 'w-full',            // 触发按钮宽度，如 'w-full'、'w-44'
    'showMembers' => false,         // 是否展示服务器所属人员
])

<div class="relative {{ $width }}"
     x-data="{
         open: false,
         search: '',
         showMembers: @js($showMembers),
         servers: @js($servers->map(function ($s) {
             $memberNames = $s->relationLoaded('members')
                 ? $s->members->pluck('label')->filter()->values()->all()
                 : [];

             return [
                 'id' => $s->id,
                 'label' => $s->name . ' (' . $s->ip_address . ')',
                 'memberText' => implode('、', $memberNames),
             ];
         })),
         get filtered() {
             if (!this.search) return this.servers;
             const q = this.search.toLowerCase();
             return this.servers.filter(s => {
                 const haystack = `${s.label} ${s.memberText || ''}`.toLowerCase();
                 return haystack.includes(q);
             });
         },
         get selectedLabel() {
             const id = $wire.{{ $wireModel }};
             if (!id) return '{{ $placeholder }}';
             const s = this.servers.find(s => s.id == id);
             return s ? s.label : '{{ $placeholder }}';
         },
         select(id) {
             $wire.set('{{ $wireModel }}', id);
             this.open = false;
             this.search = '';
         },
         toggle() {
             this.open = !this.open;
             if (this.open) {
                 this.$nextTick(() => this.$refs.searchInput?.focus());
             }
         }
     }"
     @click.outside="open = false; search = ''">

    {{-- 触发按钮 --}}
    <button type="button"
            @click="toggle()"
            class="inline-flex items-center justify-between gap-1 {{ $width }} rounded-md border border-gray-300 bg-white shadow-sm px-3 py-[7px] text-sm text-gray-700 hover:border-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500"
            :class="{ 'border-blue-500 ring-2 ring-blue-500': open }">
        <span class="truncate" x-text="selectedLabel"></span>
        <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    {{-- 下拉面板 --}}
    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="absolute left-0 z-50 mt-1 min-w-full w-56 rounded-lg border border-gray-200 bg-white shadow-lg">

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
            @if($showAllOption)
                <div @click="select('')"
                     class="px-3 py-2 text-sm cursor-pointer hover:bg-blue-50 hover:text-blue-700"
                     :class="{ 'bg-blue-50 text-blue-700 font-medium': !$wire.{{ $wireModel }} }">
                    {{ $allLabel }}
                </div>
            @endif

            <template x-for="server in filtered" :key="server.id">
                <div @click="select(server.id)"
                     class="px-3 py-2 text-sm cursor-pointer hover:bg-blue-50 hover:text-blue-700"
                     :class="{ 'bg-blue-50 text-blue-700 font-medium': $wire.{{ $wireModel }} == server.id }">
                    <div class="truncate" x-text="server.label"></div>
                    <template x-if="showMembers">
                        <div class="mt-0.5 text-xs text-gray-500 truncate"
                             x-text="server.memberText ? `所属人：${server.memberText}` : '所属人：未配置'">
                        </div>
                    </template>
                </div>
            </template>

            <div x-show="filtered.length === 0" class="px-3 py-2 text-sm text-gray-400">
                无匹配结果
            </div>
        </div>
    </div>
</div>
