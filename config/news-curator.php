<?php

return [
    /*
    |--------------------------------------------------------------------------
    | News Curation Topics
    |--------------------------------------------------------------------------
    |
    | Define the topics to monitor for news curation. Each topic can have
    | multiple search keywords for better coverage.
    |
    */
    'topics' => [
        [
            'name' => 'Artificial Intelligence',
            'slug' => 'ai',
            'keywords' => ['artificial intelligence news', 'AI technology'],
        ],
        [
            'name' => 'Software Development',
            'slug' => 'coding',
            'keywords' => ['software development news', 'programming trends'],
        ],
        [
            'name' => 'Tech Industry',
            'slug' => 'tech',
            'keywords' => ['technology news', 'tech industry'],
        ],
        [
            'name' => 'MCP & Tools',
            'slug' => 'mcp-tools',
            'keywords' => ['developer tools news'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Date Range Configuration
    |--------------------------------------------------------------------------
    |
    | Configure the date range for fetching news articles.
    | Options: 'today', 'yesterday', 'last_7_days', 'last_30_days'
    | Or use custom format: ['from' => '2024-01-01', 'to' => '2024-01-31']
    |
    */
    'date_range' => [
        'default' => 'last_7_days',
        'formats' => [
            'today' => ['days' => 0],
            'yesterday' => ['days' => 1],
            'last_7_days' => ['days' => 7],
            'last_30_days' => ['days' => 30],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | News Sources Configuration
    |--------------------------------------------------------------------------
    |
    | Configure trusted news sources and their characteristics.
    |
    */
    'sources' => [
        'default_search_provider' => 'google',
        'max_articles_per_topic' => 50,
        'trusted_domains' => [
            'techcrunch.com',
            'wired.com',
            'arstechnica.com',
            'theverge.com',
            'hackernews.com',
            'medium.com',
            'dev.to',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | AI Analysis Configuration
    |--------------------------------------------------------------------------
    |
    | Configure AI providers and analysis settings.
    |
    */
    'ai' => [
        'default_provider' => env('NEWS_AI_PROVIDER', 'deepseek'),
        'providers' => [
            'grok' => [
                'api_key' => env('GROK_API_KEY'),
                'api_url' => env('GROK_API_URL', 'https://api.x.ai'),
                'model' => env('GROK_MODEL', 'grok-2-latest'),
                'temperature' => env('GROK_TEMPERATURE', 0.7),
                'max_tokens' => env('GROK_MAX_TOKENS', 6000),
            ],
            'deepseek' => [
                'api_key' => env('DEEPSEEK_API_KEY'),
                'api_url' => env('DEEPSEEK_API_URL', 'https://api.deepseek.com'),
                'model' => env('DEEPSEEK_MODEL', 'deepseek-chat'),
                'temperature' => env('DEEPSEEK_TEMPERATURE', 0.7),
                'max_tokens' => env('DEEPSEEK_MAX_TOKENS', 6000),
            ],
            'openai' => [
                'api_key' => env('OPENAI_API_KEY'),
                'api_url' => env('OPENAI_API_URL', 'https://api.openai.com'),
                'model' => env('OPENAI_MODEL', 'gpt-4'),
                'temperature' => 0.7,
                'max_tokens' => env('OPENAI_MAX_TOKENS', 6000),
            ],
        ],
        'analysis' => [
            'enable_sentiment' => true,
            'enable_bias_detection' => true,
            'enable_fact_checking' => true,
            'enable_entity_extraction' => true,
            'enable_summary' => true,
            'enable_key_points' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Proxy Configuration
    |--------------------------------------------------------------------------
    |
    | Use proxy for Google searches to avoid rate limiting and geo-restrictions.
    |
    */
    'proxy' => [
        'enabled' => env('NEWS_PROXY_ENABLED', true),
        'driver' => env('PROXY_DRIVER', 'packetstream'),
        'rotate_per_request' => true,
        'preferred_regions' => ['US', 'GB', 'CA'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Curation Schedule
    |--------------------------------------------------------------------------
    |
    | Configure when and how often to run news curation.
    |
    */
    'schedule' => [
        'frequency' => env('NEWS_CURATION_FREQUENCY', 'daily'),
        'time' => env('NEWS_CURATION_TIME', '06:00'),
    ],
];
