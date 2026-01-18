<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Topic extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'keywords',
        'is_active',
    ];

    protected $casts = [
        'keywords' => 'array',
        'is_active' => 'boolean',
    ];

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(NewsArticle::class, 'article_topic', 'topic_id', 'article_id')
            ->withPivot('relevance_score')
            ->withTimestamps();
    }
}
