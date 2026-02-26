<?php

namespace App\Livewire\Servers;

use App\Models\Server;
use App\Services\SshService;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public $search = '';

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

    public function render()
    {
        $servers = Server::query()
            ->when($this->search, function($query) {
                $query->where('name', 'like', "%{$this->search}%")
                      ->orWhere('ip_address', 'like', "%{$this->search}%");
            })
            ->latest()
            ->paginate(10);

        return view('livewire.servers.index', [
            'servers' => $servers,
        ])->layout('layouts.app');
    }
}
