<?php

namespace App\Console\Commands;

use App\Models\NewsArticle;
use App\Models\Topic;
use Illuminate\Console\Command;

class ViewNewsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'news:view 
                            {--topic= : Filter by topic slug}
                            {--sentiment= : Filter by sentiment (positive, neutral, negative)}
                            {--analyzed : Show only analyzed articles}
                            {--limit=10 : Number of articles to display}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'View curated news articles from the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('📰 Curated News Articles');
        $this->info('══════════════════════════════════════════════════════════════');
        $this->newLine();

        $query = NewsArticle::with(['topics', 'source'])
            ->latest('fetched_at');

        // Apply filters
        if ($topic = $this->option('topic')) {
            $query->whereHas('topics', function ($q) use ($topic) {
                $q->where('slug', $topic);
            });
            $this->info("🔍 Filtered by topic: {$topic}");
        }

        if ($sentiment = $this->option('sentiment')) {
            $query->where('sentiment', $sentiment);
            $this->info("😊 Filtered by sentiment: {$sentiment}");
        }

        if ($this->option('analyzed')) {
            $query->where('is_analyzed', true);
            $this->info('🤖 Showing only analyzed articles');
        }

        $limit = (int) $this->option('limit');
        $articles = $query->limit($limit)->get();

        if ($articles->isEmpty()) {
            $this->warn('No articles found matching the criteria.');
            return Command::SUCCESS;
        }

        $this->newLine();
        $this->info("Found {$articles->count()} articles:\n");

        foreach ($articles as $index => $article) {
            $this->displayArticle($article, $index + 1);
            $this->newLine();
        }

        return Command::SUCCESS;
    }

    /**
     * Display a single article.
     */
    private function displayArticle(NewsArticle $article, int $number): void
    {
        $this->line("<fg=cyan>[{$number}] {$article->title}</>");
        $this->line("<fg=gray>━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━</>");
        
        // Source and date
        $source = $article->source?->name ?? 'Unknown';
        $date = $article->fetched_at->format('M d, Y H:i');
        $this->line("<fg=yellow>Source:</> {$source}  <fg=yellow>|</> <fg=yellow>Date:</> {$date}");
        
        // Topics
        if ($article->topics->isNotEmpty()) {
            $topics = $article->topics->pluck('name')->join(', ');
            $this->line("<fg=yellow>Topics:</> {$topics}");
        }

        // URL
        $this->line("<fg=yellow>URL:</> <fg=blue>{$article->url}</>");
        
        // Description
        if ($article->description) {
            $this->newLine();
            $this->line(wordwrap($article->description, 80));
        }

        // AI Analysis
        if ($article->is_analyzed) {
            $this->newLine();
            $this->line('<fg=magenta>AI Analysis:</>');
            
            if ($article->sentiment) {
                $emoji = match ($article->sentiment) {
                    'positive' => '😊',
                    'negative' => '😟',
                    default => '😐',
                };
                $score = $article->sentiment_score ? sprintf('%.2f', $article->sentiment_score) : 'N/A';
                $this->line("  {$emoji} Sentiment: {$article->sentiment} (score: {$score})");
            }

            if ($article->bias_rating) {
                $score = $article->bias_score ? sprintf('%.2f', $article->bias_score) : 'N/A';
                $this->line("  ⚖️  Bias: {$article->bias_rating} (score: {$score})");
            }

            if ($article->factual_score !== null) {
                $this->line("  ✓ Factual Score: {$article->factual_score}/100");
            }

            if ($article->summary) {
                $this->newLine();
                $this->line('<fg=green>Summary:</>');
                $this->line('  ' . wordwrap($article->summary, 78));
            }

            if (!empty($article->key_points)) {
                $this->newLine();
                $this->line('<fg=green>Key Points:</>');
                foreach ($article->key_points as $point) {
                    $this->line("  • {$point}");
                }
            }
        }
    }
}
