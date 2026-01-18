<?php

namespace App\Jobs;

use App\Models\CurationRun;
use App\Models\Topic;
use App\Services\NewsFetcherService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CurateNewsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600; // 1 hour
    public $tries = 3;

    public function __construct(
        public array $topicSlugs = [],
        public array $dateRange = [],
        public bool $analyzeAfter = false
    ) {}

    public function handle(NewsFetcherService $fetcher): void
    {
        $run = CurationRun::create([
            'started_at' => now(),
            'status' => 'running',
        ]);

        try {
            // Get topics
            $topics = empty($this->topicSlugs)
                ? Topic::where('is_active', true)->get()
                : Topic::whereIn('slug', $this->topicSlugs)->where('is_active', true)->get();

            $totalArticles = 0;
            $topicsSlugs = [];

            foreach ($topics as $topic) {
                Log::info("Fetching news for topic: {$topic->name}");
                
                $articles = $fetcher->fetchNewsForTopic($topic, $this->dateRange);
                $saved = $fetcher->saveArticles($articles, $topic);
                
                $totalArticles += $saved;
                $topicsSlugs[] = $topic->slug;
                
                Log::info("Saved {$saved} articles for {$topic->name}");
            }

            $run->update([
                'articles_fetched' => $totalArticles,
                'topics_processed' => $topicsSlugs,
                'completed_at' => now(),
                'status' => 'completed',
            ]);

            // Queue analysis jobs if requested
            if ($this->analyzeAfter) {
                $articles = \App\Models\NewsArticle::where('is_analyzed', false)
                    ->whereNotNull('description')
                    ->get();

                foreach ($articles as $article) {
                    AnalyzeArticleJob::dispatch($article->id);
                }

                Log::info("Queued {$articles->count()} articles for analysis");
            }

            Log::info("News curation completed: {$totalArticles} articles");

        } catch (\Exception $e) {
            $run->update([
                'completed_at' => now(),
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            Log::error("News curation failed", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }
}
