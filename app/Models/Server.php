<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Server extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'ip_address',
        'environment',
        'ssh_port',
        'ssh_username',
        'ssh_password',
        'description',
        'bt_panel_url',
        'bt_panel_key',
        'status',
    ];

    protected $casts = [
        'ssh_port' => 'integer',
    ];

    protected $hidden = [
        'ssh_password',
        'bt_panel_key',
    ];

    public function websites(): HasMany
    {
        return $this->hasMany(Website::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
