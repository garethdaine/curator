<?php

namespace App\Livewire;

use App\Models\CurationRun;
use App\Models\NewsArticle;
use App\Models\Topic;
use Livewire\Component;

class Dashboard extends Component
{
    public $stats = [];
    
    public function mount()
    {
        $this->loadStats();
    }

    public function loadStats()
    {
        $this->stats = [
            'total_articles' => NewsArticle::count(),
            'analyzed_articles' => NewsArticle::where('is_analyzed', true)->count(),
            'pending_analysis' => NewsArticle::where('is_analyzed', false)->count(),
            'active_topics' => Topic::where('is_active', true)->count(),
            'recent_runs' => CurationRun::latest()->take(5)->get(),
            'latest_articles' => NewsArticle::with(['topics', 'source'])
                ->latest('fetched_at')
                ->take(10)
                ->get(),
            'sentiment_breakdown' => [
                'positive' => NewsArticle::where('sentiment', 'positive')->count(),
                'neutral' => NewsArticle::where('sentiment', 'neutral')->count(),
                'negative' => NewsArticle::where('sentiment', 'negative')->count(),
            ],
        ];
    }

    public function render()
    {
        return view('livewire.dashboard')
            ->layout('layouts.app');
    }
}
