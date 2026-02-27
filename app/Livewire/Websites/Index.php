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
    public $filterProject = '';
    public $perPage = 10;

    public function deploy($websiteId, $action = 'update')
    {
        $website = Website::findOrFail($websiteId);

        // 创建部署记录
        $deployment = \App\Models\Deployment::create([
            'website_id' => $website->id,
            'user_id'    => auth()->id(),
            'type'       => $action,
            'status'     => 'pending',
            'branch'     => $website->branch,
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
            'user_id'    => auth()->id(),
            'type'       => 'delete',
            'status'     => 'pending',
            'branch'     => $website->branch,
        ]);

        // 分发删除任务到队列（执行项目配置的删除脚本）
        DeployWebsiteJob::dispatch($website, 'delete');

        // 跳转到部署详情页查看删除进度
        return redirect()->route('deployments.show', $deployment->id);
    }

    public function render()
    {
        $websites = Website::query()->with(['server', 'project', 'latestDeployment'])->when($this->search, function ($query) {
            $query->where('domain', 'like', "%{$this->search}%");
        })->when($this->filterStatus && $this->filterStatus !== '', function ($query) {
            $query->where('status', $this->filterStatus);
        })->when($this->filterServer, function ($query) {
            $query->where('server_id', $this->filterServer);
        })->when($this->filterProject, function ($query) {
            $query->where('project_id', $this->filterProject);
        })->latest()->paginate($this->perPage);

        $servers  = Server::where('status', 'active')->get();
        $projects = Project::all();

        return view('livewire.websites.index', [
            'websites' => $websites,
            'servers'  => $servers,
            'projects' => $projects,
        ])->layout('layouts.app');
    }
}
