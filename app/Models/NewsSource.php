<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NewsSource extends Model
{
    protected $fillable = [
        'name',
        'domain',
        'type',
        'reliability_score',
        'political_lean',
        'is_active',
    ];

    protected $casts = [
        'reliability_score' => 'integer',
        'is_active' => 'boolean',
    ];

    public function articles(): HasMany
    {
        return $this->hasMany(NewsArticle::class, 'source_id');
    }
}
