# News Curator Service

A Laravel-based news curation service that automatically fetches, analyzes, and curates news articles from various sources using proxies and AI analysis.

## Features

- 🔍 **Automated News Fetching**: Searches Google News for configurable topics using rotating proxies
- 🤖 **AI Analysis**: Comprehensive article analysis including:
  - Sentiment analysis
  - Bias detection
  - Fact-checking notes
  - Key points extraction
  - Entity recognition
  - Article summaries
- 🌐 **Proxy Support**: Integrated with PacketStream proxy service to avoid rate limiting
- 📊 **Structured Storage**: All articles stored in database with rich metadata
- ⏰ **Scheduled Execution**: Automated daily curation runs
- 🎯 **Configurable Topics**: Easy configuration of news topics and keywords
- 📈 **Multiple AI Providers**: Support for Grok, DeepSeek, and OpenAI

## Installation

### Prerequisites

- PHP 8.2+
- Composer
- SQLite (or other database)
- PacketStream proxy account (optional but recommended)
- AI API keys (Grok, DeepSeek, or OpenAI)

### Setup

1. The project is already set up at `/Users/garethdaine/Code/news-curator`

2. Install dependencies (if needed):
```bash
composer install
```

3. Configure environment:
The `.env` file is already configured with your credentials. Key settings:

```env
# AI Provider (deepseek, grok, or openai)
NEWS_AI_PROVIDER=deepseek

# Proxy Settings
NEWS_PROXY_ENABLED=true
PROXY_DRIVER=packetstream

# Curation Schedule
NEWS_CURATION_FREQUENCY=daily
NEWS_CURATION_TIME=06:00
```

4. Migrations are already run ✓

## Usage

### Manual Curation

Run news curation manually:

```bash
# Basic curation (fetch only)
php artisan news:curate

# Curation with AI analysis
php artisan news:curate --analyze

# Specific topics only
php artisan news:curate --topic=ai --topic=coding

# Custom date range
php artisan news:curate --from=2026-01-01 --to=2026-01-08

# Date range presets
php artisan news:curate --date-range=today
php artisan news:curate --date-range=last_7_days
php artisan news:curate --date-range=last_30_days

# Specify AI provider
php artisan news:curate --analyze --ai-provider=grok
```

### Viewing Curated News

View articles directly in the terminal:

```bash
# View latest 10 articles
php artisan news:view

# View more articles
php artisan news:view --limit=20

# Filter by topic
php artisan news:view --topic=ai

# Filter by sentiment
php artisan news:view --sentiment=positive

# Show only analyzed articles
php artisan news:view --analyzed

# Combine filters
php artisan news:view --topic=ai --analyzed --limit=5
```

### Scheduled Execution

The service is configured to run automatically daily at 6:00 AM. To start the scheduler:

```bash
php artisan schedule:work
```

Or set up a cron job:
```bash
* * * * * cd /Users/garethdaine/Code/news-curator && php artisan schedule:run >> /dev/null 2>&1
```

## Configuration

### Topics

Edit `config/news-curator.php` to configure topics:

```php
'topics' => [
    [
        'name' => 'Artificial Intelligence',
        'slug' => 'ai',
        'keywords' => ['AI', 'machine learning', 'deep learning', 'LLM'],
    ],
    // Add more topics...
],
```

Current configured topics:
- Artificial Intelligence
- Software Development
- Tech Industry
- MCP & Tools

### AI Providers

Configure AI analysis settings in `config/news-curator.php`:

```php
'ai' => [
    'default_provider' => 'deepseek',
    'providers' => [
        'deepseek' => [...],
        'grok' => [...],
        'openai' => [...],
    ],
],
```

### Date Ranges

Configure default date ranges in `config/news-curator.php`

## Database Schema

### Tables

- **topics**: News topics with keywords
- **news_sources**: Source domains and metadata
- **news_articles**: Fetched articles with AI analysis
- **article_topic**: Many-to-many relationship
- **curation_runs**: Execution logs and statistics

### Key Fields in Articles

- `title`, `description`, `content`: Article content
- `summary`: AI-generated summary
- `quotes`: Key quotes extracted
- `key_points`: Main points
- `entities`: People, organizations, technologies mentioned
- `sentiment`: positive/neutral/negative
- `sentiment_score`: -1.0 to +1.0
- `bias_rating`: left/center-left/center/center-right/right
- `bias_score`: -1.0 to +1.0
- `factual_score`: 0-100
- `fact_check_notes`: Claims to verify

## Architecture

### Services

1. **NewsFetcherService** (`app/Services/NewsFetcherService.php`)
   - Handles Google News searches with proxy rotation
   - Builds search queries with date ranges
   - Manages proxy configuration via TradePilot\Proxy package
   - Parses search results using Symfony DomCrawler
   - Deduplicates articles

2. **AIAnalysisService** (`app/Services/AIAnalysisService.php`)
   - Multi-provider support (Grok, DeepSeek, OpenAI)
   - Structured JSON responses
   - Comprehensive analysis including sentiment, bias, facts

### Models

- `Topic`: News topics configuration
- `NewsSource`: Source tracking
- `NewsArticle`: Article storage with analysis
- `CurationRun`: Execution tracking

## Future Enhancements

The service is designed to support these planned features:

- [ ] Multiple news sources (RSS feeds, APIs)
- [ ] Advanced fact-checking with external APIs
- [ ] Political leaning analysis
- [ ] Quote verification with sources
- [ ] Citation tracking
- [ ] Web interface for reviewing articles
- [ ] Export to various formats
- [ ] Email digests
- [ ] Webhook notifications
- [ ] Custom filters and rules
- [ ] Article content extraction from URLs
- [ ] Image analysis
- [ ] Video news support

## Monitoring

### View Curation Runs

```bash
php artisan tinker
```

```php
use App\Models\CurationRun;
$runs = CurationRun::latest()->get();
```

### View Articles

```php
use App\Models\NewsArticle;

// Get recent articles
$articles = NewsArticle::latest('fetched_at')->limit(10)->get();

// Get analyzed articles with positive sentiment
$positive = NewsArticle::where('sentiment', 'positive')
    ->where('is_analyzed', true)
    ->get();

// Get articles by topic
$aiNews = NewsArticle::whereHas('topics', function($query) {
    $query->where('slug', 'ai');
})->get();
```

## Troubleshooting

### Proxy Issues

If you encounter proxy errors:
- Verify PacketStream credentials in `.env`
- Check proxy balance/limits
- Set `NEWS_PROXY_ENABLED=false` to test without proxy

### AI Analysis Issues

If AI analysis fails:
- Verify API keys are correct
- Check API rate limits
- Try different provider: `--ai-provider=deepseek`
- Review logs in `storage/logs/laravel.log`

### Google Parsing Issues

Google may change their HTML structure:
- Check `NewsFetcherService::parseGoogleResults()` for CSS selectors
- Update selectors in `extractArticleData()` method
- Consider adding alternative news sources

## Quick Start

Test the service immediately:

```bash
cd /Users/garethdaine/Code/news-curator

# Fetch news for last 7 days
php artisan news:curate --date-range=last_7_days

# Fetch and analyze with AI
php artisan news:curate --date-range=today --analyze

# View results
php artisan tinker
>>> App\Models\NewsArticle::latest()->first()
```

## License

Proprietary - Gareth Daine

## Support

For issues or questions, contact: gareth@dainemedia.com
