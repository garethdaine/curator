<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class NewsArticle extends Model
{
    protected $fillable = [
        'source_id',
        'title',
        'description',
        'content',
        'url',
        'image_url',
        'author',
        'published_at',
        'fetched_at',
        'summary',
        'quotes',
        'key_points',
        'entities',
        'sentiment',
        'sentiment_score',
        'bias_rating',
        'bias_score',
        'factual_score',
        'fact_check_notes',
        'language',
        'tags',
        'is_analyzed',
        'analyzed_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'fetched_at' => 'datetime',
        'analyzed_at' => 'datetime',
        'quotes' => 'array',
        'key_points' => 'array',
        'entities' => 'array',
        'fact_check_notes' => 'array',
        'tags' => 'array',
        'is_analyzed' => 'boolean',
        'sentiment_score' => 'float',
        'bias_score' => 'float',
        'factual_score' => 'integer',
    ];

    public function source(): BelongsTo
    {
        return $this->belongsTo(NewsSource::class, 'source_id');
    }

    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(Topic::class, 'article_topic', 'article_id', 'topic_id')
            ->withPivot('relevance_score')
            ->withTimestamps();
    }
}
