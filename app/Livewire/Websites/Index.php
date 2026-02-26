<?php

namespace App\Livewire\Websites;

use App\Models\Website;
use App\Models\Server;
use App\Models\Project;
use App\Jobs\DeployWebsiteJob;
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

        // 分发部署任务到队列
        DeployWebsiteJob::dispatch($website, $action);

        // 跳转到部署详情页
        return redirect()->route('deployments.show', $deployment->id);
    }

    public function delete($websiteId)
    {
        $website = Website::findOrFail($websiteId);

        // 创建删除类型的部署记录
        $deployment = \App\Models\Deployment::create([
            'website_id' => $website->id,
            'user_id' => auth()->id(),
            'type' => 'delete',
            'status' => 'pending',
            'branch' => $website->branch,
        ]);

        // 分发删除任务到队列（执行服务器端删除脚本）
        DeployWebsiteJob::dispatch($website, 'delete');

        // 立即更新状态为 deleted（服务器端异步清理）
        $website->update(['status' => 'deleted']);

        // 跳转到部署详情页查看删除进度
        return redirect()->route('deployments.show', $deployment->id);
    }

    public function render()
    {
        $websites = Website::query()
            ->with(['server', 'project'])
            // 默认不显示已删除的网站，除非用户筛选
            ->when($this->filterStatus !== 'deleted', function($query) {
                $query->where('status', '!=', 'deleted');
            })
            ->when($this->search, function($query) {
                $query->where('domain', 'like', "%{$this->search}%");
            })
            ->when($this->filterStatus && $this->filterStatus !== '', function($query) {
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
