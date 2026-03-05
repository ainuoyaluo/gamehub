<?php

namespace App\Livewire\Dicts;

use App\Models\DictCategory;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    // 行内新增状态
    public bool $showCreateForm = false;
    public string $newCode = '';
    public string $newName = '';
    public string $newRemark = '';
    public int $newSortOrder = 0;

    // 行内编辑状态
    public ?int $editingId = null;
    public string $editingName = '';
    public string $editingRemark = '';
    public int $editingSortOrder = 0;

    public function showCreate(): void
    {
        $this->showCreateForm = true;
        $this->newCode = '';
        $this->newName = '';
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
            'newCode'      => 'required|string|max:64|alpha_dash|unique:dict_categories,code',
            'newName'      => 'required|string|max:100',
            'newRemark'    => 'nullable|string|max:255',
            'newSortOrder' => 'integer|min:0',
        ], [
            'newCode.required'   => '分类标识为必填项',
            'newCode.alpha_dash' => '分类标识只能包含字母、数字、连字符和下划线',
            'newCode.unique'     => '分类标识已存在',
            'newName.required'   => '分类名称为必填项',
        ]);

        DictCategory::create([
            'code'       => $this->newCode,
            'name'       => $this->newName,
            'remark'     => $this->newRemark ?: null,
            'sort_order' => $this->newSortOrder,
        ]);

        session()->flash('message', "字典分类「{$this->newName}」创建成功");
        $this->showCreateForm = false;
        $this->resetPage();
    }

    public function editCategory(int $id): void
    {
        $category = DictCategory::findOrFail($id);
        $this->editingId = $id;
        $this->editingName = $category->name;
        $this->editingRemark = $category->remark ?? '';
        $this->editingSortOrder = $category->sort_order;
    }

    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->resetValidation();
    }

    public function saveEdit(): void
    {
        $this->validate([
            'editingName'      => 'required|string|max:100',
            'editingRemark'    => 'nullable|string|max:255',
            'editingSortOrder' => 'integer|min:0',
        ], [
            'editingName.required' => '分类名称为必填项',
        ]);

        $category = DictCategory::findOrFail($this->editingId);
        $category->update([
            'name'       => $this->editingName,
            'remark'     => $this->editingRemark ?: null,
            'sort_order' => $this->editingSortOrder,
        ]);

        session()->flash('message', "字典分类「{$category->name}」已更新");
        $this->editingId = null;
    }

    public function deleteCategory(int $id): void
    {
        $category = DictCategory::withCount('items')->findOrFail($id);

        if ($category->items_count > 0) {
            session()->flash('error', "分类「{$category->name}」下还有 {$category->items_count} 个字典项，无法删除");
            return;
        }

        $category->delete();
        session()->flash('message', "字典分类「{$category->name}」已删除");
    }

    public function render()
    {
        $categories = DictCategory::query()
            ->withCount('items')
            ->when($this->search, fn($q) => $q->where('name', 'like', "%{$this->search}%")
                ->orWhere('code', 'like', "%{$this->search}%"))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(15);

        return view('livewire.dicts.index', [
            'categories' => $categories,
        ])->layout('layouts.app');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }
}
