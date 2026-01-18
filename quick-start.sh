#!/bin/bash

# News Curator - Quick Start Script
# This script helps you test the news curation service

echo "🗞️  News Curator - Quick Start"
echo "════════════════════════════════════════════════════════════════"
echo ""

# Check if we're in the right directory
if [ ! -f "artisan" ]; then
    echo "❌ Error: Please run this script from the news-curator directory"
    exit 1
fi

echo "📋 Available options:"
echo "  1. Fetch today's news (no AI analysis)"
echo "  2. Fetch today's news with AI analysis"
echo "  3. Fetch last 7 days (no AI analysis)"
echo "  4. Fetch last 7 days with AI analysis"
echo "  5. View latest articles"
echo "  6. Custom options"
echo ""
read -p "Select an option (1-6): " option

case $option in
    1)
        echo ""
        echo "📰 Fetching today's news..."
        php artisan news:curate --date-range=today
        ;;
    2)
        echo ""
        echo "📰 Fetching and analyzing today's news..."
        php artisan news:curate --date-range=today --analyze
        ;;
    3)
        echo ""
        echo "📰 Fetching last 7 days of news..."
        php artisan news:curate --date-range=last_7_days
        ;;
    4)
        echo ""
        echo "📰 Fetching and analyzing last 7 days of news..."
        php artisan news:curate --date-range=last_7_days --analyze
        ;;
    5)
        echo ""
        echo "👀 Viewing latest articles..."
        php artisan news:view --limit=5
        ;;
    6)
        echo ""
        echo "Available commands:"
        echo "  php artisan news:curate --help"
        echo "  php artisan news:view --help"
        ;;
    *)
        echo "Invalid option"
        exit 1
        ;;
esac

echo ""
echo "✅ Done!"
echo ""
echo "💡 Tips:"
echo "  - View more articles: php artisan news:view --limit=20"
echo "  - Filter by topic: php artisan news:view --topic=ai"
echo "  - Run with AI analysis: php artisan news:curate --analyze"
echo "  - Schedule daily runs: php artisan schedule:work"
