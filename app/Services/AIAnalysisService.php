<?php

namespace App\Services;

use App\Models\NewsArticle;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class AIAnalysisService
{
    private Client $client;
    private string $provider;
    private array $config;

    public function __construct(?string $provider = null)
    {
        $this->provider = $provider ?? config('news-curator.ai.default_provider');
        $this->config = config("news-curator.ai.providers.{$this->provider}");
        
        $this->client = new Client([
            'timeout' => 60,
            'verify' => true,
        ]);
    }

    /**
     * Analyze a news article using AI.
     */
    public function analyzeArticle(NewsArticle $article): bool
    {
        if ($article->is_analyzed) {
            return true;
        }

        try {
            $analysis = $this->performAnalysis($article);
            
            if (!$analysis) {
                return false;
            }

            $article->update([
                'summary' => $analysis['summary'] ?? null,
                'quotes' => $analysis['quotes'] ?? [],
                'key_points' => $analysis['key_points'] ?? [],
                'entities' => $analysis['entities'] ?? [],
                'sentiment' => $analysis['sentiment'] ?? null,
                'sentiment_score' => $analysis['sentiment_score'] ?? null,
                'bias_rating' => $analysis['bias_rating'] ?? null,
                'bias_score' => $analysis['bias_score'] ?? null,
                'factual_score' => $analysis['factual_score'] ?? null,
                'fact_check_notes' => $analysis['fact_check_notes'] ?? [],
                'is_analyzed' => true,
                'analyzed_at' => now(),
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to analyze article", [
                'article_id' => $article->id,
                'error' => $e->getMessage(),
            ]);
            
            return false;
        }
    }

    /**
     * Perform AI analysis on article content.
     */
    private function performAnalysis(NewsArticle $article): ?array
    {
        $prompt = $this->buildAnalysisPrompt($article);
        
        $response = $this->callAI($prompt);
        
        if (!$response) {
            return null;
        }

        return $this->parseAnalysisResponse($response);
    }

    /**
     * Build the analysis prompt for the AI.
     */
    private function buildAnalysisPrompt(NewsArticle $article): string
    {
        $content = $article->content ?? $article->description;
        
        if (!$content) {
            // If no content, use title with note that we only have the title
            $content = $article->title . ' (Note: Only title available, no full content)';  
        }
        
        return <<<PROMPT
Analyze the following news article and provide a comprehensive analysis in JSON format.

Article Title: {$article->title}
Article URL: {$article->url}
Content: {$content}

Please provide your analysis in the following JSON structure:
{
  "summary": "A concise 2-3 sentence summary of the article",
  "quotes": ["Array of key quotes from the article (max 3)"],
  "key_points": ["Array of 3-5 main points from the article"],
  "entities": {
    "people": ["Names mentioned"],
    "organizations": ["Organizations mentioned"],
    "technologies": ["Technologies or products mentioned"],
    "locations": ["Locations mentioned"]
  },
  "sentiment": "positive|neutral|negative",
  "sentiment_score": 0.0,
  "bias_rating": "left|center-left|center|center-right|right|unknown",
  "bias_score": 0.0,
  "factual_score": 0,
  "fact_check_notes": ["Array of factual claims that should be verified"]
}

Scoring guidelines:
- sentiment_score: -1.0 (very negative) to +1.0 (very positive)
- bias_score: -1.0 (left) to +1.0 (right), 0 is center
- factual_score: 0-100, where 100 is highly factual with sources

Focus on objectivity, accuracy, and identifying any potential bias in the reporting. Return ONLY the JSON response, no additional text.
PROMPT;
    }

    /**
     * Call the AI API.
     */
    private function callAI(string $prompt): ?string
    {
        try {
            $endpoint = $this->getEndpoint();
            $headers = $this->getHeaders();
            $body = $this->buildRequestBody($prompt);

            $response = $this->client->post($endpoint, [
                'headers' => $headers,
                'json' => $body,
            ]);

            if ($response->getStatusCode() !== 200) {
                Log::warning("Non-200 response from AI provider", [
                    'provider' => $this->provider,
                    'status' => $response->getStatusCode(),
                ]);
                return null;
            }

            $data = json_decode($response->getBody()->getContents(), true);
            
            return $this->extractResponseText($data);
        } catch (\Exception $e) {
            Log::error("Failed to call AI provider", [
                'provider' => $this->provider,
                'error' => $e->getMessage(),
            ]);
            
            return null;
        }
    }

    /**
     * Get the API endpoint for the provider.
     */
    private function getEndpoint(): string
    {
        $baseUrl = $this->config['api_url'];
        
        return match ($this->provider) {
            'grok' => "{$baseUrl}/v1/chat/completions",
            'deepseek' => "{$baseUrl}/v1/chat/completions",
            'openai' => "{$baseUrl}/v1/chat/completions",
            default => throw new \Exception("Unsupported AI provider: {$this->provider}"),
        };
    }

    /**
     * Get headers for API request.
     */
    private function getHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->config['api_key'],
            'Content-Type' => 'application/json',
        ];
    }

    /**
     * Build request body for AI API.
     */
    private function buildRequestBody(string $prompt): array
    {
        return [
            'model' => $this->config['model'],
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are an expert news analyst. Provide objective analysis of news articles including sentiment, bias detection, and fact-checking. Always respond in valid JSON format.',
                ],
                [
                    'role' => 'user',
                    'content' => $prompt,
                ],
            ],
            'temperature' => $this->config['temperature'],
            'max_tokens' => $this->config['max_tokens'],
        ];
    }

    /**
     * Extract response text from API response.
     */
    private function extractResponseText(array $data): ?string
    {
        return match ($this->provider) {
            'grok', 'deepseek', 'openai' => $data['choices'][0]['message']['content'] ?? null,
            default => null,
        };
    }

    /**
     * Parse AI response into structured data.
     */
    private function parseAnalysisResponse(string $response): ?array
    {
        try {
            // Try to extract JSON from markdown code blocks if present
            if (preg_match('/```json\s*(.*?)\s*```/s', $response, $matches)) {
                $jsonString = $matches[1];
            } elseif (preg_match('/```\s*(.*?)\s*```/s', $response, $matches)) {
                $jsonString = $matches[1];
            } else {
                $jsonString = $response;
            }

            $data = json_decode($jsonString, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::warning("Failed to parse AI response as JSON", [
                    'error' => json_last_error_msg(),
                    'response' => substr($response, 0, 500),
                ]);
                return null;
            }

            return $data;
        } catch (\Exception $e) {
            Log::error("Failed to parse AI response", [
                'error' => $e->getMessage(),
            ]);
            
            return null;
        }
    }

    /**
     * Batch analyze multiple articles.
     */
    public function analyzeArticles(array $articles): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
        ];

        foreach ($articles as $article) {
            if ($this->analyzeArticle($article)) {
                $results['success']++;
            } else {
                $results['failed']++;
            }
            
            // Rate limiting
            sleep(1);
        }

        return $results;
    }
}
