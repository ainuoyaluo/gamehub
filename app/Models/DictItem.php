<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DictItem extends Model
{
    protected $fillable = [
        'category_id',
        'label',
        'value',
        'remark',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active'  => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(DictCategory::class, 'category_id');
    }

    public function servers(): BelongsToMany
    {
        return $this->belongsToMany(Server::class, 'server_dict_item');
    }

    public function domains(): BelongsToMany
    {
        return $this->belongsToMany(Domain::class, 'domain_dict_item');
    }
}
