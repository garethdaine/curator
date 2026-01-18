<?php

namespace App\Services;

use App\Models\NewsArticle;
use App\Models\NewsSource;
use App\Models\Topic;
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;
use TradePilot\Proxy\Facades\Proxy;

class NewsFetcherService
{
    private Client $client;

    public function __construct()
    {
        $this->client = new Client([
            'timeout' => 30,
            'verify' => false,
            'http_errors' => false,
        ]);
    }

    /**
     * Fetch news articles for a specific topic.
     */
    public function fetchNewsForTopic(Topic $topic, array $dateRange): array
    {
        $articles = [];
        $keywords = $topic->keywords ?? [$topic->name];

        foreach ($keywords as $keyword) {
            try {
                $searchResults = $this->searchGoogle($keyword, $dateRange);
                $articles = array_merge($articles, $searchResults);
                
                // Dramatically increased delay to avoid Google rate limiting
                sleep(rand(15, 20));
            } catch (\Exception $e) {
                Log::error("Failed to fetch news for keyword: {$keyword}", [
                    'error' => $e->getMessage(),
                    'topic' => $topic->name,
                ]);
            }
        }

        return $this->deduplicateArticles($articles);
    }

    /**
     * Search Google for news articles using proxy with retry logic.
     */
    private function searchGoogle(string $query, array $dateRange): array
    {
        $searchUrl = $this->buildGoogleNewsUrl($query, $dateRange);
        $maxRetries = 3;
        $retryDelay = 2;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                // Get fresh proxy config for each attempt (rotates IP)
                $proxyConfig = $this->getProxyConfig();

                $options = [
                    'headers' => [
                        'User-Agent' => $proxyConfig['user_agent'] ?? $this->getRandomUserAgent(),
                        'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                        'Accept-Language' => 'en-US,en;q=0.9',
                        'Accept-Encoding' => 'gzip, deflate',
                        'Cache-Control' => 'no-cache',
                    ],
                ];

                if ($proxyConfig['enabled'] && !empty($proxyConfig['proxy_url'])) {
                    // Configure proxy for both HTTP and HTTPS
                    $options['proxy'] = [
                        'http'  => $proxyConfig['proxy_url'],
                        'https' => $proxyConfig['proxy_url'],
                    ];
                    
                    Log::info("Using proxy for request", [
                        'attempt' => $attempt,
                        'proxy' => substr($proxyConfig['proxy_url'], 0, 30) . '...',
                    ]);
                }

                $response = $this->client->get($searchUrl, $options);
                $statusCode = $response->getStatusCode();
                
                if ($statusCode === 200) {
                    return $this->parseGoogleResults($response->getBody()->getContents());
                }

                if ($statusCode === 429) {
                    Log::warning("Rate limited by Google (429)", [
                        'query' => $query,
                        'attempt' => $attempt,
                    ]);
                    
                    if ($attempt < $maxRetries) {
                        // Exponential backoff with longer delays
                        $waitTime = $retryDelay * pow(3, $attempt - 1); // More aggressive backoff
                        Log::info("Waiting {$waitTime} seconds before retry");
                        sleep($waitTime);
                        continue;
                    }
                }

                Log::warning("Non-200 response from Google", [
                    'status' => $statusCode,
                    'query' => $query,
                    'attempt' => $attempt,
                ]);
                
                return [];
                
            } catch (GuzzleException $e) {
                Log::error("Failed to search Google", [
                    'error' => $e->getMessage(),
                    'query' => $query,
                    'attempt' => $attempt,
                ]);
                
                if ($attempt < $maxRetries) {
                    sleep($retryDelay * $attempt);
                    continue;
                }
                
                return [];
            }
        }

        return [];
    }

    /**
     * Build Google News search URL with date range.
     */
    private function buildGoogleNewsUrl(string $query, array $dateRange): string
    {
        $baseUrl = 'https://www.google.com/search';
        $params = [
            'q' => $query,
            'tbm' => 'nws', // News search
            'hl' => 'en',
            'gl' => 'us',
        ];

        // Add date range if specified
        if (isset($dateRange['from']) && isset($dateRange['to'])) {
            $params['tbs'] = sprintf(
                'cdr:1,cd_min:%s,cd_max:%s',
                Carbon::parse($dateRange['from'])->format('m/d/Y'),
                Carbon::parse($dateRange['to'])->format('m/d/Y')
            );
        } elseif (isset($dateRange['days'])) {
            $params['tbs'] = $this->getDateRangeParam($dateRange['days']);
        }

        return $baseUrl . '?' . http_build_query($params);
    }

    /**
     * Get date range parameter for Google search.
     */
    private function getDateRangeParam(int $days): string
    {
        return match ($days) {
            0 => 'qdr:d', // Today
            1 => 'qdr:d', // Past day
            7 => 'qdr:w', // Past week
            30 => 'qdr:m', // Past month
            default => 'qdr:w',
        };
    }

    /**
     * Parse Google search results.
     */
    private function parseGoogleResults(string $html): array
    {
        $articles = [];
        
        try {
            $crawler = new Crawler($html);
            
            // Google News results are in div elements with specific classes
            $crawler->filter('div.SoaBEf, div.g')->each(function (Crawler $node) use (&$articles) {
                try {
                    $article = $this->extractArticleData($node);
                    if ($article) {
                        $articles[] = $article;
                    }
                } catch (\Exception $e) {
                    // Skip malformed results
                }
            });
        } catch (\Exception $e) {
            Log::error("Failed to parse Google results", [
                'error' => $e->getMessage(),
            ]);
        }

        return $articles;
    }

    /**
     * Extract article data from a search result node.
     */
    private function extractArticleData(Crawler $node): ?array
    {
        try {
            $link = $node->filter('a')->first();
            $url = $link->attr('href') ?? null;
            
            // Clean Google redirect URLs
            if ($url && str_starts_with($url, '/url?q=')) {
                parse_str(parse_url($url, PHP_URL_QUERY), $params);
                $url = $params['q'] ?? null;
            }

            if (!$url || !filter_var($url, FILTER_VALIDATE_URL)) {
                return null;
            }

            $title = $node->filter('h3, div[role="heading"]')->first();
            $description = $node->filter('div.GI74Re, div.VwiC3b')->first();
            
            return [
                'url' => $url,
                'title' => $title->count() ? $title->text() : null,
                'description' => $description->count() ? $description->text() : null,
                'domain' => parse_url($url, PHP_URL_HOST),
                'fetched_at' => now(),
            ];
        } catch (\Exception $e) {
            return null;
        }
    }


    /**
     * Get proxy configuration with rotation support.
     */
    private function getProxyConfig(): array
    {
        if (!config('news-curator.proxy.enabled')) {
            Log::info("Proxy disabled in config");
            return ['enabled' => false];
        }

        try {
            $driver = Proxy::driver();
            
            // Check if driver supports sticky sessions for rotation
            if (method_exists($driver, 'getStickySessionUrl')) {
                // Generate unique session ID for IP rotation
                $sessionId = 'news_' . time() . '_' . rand(10000, 99999);
                
                // Get proxy URL with session (this rotates the IP)
                $proxyUrl = $driver->getStickySessionUrl(null, $sessionId);
                
                // Get random user agent
                $userAgentService = app(\TradePilot\Proxy\Services\UserAgentService::class);
                $userAgent = $userAgentService->getRandomUserAgent()->userAgent;
                
                Log::info("Proxy configured with rotation", [
                    'session' => substr($sessionId, -8),
                ]);
                
                return [
                    'enabled' => true,
                    'proxy_url' => $proxyUrl,
                    'user_agent' => $userAgent,
                ];
            }
            
            // Fallback to standard config if rotation not supported
            $proxyData = Proxy::getConfig();
            
            Log::info("Proxy configured (no rotation)");
            
            return [
                'enabled' => true,
                'proxy_url' => $proxyData->proxyUrl,
                'user_agent' => $proxyData->userAgent,
            ];
        } catch (\Exception $e) {
            Log::error("Failed to get proxy config", [
                'error' => $e->getMessage(),
            ]);
            
            return ['enabled' => false];
        }
    }

    /**
     * Get a random user agent.
     */
    private function getRandomUserAgent(): string
    {
        $userAgents = [
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2 Safari/605.1.15',
        ];

        return $userAgents[array_rand($userAgents)];
    }

    /**
     * Remove duplicate articles based on URL.
     */
    private function deduplicateArticles(array $articles): array
    {
        $unique = [];
        $urls = [];

        foreach ($articles as $article) {
            if (!in_array($article['url'], $urls)) {
                $urls[] = $article['url'];
                $unique[] = $article;
            }
        }

        return $unique;
    }

    /**
     * Save articles to database.
     */
    public function saveArticles(array $articles, Topic $topic): int
    {
        $saved = 0;

        foreach ($articles as $articleData) {
            try {
                // Find or create source
                $source = $this->findOrCreateSource($articleData['domain']);

                // Create or update article
                $article = NewsArticle::updateOrCreate(
                    ['url' => $articleData['url']],
                    [
                        'source_id' => $source->id,
                        'title' => $articleData['title'] ?? 'Untitled',
                        'description' => $articleData['description'],
                        'fetched_at' => $articleData['fetched_at'],
                    ]
                );

                // Attach to topic if not already attached
                if (!$article->topics()->where('topic_id', $topic->id)->exists()) {
                    $article->topics()->attach($topic->id);
                }

                $saved++;
            } catch (\Exception $e) {
                Log::error("Failed to save article", [
                    'error' => $e->getMessage(),
                    'url' => $articleData['url'] ?? 'unknown',
                ]);
            }
        }

        return $saved;
    }

    /**
     * Find or create a news source by domain.
     */
    private function findOrCreateSource(string $domain): NewsSource
    {
        return NewsSource::firstOrCreate(
            ['domain' => $domain],
            [
                'name' => $this->formatSourceName($domain),
                'type' => 'web',
                'is_active' => true,
            ]
        );
    }

    /**
     * Format source name from domain.
     */
    private function formatSourceName(string $domain): string
    {
        $domain = str_replace('www.', '', $domain);
        $parts = explode('.', $domain);
        
        return ucwords($parts[0]);
    }
}
