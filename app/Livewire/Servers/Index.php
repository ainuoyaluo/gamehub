<?php

namespace App\Livewire\Servers;

use App\Models\DictCategory;
use App\Models\DictItem;
use App\Models\Server;
use App\Services\SshService;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public $search = '';

    // 人员管理 Modal 状态
    public ?int $editingServerMembersId = null;
    public array $selectedMemberIds = [];

    public function testConnection($serverId)
    {
        $server = Server::findOrFail($serverId);
        $sshService = new SshService($server);

        if ($sshService->testConnection()) {
            session()->flash('message', "服务器 {$server->name} 连接测试成功");
        } else {
            session()->flash('error', "服务器 {$server->name} 连接测试失败");
        }
    }

    public function delete($serverId)
    {
        $server = Server::findOrFail($serverId);
        $server->delete();

        session()->flash('message', '服务器删除成功');
    }

    /**
     * 打开人员管理 Modal
     */
    public function editServerMembers(int $serverId): void
    {
        $server = Server::with('members')->findOrFail($serverId);
        $this->editingServerMembersId = $serverId;
        $this->selectedMemberIds = $server->members->pluck('id')->map(fn($id) => (string) $id)->toArray();
    }

    /**
     * 保存人员绑定
     */
    public function saveServerMembers(): void
    {
        $server = Server::findOrFail($this->editingServerMembersId);
        $server->members()->sync($this->selectedMemberIds);

        session()->flash('message', "服务器「{$server->name}」的人员配置已更新");
        $this->cancelServerMembersEdit();
    }

    /**
     * 关闭人员管理 Modal
     */
    public function cancelServerMembersEdit(): void
    {
        $this->editingServerMembersId = null;
        $this->selectedMemberIds = [];
    }

    public function render()
    {
        $servers = Server::query()
            ->with('members')
            ->when($this->search, function ($query) {
                $query->where('name', 'like', "%{$this->search}%")
                      ->orWhere('ip_address', 'like', "%{$this->search}%");
            })
            ->latest()
            ->paginate(10);

        // 获取所有启用的人员字典项（用于 Modal 中的选择列表）
        $personnelItems = DictItem::query()
            ->whereHas('category', fn($q) => $q->where('code', 'personnel'))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('livewire.servers.index', [
            'servers'        => $servers,
            'personnelItems' => $personnelItems,
        ])->layout('layouts.app');
    }
}
