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

        \App\Jobs\DeployWebsiteJob::dispatch($website, $action);

        session()->flash('message', '部署任务已加入队列，请稍后查看部署日志');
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
