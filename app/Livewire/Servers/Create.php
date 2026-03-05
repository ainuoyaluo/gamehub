<?php

namespace App\Livewire\Servers;

use App\Models\Server;
use Livewire\Component;

class Create extends Component
{
    public $name;
    public $ip_address;
    public $environment = 'prod';
    public $ssh_port = 22;
    public $ssh_username = 'root';
    public $ssh_password= 'Y0ba@8OUkC7V3GhC';
    public $description;
    public $bt_panel_url;
    public $bt_panel_key;

    protected $rules = [
        'name' => 'required|string|max:255',
        'ip_address' => 'required|ip|unique:servers,ip_address',
        'environment' => 'required|in:dev,test,prod',
        'ssh_port' => 'required|integer',
        'ssh_username' => 'required|string',
        'ssh_password' => 'required|string',
        'description' => 'nullable|string',
        'bt_panel_url' => 'nullable|string',
        'bt_panel_key' => 'nullable|string',
    ];

    protected $messages = [
        'name.required' => '服务器名称为必填项',
        'ip_address.required' => 'IP地址为必填项',
        'ip_address.ip' => 'IP地址格式不正确',
        'ip_address.unique' => '该IP地址服务器已经存在',
        'environment.required' => '环境类型为必填项',
        'ssh_port.required' => 'SSH端口为必填项',
        'ssh_port.integer' => 'SSH端口必须为数字',
        'ssh_username.required' => 'SSH用户名为必填项',
        'ssh_password.required' => 'SSH密码为必填项',
    ];

    public function save()
    {
        $this->validate();

        Server::create($this->all());

        session()->flash('message', '服务器创建成功');
        return redirect()->route('servers.index');
    }

    public function render()
    {
        return view('livewire.servers.create')
            ->layout('layouts.app');
    }
}
