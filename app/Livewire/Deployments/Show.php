<?php

namespace App\Livewire\Deployments;

use App\Models\Deployment;
use Livewire\Component;

class Show extends Component
{
    public Deployment $deployment;
    public $isPolling = true;

    public function mount(Deployment $deployment)
    {
        $this->deployment = $deployment->load(['website.server', 'website.project', 'user']);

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
        $this->deployment->refresh();

        // 如果部署完成，停止轮询
        if ($this->deployment->isSuccess() || $this->deployment->isFailed()) {
            $this->isPolling = false;
        }
    }

    public function render()
    {
        return view('livewire.deployments.show')
            ->layout('layouts.app');
    }
}
