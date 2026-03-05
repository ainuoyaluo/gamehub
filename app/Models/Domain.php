<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Domain extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'remark',
        'is_approved',
        'ssl_expires_at',
        'domain_expires_at',
    ];

    protected $casts = [
        'is_approved' => 'boolean',
        'ssl_expires_at' => 'datetime',
        'domain_expires_at' => 'date',
    ];

    public function websites(): HasMany
    {
        return $this->hasMany(Website::class);
    }

    /**
     * 获取该域名绑定的所属人员（personnel 分类的字典项）
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(DictItem::class, 'domain_dict_item')
            ->whereHas('category', fn($q) => $q->where('code', 'personnel'));
    }
}
