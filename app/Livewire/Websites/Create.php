<?php

namespace App\Livewire\Websites;

use App\Models\Website;
use App\Models\Server;
use App\Models\Project;
use App\Models\Domain;
use App\Models\DictItem;
use App\Models\Deployment;
use App\Jobs\DeployWebsiteJob;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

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
    public array $memberIds = [];

    protected $rules = [
        'server_id' => 'required|exists:servers,id',
        'project_id' => 'required|exists:projects,id',
        'domain' => 'required|string',
        'branch' => 'required|string',
        'has_database' => 'boolean',
        'has_ssl' => 'boolean',
        'ssl_type' => 'required|in:none,letsencrypt,custom',
        'vertical_field' => 'nullable|string',
        'memberIds' => 'array',
        'memberIds.*' => 'exists:dict_items,id',
    ];

    protected $messages = [
        'server_id.required' => '请选择服务器',
        'project_id.required' => '请选择项目',
        'domain.required' => '域名为必填项',
        'branch.required' => '分支名称为必填项',
    ];

    public function updatedServerId(): void
    {
        $this->syncMemberIdsFromServer();
    }

    public function updated($propertyName): void
    {
        if ($propertyName === 'server_id') {
            $this->syncMemberIdsFromServer();
        }
    }

    private function syncMemberIdsFromServer(): void
    {
        // 选择服务器后，自动带入该服务器配置的所属人员
        if ($this->server_id) {
            $server = Server::with('members')->find($this->server_id);
            $this->memberIds = $server
                ? $server->members->pluck('id')->map(fn($id) => (string) $id)->toArray()
                : [];
        } else {
            $this->memberIds = [];
        }
    }

    public function save()
    {
        $this->validate();
        $normalizedDomain = strtolower(trim($this->domain));

        $domainEntity = Domain::firstOrCreate([
            'name' => $normalizedDomain,
        ]);

        // 检查同一域名在同一服务器上是否有活跃记录
        $exists = Website::where('domain_id', $domainEntity->id)
            ->where('server_id', $this->server_id)
            ->where('status', '!=', 'deleted')
            ->exists();

        if ($exists) {
            $this->addError('domain', $normalizedDomain.' 在此服务器上已存在活跃部署');
            return;
        }

        [$website, $deployment] = DB::transaction(function () use ($domainEntity, $normalizedDomain) {
            $website = Website::create([
                'domain_id' => $domainEntity->id,
                'server_id' => $this->server_id,
                'project_id' => $this->project_id,
                'domain' => $normalizedDomain,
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

            return [$website, $deployment];
        });

        // 同步所属人员到域名（覆盖旧人员，以当前提交为准；空数组会清空绑定）
        $domainEntity->members()->sync($this->memberIds);

        // 分发部署任务到队列
        DeployWebsiteJob::dispatch($website, 'create');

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
            'personnelItems' => DictItem::query()
                ->whereHas('category', fn($q) => $q->where('code', 'personnel'))
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(),
        ])->layout('layouts.app');
    }
}
