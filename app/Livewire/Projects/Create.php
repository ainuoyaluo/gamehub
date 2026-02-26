<?php

namespace App\Livewire\Projects;

use App\Models\Project;
use Livewire\Component;

class Create extends Component
{
    public $name;
    public $description;
    public $git_repository;
    public $git_auth_type = 'ssh';
    public $git_ssh_key;
    public $git_username;
    public $git_password;
    public $type = 'laravel';

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'git_repository' => 'required|string',
        'git_auth_type' => 'required|in:ssh,password',
        'git_ssh_key' => 'required_if:git_auth_type,ssh',
        'git_username' => 'required_if:git_auth_type,password',
        'git_password' => 'required_if:git_auth_type,password',
        'type' => 'required|in:laravel,laravel-news,thinkphp,wordpress,static',
    ];

    protected $messages = [
        'name.required' => '项目名称为必填项',
        'git_repository.required' => 'Git 仓库地址为必填项',
        'git_auth_type.required' => 'Git 认证方式为必填项',
        'git_ssh_key.required_if' => 'SSH 私钥为必填项',
        'git_username.required_if' => 'Git 用户名为必填项',
        'git_password.required_if' => 'Git 密码为必填项',
        'type.required' => '项目类型为必填项',
    ];

    public function save()
    {
        $this->validate();

        Project::create($this->only([
            'name', 'description', 'git_repository', 'git_auth_type',
            'git_ssh_key', 'git_username', 'git_password', 'type'
        ]));

        session()->flash('message', '项目创建成功');
        return redirect()->route('projects.index');
    }

    public function render()
    {
        return view('livewire.projects.create')
            ->layout('layouts.app');
    }
}
