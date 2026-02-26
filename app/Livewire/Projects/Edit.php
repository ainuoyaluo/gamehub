<?php

namespace App\Livewire\Projects;

use App\Models\Project;
use Livewire\Component;

class Edit extends Component
{
    public Project $project;

    public $name;
    public $description;
    public $git_repository;
    public $git_auth_type;
    public $git_ssh_key;
    public $git_username;
    public $git_password;
    public $type;

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'git_repository' => 'required|string',
        'git_auth_type' => 'required|in:ssh,password',
        'git_ssh_key' => 'nullable',
        'git_username' => 'nullable',
        'git_password' => 'nullable',
        'type' => 'required|in:laravel,laravel-news,thinkphp,wordpress,static',
    ];

    protected $messages = [
        'name.required' => '项目名称为必填项',
        'git_repository.required' => 'Git 仓库地址为必填项',
        'git_auth_type.required' => 'Git 认证方式为必填项',
        'type.required' => '项目类型为必填项',
    ];

    public function mount(Project $project)
    {
        $this->project = $project;
        $this->name = $project->name;
        $this->description = $project->description;
        $this->git_repository = $project->git_repository;
        $this->git_auth_type = $project->git_auth_type;
        $this->git_username = $project->git_username;
        $this->type = $project->type;
    }

    public function save()
    {
        $this->validate();

        $data = $this->only([
            'name', 'description', 'git_repository', 'git_auth_type', 'type'
        ]);

        // 根据认证类型更新相应字段
        if ($this->git_auth_type === 'ssh' && $this->git_ssh_key) {
            $data['git_ssh_key'] = $this->git_ssh_key;
            $data['git_username'] = null;
            $data['git_password'] = null;
        } elseif ($this->git_auth_type === 'password') {
            if ($this->git_username) {
                $data['git_username'] = $this->git_username;
            }
            if ($this->git_password) {
                $data['git_password'] = $this->git_password;
            }
            $data['git_ssh_key'] = null;
        }

        $this->project->update($data);

        session()->flash('message', '项目更新成功');
        return redirect()->route('projects.index');
    }

    public function render()
    {
        return view('livewire.projects.edit')
            ->layout('layouts.app');
    }
}
