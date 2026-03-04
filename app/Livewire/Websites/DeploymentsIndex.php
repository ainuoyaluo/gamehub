<?php

namespace App\Livewire\Websites;

use App\Models\Website;
use App\Models\Deployment;
use Livewire\Component;
use Livewire\WithPagination;

class DeploymentsIndex extends Component
{
    use WithPagination;

    public Website $website;
    public ?int $domainId = null;
    public string $domain;
    public int $websiteCount = 0;
    public int $serverCount = 0;
    public int $projectCount = 0;
    public $filterType = '';
    public $filterStatus = '';
    public $filterServer = '';
    public int $perPage = 10;

    public function mount(Website $website)
    {
        $this->website = $website->load(['server', 'project', 'domainEntity']);
        $this->domainId = $website->domain_id;
        $this->domain = $website->domain_name;

        $domainWebsites = Website::query()
            ->when($this->domainId, function ($query) {
                $query->where('domain_id', $this->domainId);
            }, function ($query) {
                $query->where('domain', $this->domain);
            })
            ->get(['id', 'server_id', 'project_id']);

        $this->websiteCount = $domainWebsites->count();
        $this->serverCount = $domainWebsites->pluck('server_id')->filter()->unique()->count();
        $this->projectCount = $domainWebsites->pluck('project_id')->filter()->unique()->count();
    }

    public function render()
    {
        $deployments = Deployment::query()
            ->whereHas('website', function ($query) {
                $query->when($this->domainId, function ($websiteQuery) {
                    $websiteQuery->where('domain_id', $this->domainId);
                }, function ($websiteQuery) {
                    $websiteQuery->where('domain', $this->domain);
                });
            })
            ->with(['user', 'website.server', 'website.project'])
            ->when($this->filterType, function ($query) {
                $query->where('type', $this->filterType);
            })
            ->when($this->filterStatus, function ($query) {
                $query->where('status', $this->filterStatus);
            })
            ->when($this->filterServer, function ($query) {
                $query->whereHas('website', function ($websiteQuery) {
                    $websiteQuery->where('server_id', $this->filterServer);
                });
            })
            ->latest()
            ->paginate($this->perPage);

        $servers = Website::query()
            ->when($this->domainId, function ($query) {
                $query->where('domain_id', $this->domainId);
            }, function ($query) {
                $query->where('domain', $this->domain);
            })
            ->with('server:id,name,ip_address')
            ->get()
            ->pluck('server')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();

        return view('livewire.websites.deployments-index', [
            'deployments' => $deployments,
            'servers' => $servers,
        ])->layout('layouts.app');
    }

    public function updatingFilterType(): void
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

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }
}
