<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'git_repository',
        'git_auth_type',
        'git_ssh_key',
        'git_username',
        'git_password',
        'type',
        'deploy_config',
        'deploy_script',
        'update_script',
        'delete_script',
    ];

    protected $casts = [
        'deploy_config' => 'array',
    ];

    protected $hidden = [
        'git_ssh_key',
        'git_password',
    ];

    public function websites(): HasMany
    {
        return $this->hasMany(Website::class);
    }
}
