<?php

namespace App\Livewire\Websites;

use App\Models\Website;
use App\Models\Server;
use App\Models\Project;
use App\Models\Deployment;
use Livewire\Component;
use Illuminate\Support\Facades\Process;

class Create extends Component
{
    public $server_id;
    public $project_id;
    public $domain;
    public $branch = 'master';
    public $has_database = true;
    public $has_ssl = false;
    public $ssl_type = 'none';
    public $vertical_field;

    protected $rules = [
        'server_id' => 'required|exists:servers,id',
        'project_id' => 'required|exists:projects,id',
        'domain' => 'required|string|unique:websites,domain',
        'branch' => 'required|string',
        'has_database' => 'boolean',
        'has_ssl' => 'boolean',
        'ssl_type' => 'required|in:none,letsencrypt,custom',
        'vertical_field' => 'nullable|string',
    ];

    protected $messages = [
        'server_id.required' => '请选择服务器',
        'project_id.required' => '请选择项目',
        'domain.required' => '域名为必填项',
        'domain.unique' => '该域名已存在',
        'branch.required' => '分支名称为必填项',
    ];

    public function save()
    {
        $this->validate();

        $website = Website::create([
            'server_id' => $this->server_id,
            'project_id' => $this->project_id,
            'domain' => $this->domain,
            'branch' => $this->branch,
            'has_database' => $this->has_database,
            'has_ssl' => $this->has_ssl,
            'ssl_type' => $this->ssl_type,
            'vertical_field' => $this->vertical_field,
            'status' => 'stopped',
        ]);

        // 创建部署记录
        $deployment = Deployment::create([
            'website_id' => $website->id,
            'user_id' => auth()->id(),
            'type' => 'create',
            'status' => 'pending',
            'branch' => $website->branch,
        ]);

        // 在后台启动部署进程（不阻塞）
        Process::start(sprintf(
            'php "%s" deploy:execute %d create',
            base_path('artisan'),
            $deployment->id
        ));

        // 跳转到部署详情页
        return redirect()->route('deployments.show', $deployment->id);
    }

    public function render()
    {
        $servers = Server::where('status', 'active')->get();
        $projects = Project::all();

        return view('livewire.websites.create', [
            'servers' => $servers,
            'projects' => $projects,
        ])->layout('layouts.app');
    }
}
