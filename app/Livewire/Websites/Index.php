<?php

namespace App\Livewire\Websites;

use App\Models\Website;
use App\Models\Server;
use App\Models\Project;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public $search = '';
    public $filterStatus = '';
    public $filterServer = '';

    public function deploy($websiteId, $action = 'update')
    {
        $website = Website::findOrFail($websiteId);

        // 创建部署记录
        $deployment = \App\Models\Deployment::create([
            'website_id' => $website->id,
            'user_id' => auth()->id(),
            'type' => $action,
            'status' => 'pending',
            'branch' => $website->branch,
        ]);

        // 在后台启动部署进程
        \Illuminate\Support\Facades\Process::start(sprintf(
            'php "%s" deploy:execute %d %s',
            base_path('artisan'),
            $deployment->id,
            $action
        ));

        // 跳转到部署详情页
        return redirect()->route('deployments.show', $deployment->id);
    }

    public function delete($websiteId)
    {
        $website = Website::findOrFail($websiteId);
        $website->delete();

        session()->flash('message', '网站删除成功');
    }

    public function render()
    {
        $websites = Website::query()
            ->with(['server', 'project'])
            ->when($this->search, function($query) {
                $query->where('domain', 'like', "%{$this->search}%");
            })
            ->when($this->filterStatus, function($query) {
                $query->where('status', $this->filterStatus);
            })
            ->when($this->filterServer, function($query) {
                $query->where('server_id', $this->filterServer);
            })
            ->latest()
            ->paginate(10);

        $servers = Server::where('status', 'active')->get();

        return view('livewire.websites.index', [
            'websites' => $websites,
            'servers' => $servers,
        ])->layout('layouts.app');
    }
}
