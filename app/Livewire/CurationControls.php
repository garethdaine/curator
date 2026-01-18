<?php

namespace App\Livewire;

use App\Jobs\CurateNewsJob;
use App\Models\Topic;
use Livewire\Component;

class CurationControls extends Component
{
    public $selectedTopics = [];
    public $dateRange = 'last_7_days';
    public $analyzeAfter = true;
    public $customDateFrom = '';
    public $customDateTo = '';

    public function startCuration()
    {
        $dateRange = $this->getDateRangeArray();

        CurateNewsJob::dispatch(
            topicSlugs: $this->selectedTopics,
            dateRange: $dateRange,
            analyzeAfter: $this->analyzeAfter
        );

        session()->flash('message', 'News curation job queued successfully!');
        
        $this->dispatch('curation-started');
    }

    private function getDateRangeArray(): array
    {
        if ($this->dateRange === 'custom' && $this->customDateFrom && $this->customDateTo) {
            return [
                'from' => $this->customDateFrom,
                'to' => $this->customDateTo,
            ];
        }

        $formats = config('news-curator.date_range.formats', []);
        return $formats[$this->dateRange] ?? ['days' => 7];
    }

    public function render()
    {
        return view('livewire.curation-controls', [
            'topics' => Topic::where('is_active', true)->get(),
        ]);
    }
}
