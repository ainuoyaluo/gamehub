<?php

namespace App\Livewire\Projects;

use App\Models\Project;
use App\Models\Server;
use App\Services\ScriptTemplateService;
use App\Services\ScriptTestService;
use App\Services\ScriptValidationService;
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

    public $deploy_script;

    public $update_script;

    public $delete_script;

    public $activeTab = 'basic'; // basic, scripts

    public $validationResults = [
        'deploy' => null,
        'update' => null,
        'delete' => null,
    ];

    public $testResults = [
        'deploy' => null,
        'update' => null,
        'delete' => null,
    ];

    public $testServerId = null;

    public $testDomain = 'test.example.com';

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'git_repository' => 'required|string',
        'git_auth_type' => 'required|in:ssh,password',
        'git_ssh_key' => 'nullable',
        'git_username' => 'nullable',
        'git_password' => 'nullable',
        'type' => 'required|in:laravel,laravel-news,thinkphp,wordpress,static',
        'deploy_script' => 'nullable|string',
        'update_script' => 'nullable|string',
        'delete_script' => 'nullable|string',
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
        $this->deploy_script = $project->deploy_script;
        $this->update_script = $project->update_script;
        $this->delete_script = $project->delete_script;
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

    /**
     * 测试脚本
     */
    public function testScript(string $scriptType)
    {
        $script = match ($scriptType) {
            'deploy' => $this->deploy_script,
            'update' => $this->update_script,
            'delete' => $this->delete_script,
            default => null,
        };

        if (empty($script)) {
            session()->flash('error', '脚本内容为空,无法测试');

            return;
        }

        if (empty($this->testServerId)) {
            session()->flash('error', '请先选择测试服务器');

            return;
        }

        $server = Server::find($this->testServerId);

        if (! $server) {
            session()->flash('error', '测试服务器不存在');

            return;
        }

        $result = ScriptTestService::testScript($script, $server, $this->testDomain);
        $this->testResults[$scriptType] = $result;

        if ($result['success']) {
            session()->flash('message', '脚本测试执行成功');
        } else {
            session()->flash('error', '脚本测试执行失败');
        }
    }

    public function save()
    {
        $this->validate();

        $data = $this->only([
            'name', 'description', 'git_repository', 'git_auth_type', 'type',
            'deploy_script', 'update_script', 'delete_script',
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
        $servers = Server::where('status', 'active')->get();

        return view('livewire.projects.edit', [
            'servers' => $servers,
        ])->layout('layouts.app');
    }
}
