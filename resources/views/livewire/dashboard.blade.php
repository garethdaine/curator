<div>
    <div class="px-4 sm:px-0">
        <h2 class="text-2xl font-bold text-gray-900 mb-6">Dashboard</h2>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-8">
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                        </svg>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Total Articles</dt>
                            <dd class="text-3xl font-semibold text-gray-900">{{ number_format($stats['total_articles']) }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="h-6 w-6 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Analyzed</dt>
                            <dd class="text-3xl font-semibold text-gray-900">{{ number_format($stats['analyzed_articles']) }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="h-6 w-6 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Pending Analysis</dt>
                            <dd class="text-3xl font-semibold text-gray-900">{{ number_format($stats['pending_analysis']) }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="h-6 w-6 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                        </svg>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">Active Topics</dt>
                            <dd class="text-3xl font-semibold text-gray-900">{{ $stats['active_topics'] }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Curation Controls -->
    <div class="mb-8">
        <livewire:curation-controls />
    </div>

    <!-- Two Column Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Articles -->
        <div class="bg-white shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Latest Articles</h3>
                <div class="space-y-4">
                    @forelse($stats['latest_articles'] as $article)
                        <div class="border-l-4 border-indigo-500 pl-4">
                            <a href="{{ $article->url }}" target="_blank" class="text-sm font-medium text-gray-900 hover:text-indigo-600">
                                {{ $article->title }}
                            </a>
                            <p class="text-xs text-gray-500 mt-1">
                                {{ $article->source?->name }} • {{ $article->fetched_at->diffForHumans() }}
                            </p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No articles yet. Start a curation run!</p>
                    @endforelse
                </div>
                <div class="mt-4">
                    <a href="/articles" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                        View all articles →
                    </a>
                </div>
            </div>
        </div>

        <!-- Recent Runs & Sentiment -->
        <div class="space-y-6">
            <!-- Sentiment Breakdown -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Sentiment Analysis</h3>
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">😊 Positive</span>
                            <span class="text-sm font-semibold text-green-600">{{ $stats['sentiment_breakdown']['positive'] }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">😐 Neutral</span>
                            <span class="text-sm font-semibold text-gray-600">{{ $stats['sentiment_breakdown']['neutral'] }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">😟 Negative</span>
                            <span class="text-sm font-semibold text-red-600">{{ $stats['sentiment_breakdown']['negative'] }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Runs -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Recent Curation Runs</h3>
                    <div class="space-y-3">
                        @forelse($stats['recent_runs'] as $run)
                            <div class="flex items-center justify-between">
                                <div>
                                    <span class="text-sm text-gray-900">{{ $run->articles_fetched }} articles</span>
                                    <p class="text-xs text-gray-500">{{ $run->started_at->format('M d, Y H:i') }}</p>
                                </div>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                    @if($run->status === 'completed') bg-green-100 text-green-800
                                    @elseif($run->status === 'failed') bg-red-100 text-red-800
                                    @else bg-yellow-100 text-yellow-800
                                    @endif">
                                    {{ ucfirst($run->status) }}
                                </span>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">No curation runs yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
