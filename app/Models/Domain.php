<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
