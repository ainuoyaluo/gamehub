<?php

namespace App\Livewire\Deployments;

use App\Models\Deployment;
use Livewire\Component;

class Show extends Component
{
    public Deployment $deployment;

    public function mount(Deployment $deployment)
    {
        $this->deployment = $deployment->load(['website.server', 'website.project', 'user']);
    }

    public function render()
    {
        return view('livewire.deployments.show')
            ->layout('layouts.app');
    }
}
