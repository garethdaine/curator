<?php

namespace App\Jobs;

use App\Models\NewsArticle;
use App\Services\AIAnalysisService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AnalyzeArticleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 120; // 2 minutes per article
    public $tries = 2;

    public function __construct(
        public int $articleId,
        public ?string $aiProvider = null
    ) {}

    public function handle(AIAnalysisService $analyzer): void
    {
        $article = NewsArticle::find($this->articleId);

        if (!$article) {
            Log::warning("Article not found for analysis", ['id' => $this->articleId]);
            return;
        }

        if ($article->is_analyzed) {
            Log::info("Article already analyzed", ['id' => $this->articleId]);
            return;
        }

        try {
            $success = $analyzer->analyzeArticle($article);

            if ($success) {
                Log::info("Article analyzed successfully", [
                    'id' => $article->id,
                    'title' => $article->title,
                ]);
            } else {
                Log::warning("Article analysis failed", [
                    'id' => $article->id,
                    'title' => $article->title,
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Error analyzing article", [
                'id' => $article->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
