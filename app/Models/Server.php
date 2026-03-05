<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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

    /**
     * 获取该服务器绑定的所属人员（personnel 分类的字典项）
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(DictItem::class, 'server_dict_item')
            ->whereHas('category', fn($q) => $q->where('code', 'personnel'));
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
