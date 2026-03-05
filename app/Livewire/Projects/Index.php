<?php

namespace App\Livewire\Projects;

use App\Models\Project;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public $search = '';
    public int $perPage = 10;

    public function delete($projectId)
    {
        $project = Project::findOrFail($projectId);

        // 检查是否有关联的网站
        if ($project->websites()->count() > 0) {
            session()->flash('error', '该项目下还有网站，无法删除');

            return;
        }

        $project->delete();
        session()->flash('message', '项目删除成功');
    }

    public function render()
    {
        $projects = Project::query()
            ->when($this->search, function ($query) {
                $query->where('name', 'like', "%{$this->search}%")
                    ->orWhere('git_repository', 'like', "%{$this->search}%");
            })
            ->withCount('websites')
            ->latest()
            ->paginate($this->perPage);

        return view('livewire.projects.index', [
            'projects' => $projects,
        ])->layout('layouts.app');
    }
}
