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
    public $filterType = '';
    public $filterStatus = '';

    public function mount(Website $website)
    {
        $this->website = $website->load(['server', 'project']);
    }

    public function render()
    {
        $deployments = Deployment::query()
            ->where('website_id', $this->website->id)
            ->with('user')
            ->when($this->filterType, function($query) {
                $query->where('type', $this->filterType);
            })
            ->when($this->filterStatus, function($query) {
                $query->where('status', $this->filterStatus);
            })
            ->latest()
            ->paginate(15);

        return view('livewire.websites.deployments-index', [
            'deployments' => $deployments,
        ])->layout('layouts.app');
    }
}
