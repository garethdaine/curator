<?php

namespace App\Console\Commands;

use App\Models\CurationRun;
use App\Models\NewsArticle;
use App\Models\Topic;
use App\Services\AIAnalysisService;
use App\Services\NewsFetcherService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CurateNewsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'news:curate 
                            {--topic=* : Specific topics to curate (slug)}
                            {--date-range= : Date range preset (today, yesterday, last_7_days, last_30_days)}
                            {--from= : Custom start date (Y-m-d)}
                            {--to= : Custom end date (Y-m-d)}
                            {--analyze : Run AI analysis on fetched articles}
                            {--ai-provider= : AI provider to use (grok, deepseek, openai)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Curate news articles from various sources for configured topics';

    private NewsFetcherService $fetcher;
    private ?AIAnalysisService $analyzer = null;

    public function __construct()
    {
        parent::__construct();
        $this->fetcher = new NewsFetcherService();
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🗞️  Starting News Curation Service');
        $this->info('═══════════════════════════════════');
        $this->newLine();

        // Create curation run
        $run = CurationRun::create([
            'started_at' => now(),
            'status' => 'running',
        ]);

        try {
            // Get topics to process
            $topics = $this->getTopics();
            $this->info("📋 Processing {$topics->count()} topics");
            $this->newLine();

            // Get date range
            $dateRange = $this->getDateRange();
            $this->displayDateRange($dateRange);
            $this->newLine();

            $totalArticles = 0;
            $topicsSlugs = [];

            // Process each topic
            foreach ($topics as $topic) {
                $this->info("📰 Fetching news for: {$topic->name}");
                
                $articles = $this->fetcher->fetchNewsForTopic($topic, $dateRange);
                $saved = $this->fetcher->saveArticles($articles, $topic);
                
                $totalArticles += $saved;
                $topicsSlugs[] = $topic->slug;
                
                $this->line("   ✓ Found and saved {$saved} articles");
                $this->newLine();
            }

            // Update run stats
            $run->update([
                'articles_fetched' => $totalArticles,
                'topics_processed' => $topicsSlugs,
            ]);

            $this->info("✅ Fetching complete: {$totalArticles} total articles");
            $this->newLine();

            // AI Analysis phase
            if ($this->option('analyze')) {
                $this->performAIAnalysis($run);
            } else {
                $this->warn('⚠️  Skipping AI analysis. Use --analyze flag to enable.');
            }

            // Mark run as complete
            $run->update([
                'completed_at' => now(),
                'status' => 'completed',
                'stats' => [
                    'duration_seconds' => $run->started_at->diffInSeconds(now()),
                ],
            ]);

            $this->newLine();
            $this->info('═══════════════════════════════════');
            $this->info('✨ News curation completed successfully!');
            $this->displaySummary($run);

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $run->update([
                'completed_at' => now(),
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            $this->error("❌ Curation failed: {$e->getMessage()}");
            
            return Command::FAILURE;
        }
    }

    /**
     * Get topics to process.
     */
    private function getTopics()
    {
        $topicSlugs = $this->option('topic');

        if (!empty($topicSlugs)) {
            return Topic::whereIn('slug', $topicSlugs)
                ->where('is_active', true)
                ->get();
        }

        // Sync topics from config
        $this->syncTopicsFromConfig();

        return Topic::where('is_active', true)->get();
    }

    /**
     * Sync topics from configuration.
     */
    private function syncTopicsFromConfig(): void
    {
        $configTopics = config('news-curator.topics', []);

        foreach ($configTopics as $topicData) {
            Topic::updateOrCreate(
                ['slug' => $topicData['slug']],
                [
                    'name' => $topicData['name'],
                    'keywords' => $topicData['keywords'] ?? [],
                    'is_active' => true,
                ]
            );
        }
    }

    /**
     * Get date range for fetching news.
     */
    private function getDateRange(): array
    {
        // Custom date range
        if ($this->option('from') && $this->option('to')) {
            return [
                'from' => $this->option('from'),
                'to' => $this->option('to'),
            ];
        }

        // Preset date range
        $preset = $this->option('date-range') ?? config('news-curator.date_range.default', 'last_7_days');
        $formats = config('news-curator.date_range.formats', []);

        if (isset($formats[$preset])) {
            return $formats[$preset];
        }

        return ['days' => 7];
    }

    /**
     * Display date range information.
     */
    private function displayDateRange(array $dateRange): void
    {
        if (isset($dateRange['from']) && isset($dateRange['to'])) {
            $this->info("📅 Date Range: {$dateRange['from']} to {$dateRange['to']}");
        } elseif (isset($dateRange['days'])) {
            $days = $dateRange['days'];
            $label = match ($days) {
                0 => 'Today',
                1 => 'Yesterday',
                7 => 'Last 7 days',
                30 => 'Last 30 days',
                default => "Last {$days} days",
            };
            $this->info("📅 Date Range: {$label}");
        }
    }

    /**
     * Perform AI analysis on unanalyzed articles.
     */
    private function performAIAnalysis(CurationRun $run): void
    {
        $provider = $this->option('ai-provider') ?? config('news-curator.ai.default_provider');
        $this->analyzer = new AIAnalysisService($provider);

        $this->info("🤖 Starting AI analysis using {$provider}...");
        $this->newLine();

        $unanalyzed = NewsArticle::where('is_analyzed', false)
            ->whereNotNull('description')
            ->get();

        if ($unanalyzed->isEmpty()) {
            $this->warn('No articles to analyze.');
            return;
        }

        $this->info("   Analyzing {$unanalyzed->count()} articles...");
        $progressBar = $this->output->createProgressBar($unanalyzed->count());
        $progressBar->start();

        $analyzed = 0;
        foreach ($unanalyzed as $article) {
            if ($this->analyzer->analyzeArticle($article)) {
                $analyzed++;
            }
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        $run->update(['articles_analyzed' => $analyzed]);

        $this->info("   ✓ Analyzed {$analyzed} articles");
    }

    /**
     * Display curation summary.
     */
    private function displaySummary(CurationRun $run): void
    {
        $this->newLine();
        $this->table(
            ['Metric', 'Value'],
            [
                ['Articles Fetched', $run->articles_fetched],
                ['Articles Analyzed', $run->articles_analyzed],
                ['Topics Processed', count($run->topics_processed ?? [])],
                ['Duration', $run->started_at->diffForHumans($run->completed_at, true)],
                ['Status', ucfirst($run->status)],
            ]
        );
    }
}
