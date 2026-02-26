<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Website extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'server_id',
        'project_id',
        'domain',
        'status',
        'branch',
        'has_database',
        'db_name',
        'db_username',
        'db_password',
        'deploy_path',
        'has_ssl',
        'ssl_type',
        'ssl_expires_at',
        'vertical_field',
        'deployed_at',
    ];

    protected $casts = [
        'has_database' => 'boolean',
        'has_ssl' => 'boolean',
        'ssl_expires_at' => 'datetime',
        'deployed_at' => 'datetime',
    ];

    protected $hidden = [
        'db_password',
    ];

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function deployments(): HasMany
    {
        return $this->hasMany(Deployment::class);
    }

    public function latestDeployment(): HasMany
    {
        return $this->hasMany(Deployment::class)->latest();
    }

    public function isRunning(): bool
    {
        return $this->status === 'running';
    }
}
