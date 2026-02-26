<?php

namespace App\Livewire\Projects;

use App\Models\Project;
use App\Services\ScriptTemplateService;
use App\Services\ScriptValidationService;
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

    public $deploy_script;

    public $update_script;

    public $delete_script;

    public $activeTab = 'basic';

    public $validationResults = [
        'deploy' => null,
        'update' => null,
        'delete' => null,
    ];

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'git_repository' => 'required|string',
        'git_auth_type' => 'required|in:ssh,password',
        'git_ssh_key' => 'required_if:git_auth_type,ssh',
        'git_username' => 'required_if:git_auth_type,password',
        'git_password' => 'required_if:git_auth_type,password',
        'type' => 'required|in:laravel,laravel-news,thinkphp,wordpress,static',
        'deploy_script' => 'nullable|string',
        'update_script' => 'nullable|string',
        'delete_script' => 'nullable|string',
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
            'git_ssh_key', 'git_username', 'git_password', 'type',
            'deploy_script', 'update_script', 'delete_script',
        ]));

        session()->flash('message', '项目创建成功');

        return redirect()->route('projects.index');
    }

    /**
     * 加载脚本模板
     */
    public function loadTemplate(string $scriptType)
    {
        if (empty($this->type)) {
            session()->flash('error', '请先选择项目类型');

            return;
        }

        $template = ScriptTemplateService::getTemplateByType($this->type);

        if (! $template) {
            session()->flash('error', '未找到该项目类型的模板');

            return;
        }

        switch ($scriptType) {
            case 'deploy':
                $this->deploy_script = $template['deploy'];
                break;
            case 'update':
                $this->update_script = $template['update'];
                break;
            case 'delete':
                $this->delete_script = $template['delete'];
                break;
        }

        session()->flash('message', '模板加载成功');
    }

    /**
     * 切换标签页
     */
    public function switchTab(string $tab)
    {
        $this->activeTab = $tab;
    }

    /**
     * 验证脚本
     */
    public function validateScript(string $scriptType)
    {
        $script = match ($scriptType) {
            'deploy' => $this->deploy_script,
            'update' => $this->update_script,
            'delete' => $this->delete_script,
            default => null,
        };

        if (empty($script)) {
            session()->flash('error', '脚本内容为空,无法验证');

            return;
        }

        $result = ScriptValidationService::validate($script);
        $this->validationResults[$scriptType] = $result;

        if ($result['valid']) {
            session()->flash('message', '脚本验证通过');
        } else {
            session()->flash('error', '脚本验证失败,请查看错误信息');
        }
    }

    public function render()
    {
        return view('livewire.projects.create')
            ->layout('layouts.app');
    }
}
