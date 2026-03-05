<?php

namespace App\Livewire\Dicts;

use App\Models\DictCategory;
use App\Models\DictItem;
use Livewire\Component;
use Livewire\WithPagination;

class Show extends Component
{
    use WithPagination;

    public DictCategory $dictCategory;

    // 行内新增状态
    public bool $showCreateForm = false;
    public string $newLabel = '';
    public string $newValue = '';
    public string $newRemark = '';
    public int $newSortOrder = 0;

    // 行内编辑状态
    public ?int $editingId = null;
    public string $editingLabel = '';
    public string $editingValue = '';
    public string $editingRemark = '';
    public int $editingSortOrder = 0;

    public function mount(DictCategory $dictCategory): void
    {
        $this->dictCategory = $dictCategory;
    }

    public function showCreate(): void
    {
        $this->showCreateForm = true;
        $this->newLabel = '';
        $this->newValue = '';
        $this->newRemark = '';
        $this->newSortOrder = 0;
    }

    public function cancelCreate(): void
    {
        $this->showCreateForm = false;
        $this->resetValidation();
    }

    public function create(): void
    {
        $this->validate([
            'newLabel'     => 'required|string|max:100',
            'newValue'     => 'nullable|string|max:255',
            'newRemark'    => 'nullable|string|max:255',
            'newSortOrder' => 'integer|min:0',
        ], [
            'newLabel.required' => '字典项名称为必填项',
        ]);

        DictItem::create([
            'category_id' => $this->dictCategory->id,
            'label'       => $this->newLabel,
            'value'       => $this->newValue ?: null,
            'remark'      => $this->newRemark ?: null,
            'sort_order'  => $this->newSortOrder,
            'is_active'   => true,
        ]);

        session()->flash('message', "字典项「{$this->newLabel}」创建成功");
        $this->showCreateForm = false;
        $this->resetPage();
    }

    public function editItem(int $id): void
    {
        $item = DictItem::findOrFail($id);
        $this->editingId = $id;
        $this->editingLabel = $item->label;
        $this->editingValue = $item->value ?? '';
        $this->editingRemark = $item->remark ?? '';
        $this->editingSortOrder = $item->sort_order;
    }

    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->resetValidation();
    }

    public function saveEdit(): void
    {
        $this->validate([
            'editingLabel'     => 'required|string|max:100',
            'editingValue'     => 'nullable|string|max:255',
            'editingRemark'    => 'nullable|string|max:255',
            'editingSortOrder' => 'integer|min:0',
        ], [
            'editingLabel.required' => '字典项名称为必填项',
        ]);

        $item = DictItem::findOrFail($this->editingId);
        $item->update([
            'label'      => $this->editingLabel,
            'value'      => $this->editingValue ?: null,
            'remark'     => $this->editingRemark ?: null,
            'sort_order' => $this->editingSortOrder,
        ]);

        session()->flash('message', "字典项「{$item->label}」已更新");
        $this->editingId = null;
    }

    public function toggleActive(int $id): void
    {
        $item = DictItem::findOrFail($id);
        $item->update(['is_active' => !$item->is_active]);
    }

    public function deleteItem(int $id): void
    {
        $item = DictItem::findOrFail($id);

        // 检查是否被服务器或域名引用
        $serverCount = $item->servers()->count();
        $domainCount = $item->domains()->count();

        if ($serverCount > 0 || $domainCount > 0) {
            $parts = [];
            if ($serverCount > 0) $parts[] = "{$serverCount} 台服务器";
            if ($domainCount > 0) $parts[] = "{$domainCount} 个域名";
            session()->flash('error', "字典项「{$item->label}」已被 " . implode('、', $parts) . " 引用，无法删除");
            return;
        }

        $label = $item->label;
        $item->delete();
        session()->flash('message', "字典项「{$label}」已删除");
    }

    public function render()
    {
        $items = DictItem::query()
            ->where('category_id', $this->dictCategory->id)
            ->withCount(['servers', 'domains'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20);

        return view('livewire.dicts.show', [
            'items' => $items,
        ])->layout('layouts.app');
    }
}
