<?php

namespace App\Livewire\Websites;

use App\Models\Website;
use App\Models\Server;
use App\Models\Project;
use App\Models\Deployment;
use App\Jobs\DeployWebsiteJob;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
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
        $targetWebsites = Website::query()
            ->where('domain', $website->domain)
            ->where('status', '!=', 'deleted')
            ->get();

        if ($targetWebsites->isEmpty()) {
            session()->flash('error', "域名 {$website->domain} 没有可操作的网站记录");
            return;
        }

        $firstDeployment = null;

        foreach ($targetWebsites as $targetWebsite) {
            // 为域名下每个活跃网站创建部署记录
            $deployment = Deployment::create([
                'website_id' => $targetWebsite->id,
                'user_id'    => auth()->id(),
                'type'       => $action,
                'status'     => 'pending',
                'branch'     => $targetWebsite->branch,
            ]);

            // 分发部署任务到队列
            DeployWebsiteJob::dispatch($targetWebsite, $action);

            $firstDeployment ??= $deployment;
        }

        // 跳转到部署详情页
        return redirect()->route('deployments.show', $firstDeployment->id);
    }

    public function delete($websiteId)
    {
        return $this->deploy($websiteId, 'delete');
    }

    public function render()
    {
        $baseQuery = Website::query()->when($this->search, function ($query) {
            $query->where('domain', 'like', "%{$this->search}%");
        })->when($this->filterServer, function ($query) {
            $query->where('server_id', $this->filterServer);
        })->when($this->filterProject, function ($query) {
            $query->where('project_id', $this->filterProject);
        });

        // 按域名聚合状态,每个域名仅展示一条记录
        $domainSummary = (clone $baseQuery)
            ->selectRaw('domain, MAX(id) as id, SUM(status = "running") as running_count, SUM(status != "deleted") as active_count')
            ->groupBy('domain');

        $this->applyDomainStatusFilter($domainSummary);

        $domainIds = DB::query()
            ->fromSub($domainSummary->toBase(), 'domain_summary')
            ->select('id');

        $websites = Website::query()
            ->with(['server', 'project', 'latestDeployment'])
            ->whereIn('id', $domainIds)
            ->latest('id')
            ->paginate($this->perPage);

        $domains = $websites->getCollection()->pluck('domain')->filter()->values();

        $domainStats = Website::query()
            ->selectRaw("
                domain,
                COUNT(*) as total_records,
                COUNT(DISTINCT server_id) as server_count,
                COUNT(DISTINCT project_id) as project_count,
                SUM(status = 'running') as running_count,
                SUM(status = 'stopped') as stopped_count
            ")
            ->whereIn('domain', $domains)
            ->groupBy('domain')
            ->get()
            ->keyBy('domain');

        $filteredDomainStatusStats = (clone $baseQuery)
            ->whereIn('domain', $domains)
            ->selectRaw("
                domain,
                SUM(status = 'running') as running_count,
                SUM(status = 'stopped') as stopped_count
            ")
            ->groupBy('domain')
            ->get()
            ->keyBy('domain');

        $latestDeploymentIds = Deployment::query()
            ->join('websites', 'deployments.website_id', '=', 'websites.id')
            ->whereIn('websites.domain', $domains)
            ->selectRaw('MAX(deployments.id) as id')
            ->groupBy('websites.domain');

        $latestDeployments = Deployment::query()
            ->with('website')
            ->whereIn('id', $latestDeploymentIds)
            ->get()
            ->keyBy(function (Deployment $deployment) {
                return $deployment->website->domain;
            });

        $websites->getCollection()->transform(function (Website $website) use ($domainStats, $filteredDomainStatusStats, $latestDeployments) {
            $stats = $domainStats->get($website->domain);
            $statusStats = $filteredDomainStatusStats->get($website->domain);

            $displayStatus = 'deleted';
            if ((int)($statusStats?->running_count ?? 0) > 0) {
                $displayStatus = 'running';
            } elseif ((int)($statusStats?->stopped_count ?? 0) > 0) {
                $displayStatus = 'stopped';
            }

            $website->setAttribute('domain_total_records', (int)($stats?->total_records ?? 1));
            $website->setAttribute('domain_server_count', (int)($stats?->server_count ?? 1));
            $website->setAttribute('domain_project_count', (int)($stats?->project_count ?? 1));
            $website->setAttribute('domain_display_status', $displayStatus);
            $website->setAttribute('domain_latest_deployment', $latestDeployments->get($website->domain));

            return $website;
        });

        $servers  = Server::where('status', 'active')->get();
        $projects = Project::all();

        return view('livewire.websites.index', [
            'websites' => $websites,
            'servers'  => $servers,
            'projects' => $projects,
        ])->layout('layouts.app');
    }

    private function applyDomainStatusFilter(Builder $domainSummary): void
    {
        if (!$this->filterStatus) {
            return;
        }

        if ($this->filterStatus === 'running') {
            $domainSummary->havingRaw("SUM(status = 'running') > 0");
            return;
        }

        if ($this->filterStatus === 'stopped') {
            $domainSummary->havingRaw("SUM(status = 'running') = 0 AND SUM(status != 'deleted') > 0");
            return;
        }

        if ($this->filterStatus === 'deleted') {
            $domainSummary->havingRaw("SUM(status != 'deleted') = 0");
        }
    }
}
