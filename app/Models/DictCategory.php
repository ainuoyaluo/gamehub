<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DictCategory extends Model
{
    protected $fillable = [
        'code',
        'name',
        'remark',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(DictItem::class, 'category_id')->orderBy('sort_order');
    }

    public function activeItems(): HasMany
    {
        return $this->hasMany(DictItem::class, 'category_id')
            ->where('is_active', true)
            ->orderBy('sort_order');
    }
}
