<?php

namespace App\Livewire\Deployments;

use App\Models\Deployment;
use App\Models\Website;
use Livewire\Component;

class Show extends Component
{
    public Deployment $deployment;
    public $isPolling = true;
    public ?string $domainName = null;
    public ?string $domainRemark = null;
    public bool $domainIsApproved = false;
    public $domainExpiresAt = null;
    public $domainSslExpiresAt = null;
    public int $domainRecordCount = 1;
    public int $domainServerCount = 1;
    public int $domainProjectCount = 1;

    public function mount(Deployment $deployment)
    {
        $this->deployment = $deployment->load(['website.server', 'website.project', 'website.domainEntity', 'user']);
        $this->loadDomainTooltipData();

        // 如果已经完成（成功或失败），停止轮询
        if ($this->deployment->isSuccess() || $this->deployment->isFailed()) {
            $this->isPolling = false;
        }
    }

    /**
     * 刷新部署数据（轮询调用）
     */
    public function refreshDeployment()
    {
        $this->deployment->refresh()->load(['website.server', 'website.project', 'website.domainEntity', 'user']);
        $this->loadDomainTooltipData();

        // 如果部署完成，停止轮询
        if ($this->deployment->isSuccess() || $this->deployment->isFailed()) {
            $this->isPolling = false;
        }
    }

    private function loadDomainTooltipData(): void
    {
        $website = $this->deployment->website;
        if (!$website) {
            return;
        }

        $domain = $website->domainEntity;
        $this->domainName = $website->domain_name;
        $this->domainRemark = $domain?->remark;
        $this->domainIsApproved = (bool) ($domain?->is_approved);
        $this->domainExpiresAt = $domain?->domain_expires_at;
        $this->domainSslExpiresAt = $domain?->ssl_expires_at;

        $stats = Website::query()
            ->when($website->domain_id, function ($query) use ($website) {
                $query->where('domain_id', $website->domain_id);
            }, function ($query) use ($website) {
                $query->where('domain', $website->domain);
            })
            ->selectRaw('COUNT(*) as total_records, COUNT(DISTINCT server_id) as server_count, COUNT(DISTINCT project_id) as project_count')
            ->first();

        $this->domainRecordCount = (int) ($stats?->total_records ?? 1);
        $this->domainServerCount = (int) ($stats?->server_count ?? 1);
        $this->domainProjectCount = (int) ($stats?->project_count ?? 1);
    }

    public function render()
    {
        return view('livewire.deployments.show')
            ->layout('layouts.app');
    }
}
