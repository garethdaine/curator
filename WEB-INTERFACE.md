# News Curator - Web Interface Guide

## ✅ What's Installed

✅ Laravel Horizon - Queue management dashboard
✅ Livewire 3 - Reactive components
✅ Queue Jobs - Background processing
✅ Tailwind CSS - Styling (via Vite)

## 🚀 Quick Start

### 1. Start Redis (Required for Horizon)
```bash
redis-server
```

### 2. Start Horizon (Queue Worker)
```bash
cd /Users/garethdaine/Code/news-curator
php artisan horizon
```

### 3. Start Development Server
```bash
php artisan serve
```

### 4. Access the Interface
- **Dashboard**: http://localhost:8000
- **Articles**: http://localhost:8000/articles
- **Horizon**: http://localhost:8000/horizon

## 📋 Features

### Dashboard (/)
- 📊 Statistics overview (total articles, analyzed, pending, topics)
- 🎮 Curation controls (start jobs from UI)
- 📰 Latest articles preview
- 😊 Sentiment breakdown
- 📈 Recent curation runs

### Articles Page (/articles)
- 🔍 Real-time search
- 🏷️ Filter by topic, sentiment, analysis status
- 📄 Paginated list with full details
- 🤖 AI analysis results (sentiment, bias, factual score)
- 📝 Summaries and key points

### Horizon (/horizon)
- 👀 Monitor queued jobs
- 📊 Job success/failure rates
- ⏱️ Job processing times
- 🔄 Retry failed jobs
- 📈 Throughput metrics

## 🎯 Using the Interface

### Starting a Curation Job

1. Go to Dashboard (/)
2. In "Start News Curation" section:
   - Select topics (or leave empty for all)
   - Choose date range
   - Check "Analyze articles with AI" if desired
   - Click "Queue Curation Job"

3. Monitor progress in Horizon (/horizon)

### Viewing Articles

1. Go to Articles (/articles)
2. Use filters:
   - Search by title/description
   - Filter by topic
   - Filter by sentiment
   - Show only analyzed/unanalyzed

3. Click article titles to open source

### How Jobs Work

**CurateNewsJob**:
- Fetches articles from Google News
- Uses proxy rotation
- Saves to database
- Optionally queues analysis jobs

**AnalyzeArticleJob**:
- Analyzes individual articles with AI
- Extracts sentiment, bias, facts
- Generates summaries and key points
- Updates article records

## ⚙️ Configuration

### Horizon Configuration

Edit `config/horizon.php` to customize:
- Queue workers
- Memory limits
- Timeouts
- Auto-scaling

### Queue Configuration

Queues are configured in `config/horizon.php`:
- **default**: General jobs
- **high**: Priority jobs (if needed)

## 🔧 Troubleshooting

### Jobs Not Processing
```bash
# Check if Horizon is running
php artisan horizon:status

# Restart Horizon
php artisan horizon:terminate
php artisan horizon
```

### Redis Connection Issues
```bash
# Check Redis is running
redis-cli ping
# Should return: PONG

# If not running:
redis-server
```

### Livewire Not Updating
```bash
# Clear cache
php artisan view:clear
php artisan livewire:discover
```

### Styles Not Loading
```bash
# Build assets
npm install
npm run dev
# Or for production:
npm run build
```

## 📦 What Was Created

### Jobs
- `app/Jobs/CurateNewsJob.php` - Main curation job
- `app/Jobs/AnalyzeArticleJob.php` - Article analysis job

### Livewire Components
- `app/Livewire/Dashboard.php` - Dashboard component
- `app/Livewire/ArticleList.php` - Article listing with filters
- `app/Livewire/CurationControls.php` - Job control panel

### Views
- `resources/views/layouts/app.blade.php` - Main layout
- `resources/views/livewire/dashboard.blade.php` - Dashboard view
- `resources/views/livewire/article-list.blade.php` - Article list view
- `resources/views/livewire/curation-controls.blade.php` - Controls view

### Routes
- `/` - Dashboard
- `/articles` - Article list
- `/horizon` - Queue management

## 🎨 Customization

### Change Theme Colors

Edit Tailwind config or use different color classes in Blade files.
Current theme uses `indigo` as primary color.

### Add More Stats

Edit `app/Livewire/Dashboard.php`:
```php
$this->stats['your_stat'] = YourModel::count();
```

### Add More Filters

Edit `app/Livewire/ArticleList.php`:
```php
public $yourFilter = '';

// In render():
if ($this->yourFilter) {
    $query->where('field', $this->yourFilter);
}
```

## 🚀 Production Deployment

### 1. Build Assets
```bash
npm run build
```

### 2. Configure Supervisor for Horizon
```ini
[program:news-curator-horizon]
process_name=%(program_name)s
command=php /path/to/news-curator/artisan horizon
autostart=true
autorestart=true
user=your-user
redirect_stderr=true
stdout_logfile=/path/to/news-curator/storage/logs/horizon.log
stopwaitsecs=3600
```

### 3. Configure Queue
```bash
# Install supervisor
sudo apt-get install supervisor

# Copy config
sudo cp horizon.conf /etc/supervisor/conf.d/

# Start
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start news-curator-horizon
```

## 📊 Next Steps

### Potential Enhancements
- [ ] User authentication
- [ ] Export articles to CSV/PDF
- [ ] Email notifications
- [ ] Scheduled curation (UI for cron)
- [ ] Topic management UI
- [ ] Source reliability editing
- [ ] Bookmark favorite articles
- [ ] Search filters persistence
- [ ] Dark mode toggle
- [ ] Mobile responsive optimization

## 💡 Tips

1. **Always run Horizon** before queuing jobs
2. **Monitor Horizon** dashboard to see job progress
3. **Use filters** in articles page for better navigation
4. **Check logs** if jobs fail: `storage/logs/laravel.log`
5. **Queue analysis separately** for better performance (uncheck in UI)

## 🎉 You're Ready!

Start Horizon and visit http://localhost:8000 to begin!
