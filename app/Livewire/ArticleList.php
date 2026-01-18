<?php

namespace App\Livewire;

use App\Models\NewsArticle;
use App\Models\Topic;
use Livewire\Component;
use Livewire\WithPagination;

class ArticleList extends Component
{
    use WithPagination;

    public $search = '';
    public $topicFilter = '';
    public $sentimentFilter = '';
    public $analyzedFilter = '';
    public $perPage = 20;

    protected $queryString = [
        'search' => ['except' => ''],
        'topicFilter' => ['except' => ''],
        'sentimentFilter' => ['except' => ''],
        'analyzedFilter' => ['except' => ''],
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingTopicFilter()
    {
        $this->resetPage();
    }

    public function updatingSentimentFilter()
    {
        $this->resetPage();
    }

    public function updatingAnalyzedFilter()
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = NewsArticle::with(['topics', 'source'])
            ->latest('fetched_at');

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('title', 'like', "%{$this->search}%")
                  ->orWhere('description', 'like', "%{$this->search}%");
            });
        }

        if ($this->topicFilter) {
            $query->whereHas('topics', function ($q) {
                $q->where('slug', $this->topicFilter);
            });
        }

        if ($this->sentimentFilter) {
            $query->where('sentiment', $this->sentimentFilter);
        }

        if ($this->analyzedFilter !== '') {
            $query->where('is_analyzed', $this->analyzedFilter === '1');
        }

        return view('livewire.article-list', [
            'articles' => $query->paginate($this->perPage),
            'topics' => Topic::where('is_active', true)->get(),
        ])->layout('layouts.app');
    }
}
