<?php

namespace App\Livewire\Websites;

use App\Models\Website;
use App\Models\Server;
use App\Models\Project;
use App\Models\Deployment;
use App\Models\Domain;
use App\Models\DictItem;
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
    public $filterApproval = '';
    public $filterMember = '';
    public $perPage = 10;
    public ?int $editingDomainId = null;
    public string $editingDomainName = '';
    public string $domainRemark = '';
    public string $domainIsApproved = '0';
    public ?string $domainSslExpiresAt = null;
    public ?string $domainExpiresAt = null;

    // 域名所属人员
    public array $domainMemberIds = [];
    // 是否为继承自服务器的人员（用于提示）
    public bool $domainMembersInherited = false;

    public function deploy($websiteId, $action = 'update')
    {
        $website = Website::query()
            ->with('domainEntity')
            ->findOrFail($websiteId);

        $targetWebsites = Website::query()
            ->when($website->domain_id, function ($query) use ($website) {
                $query->where('domain_id', $website->domain_id);
            }, function ($query) use ($website) {
                $query->where('domain', $website->domain);
            })
            ->where('status', '!=', 'deleted')
            ->get();

        $domainName = $website->domain_name;

        if ($targetWebsites->isEmpty()) {
            session()->flash('error', "域名 {$domainName} 没有可操作的网站记录");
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

    public function editDomainMeta($websiteId): void
    {
        $website = Website::query()
            ->with('domainEntity')
            ->findOrFail($websiteId);

        $domain = $website->domainEntity;
        if (!$domain) {
            session()->flash('error', '当前域名主记录不存在，请先执行迁移并同步数据');
            return;
        }

        $this->editingDomainId = $domain->id;
        $this->editingDomainName = $domain->name;
        $this->domainRemark = $domain->remark ?? '';
        $this->domainIsApproved = $domain->is_approved ? '1' : '0';
        $this->domainSslExpiresAt = $domain->ssl_expires_at?->format('Y-m-d');
        $this->domainExpiresAt = $domain->domain_expires_at?->format('Y-m-d');

        // 加载域名人员，如果没有则尝试从最新部署服务器继承
        $existingMemberCount = $domain->members()->count();
        if ($existingMemberCount === 0) {
            // 获取该域名最新部署的服务器
            $latestServer = Website::query()
                ->where('domain_id', $domain->id)
                ->whereNotNull('server_id')
                ->latest('id')
                ->first()?->server;

            if ($latestServer && $latestServer->members()->count() > 0) {
                $this->domainMemberIds = $latestServer->members->pluck('id')->map(fn($id) => (string) $id)->toArray();
                $this->domainMembersInherited = true;
            } else {
                $this->domainMemberIds = [];
                $this->domainMembersInherited = false;
            }
        } else {
            $this->domainMemberIds = $domain->members->pluck('id')->map(fn($id) => (string) $id)->toArray();
            $this->domainMembersInherited = false;
        }
    }

    public function cancelDomainMetaEdit(): void
    {
        $this->resetDomainMetaEditor();
    }

    public function saveDomainMeta(): void
    {
        if (!$this->editingDomainId) {
            session()->flash('error', '请先选择需要编辑的域名');
            return;
        }

        $this->validate([
            'domainRemark'     => 'nullable|string|max:2000',
            'domainIsApproved' => 'required|in:0,1',
            'domainSslExpiresAt' => 'nullable|date',
            'domainExpiresAt'  => 'nullable|date',
        ], [
            'domainRemark.max'        => '备注长度不能超过 2000 字符',
            'domainIsApproved.in'     => '过审状态无效',
            'domainSslExpiresAt.date' => '证书到期时间格式无效',
            'domainExpiresAt.date'    => '域名到期时间格式无效',
        ]);

        $domain = Domain::findOrFail($this->editingDomainId);
        $domain->update([
            'remark'            => $this->domainRemark ?: null,
            'is_approved'       => $this->domainIsApproved === '1',
            'ssl_expires_at'    => $this->domainSslExpiresAt ?: null,
            'domain_expires_at' => $this->domainExpiresAt ?: null,
        ]);

        // 同步域名人员
        $domain->members()->sync($this->domainMemberIds);

        session()->flash('message', "域名 {$domain->name} 的元数据已更新");
        $this->resetDomainMetaEditor();
    }

    public function render()
    {
        $baseQuery = Website::query()
            ->whereNotNull('domain_id')
            ->when($this->search, function ($query) {
                $query->whereHas('domainEntity', function ($domainQuery) {
                    $domainQuery->where('name', 'like', "%{$this->search}%");
                });
        })->when($this->filterApproval !== '', function ($query) {
            $query->whereHas('domainEntity', function ($domainQuery) {
                $domainQuery->where('is_approved', $this->filterApproval === '1');
            });
        })->when($this->filterServer, function ($query) {
            $query->where('server_id', $this->filterServer);
        })->when($this->filterProject, function ($query) {
            $query->where('project_id', $this->filterProject);
        })->when($this->filterMember, function ($query) {
            // 筛选域名绑定了指定人员的记录
            $query->whereHas('domainEntity.members', function ($memberQuery) {
                $memberQuery->where('dict_items.id', $this->filterMember);
            });
        });

        // 按域名聚合状态,每个域名仅展示一条记录
        $domainSummary = (clone $baseQuery)
            ->selectRaw('domain_id, MAX(id) as id, SUM(status = "running") as running_count, SUM(status != "deleted") as active_count')
            ->groupBy('domain_id');

        $this->applyDomainStatusFilter($domainSummary);

        $domainIds = DB::query()
            ->fromSub($domainSummary->toBase(), 'domain_summary')
            ->select('id');

        $websites = Website::query()
            ->with(['server', 'project', 'latestDeployment', 'domainEntity', 'domainEntity.members'])
            ->whereIn('id', $domainIds)
            ->latest('id')
            ->paginate($this->perPage);

        $domainIds = $websites->getCollection()->pluck('domain_id')->filter()->values();

        $domainStats = Website::query()
            ->selectRaw("
                domain_id,
                COUNT(*) as total_records,
                COUNT(DISTINCT server_id) as server_count,
                COUNT(DISTINCT project_id) as project_count,
                SUM(status = 'running') as running_count,
                SUM(status = 'stopped') as stopped_count
            ")
            ->whereIn('domain_id', $domainIds)
            ->groupBy('domain_id')
            ->get()
            ->keyBy('domain_id');

        $filteredDomainStatusStats = (clone $baseQuery)
            ->whereIn('domain_id', $domainIds)
            ->selectRaw("
                domain_id,
                SUM(status = 'running') as running_count,
                SUM(status = 'stopped') as stopped_count
            ")
            ->groupBy('domain_id')
            ->get()
            ->keyBy('domain_id');

        $latestDeploymentIds = Deployment::query()
            ->join('websites', 'deployments.website_id', '=', 'websites.id')
            ->whereIn('websites.domain_id', $domainIds)
            ->selectRaw('MAX(deployments.id) as id')
            ->groupBy('websites.domain_id');

        $latestDeployments = Deployment::query()
            ->with('website')
            ->whereIn('id', $latestDeploymentIds)
            ->get()
            ->keyBy(function (Deployment $deployment) {
                return $deployment->website->domain_id;
            });

        $websites->getCollection()->transform(function (Website $website) use ($domainStats, $filteredDomainStatusStats, $latestDeployments) {
            $stats = $domainStats->get($website->domain_id);
            $statusStats = $filteredDomainStatusStats->get($website->domain_id);
            $domain = $website->domainEntity;

            $displayStatus = 'deleted';
            if ((int)($statusStats?->running_count ?? 0) > 0) {
                $displayStatus = 'running';
            } elseif ((int)($statusStats?->stopped_count ?? 0) > 0) {
                $displayStatus = 'stopped';
            }

            $website->setAttribute('domain_name', $website->domain_name);
            $website->setAttribute('domain_remark', $domain?->remark);
            $website->setAttribute('domain_is_approved', (bool)($domain?->is_approved));
            $website->setAttribute('domain_ssl_expires_at', $domain?->ssl_expires_at);
            $website->setAttribute('domain_expires_at', $domain?->domain_expires_at);
            $website->setAttribute('domain_total_records', (int)($stats?->total_records ?? 1));
            $website->setAttribute('domain_server_count', (int)($stats?->server_count ?? 1));
            $website->setAttribute('domain_project_count', (int)($stats?->project_count ?? 1));
            $website->setAttribute('domain_display_status', $displayStatus);
            $website->setAttribute('domain_latest_deployment', $latestDeployments->get($website->domain_id));
            $website->setAttribute('domain_members', $domain?->members ?? collect());

            return $website;
        });

        $servers  = Server::where('status', 'active')->get();
        $projects = Project::all();

        // 获取所有启用的人员字典项（用于域名人员选择）
        $personnelItems = DictItem::query()
            ->whereHas('category', fn($q) => $q->where('code', 'personnel'))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('livewire.websites.index', [
            'websites'       => $websites,
            'servers'        => $servers,
            'projects'       => $projects,
            'personnelItems' => $personnelItems,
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

    private function resetDomainMetaEditor(): void
    {
        $this->editingDomainId = null;
        $this->editingDomainName = '';
        $this->domainRemark = '';
        $this->domainIsApproved = '0';
        $this->domainSslExpiresAt = null;
        $this->domainExpiresAt = null;
        $this->domainMemberIds = [];
        $this->domainMembersInherited = false;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFilterServer(): void
    {
        $this->resetPage();
    }

    public function updatingFilterProject(): void
    {
        $this->resetPage();
    }

    public function updatingFilterApproval(): void
    {
        $this->resetPage();
    }

    public function updatingFilterMember(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }
}
