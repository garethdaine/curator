<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CurationRun extends Model
{
    protected $fillable = [
        'started_at',
        'completed_at',
        'status',
        'articles_fetched',
        'articles_analyzed',
        'topics_processed',
        'error_message',
        'stats',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'topics_processed' => 'array',
        'stats' => 'array',
        'articles_fetched' => 'integer',
        'articles_analyzed' => 'integer',
    ];
}
