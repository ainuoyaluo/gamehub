<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Website extends Model
{
    use HasFactory;

    protected $fillable = [
        'domain_id',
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

    public function domainEntity(): BelongsTo
    {
        return $this->belongsTo(Domain::class, 'domain_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function deployments(): HasMany
    {
        return $this->hasMany(Deployment::class);
    }

    public function latestDeployment()
    {
        return $this->hasOne(Deployment::class)->latestOfMany();
    }

    public function isRunning(): bool
    {
        return $this->status === 'running';
    }

    public function isDeleted(): bool
    {
        return $this->status === 'deleted';
    }

    /**
     * 查询作用域：只查询未删除的网站
     */
    public function scopeActive($query)
    {
        return $query->where('status', '!=', 'deleted');
    }

    public function getDomainNameAttribute(): string
    {
        return $this->domainEntity?->name ?? (string)$this->domain;
    }
}
