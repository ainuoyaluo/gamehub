<?php

namespace App\Livewire\Servers;

use App\Models\DictItem;
use App\Models\Server;
use Livewire\Component;

class Edit extends Component
{
    public Server $server;

    public $name;
    public $ip_address;
    public $environment;
    public $ssh_port;
    public $ssh_username;
    public $ssh_password;
    public $description;
    public $bt_panel_url;
    public $bt_panel_key;
    public $status;

    // 所属人员（多选）
    public array $selectedMemberIds = [];

    protected function rules(): array
    {
        return [
            'name'        => 'required|string|max:255',
            'ip_address'  => 'required|ip|unique:servers,ip_address,' . $this->server->id,
            'environment' => 'required|in:dev,test,prod',
            'ssh_port'    => 'required|integer',
            'ssh_username' => 'required|string',
            'ssh_password' => 'nullable|string',
            'description' => 'nullable|string',
            'bt_panel_url' => 'nullable|string',
            'bt_panel_key' => 'nullable|string',
            'status'      => 'required|in:active,inactive',
        ];
    }

    protected $messages = [
        'name.required'        => '服务器名称为必填项',
        'ip_address.required'  => 'IP地址为必填项',
        'ip_address.ip'        => 'IP地址格式不正确',
        'ip_address.unique'    => '该IP地址已被其他服务器使用',
        'environment.required' => '环境类型为必填项',
        'ssh_port.required'    => 'SSH端口为必填项',
        'ssh_port.integer'     => 'SSH端口必须为数字',
        'ssh_username.required' => 'SSH用户名为必填项',
        'status.required'      => '状态为必填项',
    ];

    public function mount(Server $server)
    {
        $this->server = $server;
        $this->name = $server->name;
        $this->ip_address = $server->ip_address;
        $this->environment = $server->environment;
        $this->ssh_port = $server->ssh_port;
        $this->ssh_username = $server->ssh_username;
        $this->ssh_password = $server->ssh_password;
        $this->description = $server->description;
        $this->bt_panel_url = $server->bt_panel_url;
        $this->bt_panel_key = $server->bt_panel_key;
        $this->status = $server->status;

        // 初始化已选人员 ID 列表
        $this->selectedMemberIds = $server->members->pluck('id')->map(fn($id) => (string) $id)->toArray();
    }

    public function save()
    {
        $this->validate();

        $data = $this->only([
            'name', 'ip_address', 'environment', 'ssh_port',
            'ssh_username', 'description', 'bt_panel_url',
            'bt_panel_key', 'status'
        ]);

        // 只在提供新密码时更新
        if ($this->ssh_password) {
            $data['ssh_password'] = $this->ssh_password;
        }

        $this->server->update($data);

        // 同步人员绑定
        $this->server->members()->sync($this->selectedMemberIds);

        session()->flash('message', '服务器更新成功');
        return redirect()->route('servers.index');
    }

    public function render()
    {
        // 获取所有启用的人员字典项
        $personnelItems = DictItem::query()
            ->whereHas('category', fn($q) => $q->where('code', 'personnel'))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('livewire.servers.edit', [
            'personnelItems' => $personnelItems,
        ])->layout('layouts.app');
    }
}
