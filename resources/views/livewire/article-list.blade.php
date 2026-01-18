<div>
    <div class="px-4 sm:px-0 mb-6">
        <h2 class="text-2xl font-bold text-gray-900">Articles</h2>
    </div>

    <!-- Filters -->
    <div class="bg-white shadow rounded-lg p-4 mb-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search articles..." class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Topic</label>
                <select wire:model.live="topicFilter" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                    <option value="">All Topics</option>
                    @foreach($topics as $topic)
                        <option value="{{ $topic->slug }}">{{ $topic->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Sentiment</label>
                <select wire:model.live="sentimentFilter" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                    <option value="">All Sentiments</option>
                    <option value="positive">Positive</option>
                    <option value="neutral">Neutral</option>
                    <option value="negative">Negative</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Analysis</label>
                <select wire:model.live="analyzedFilter" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
                    <option value="">All Articles</option>
                    <option value="1">Analyzed Only</option>
                    <option value="0">Not Analyzed</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Articles List -->
    <div class="bg-white shadow overflow-hidden sm:rounded-md">
        <ul class="divide-y divide-gray-200">
            @forelse($articles as $article)
                <li>
                    <div class="px-4 py-4 sm:px-6 hover:bg-gray-50">
                        <div class="flex items-center justify-between">
                            <div class="flex-1 min-w-0">
                                <a href="{{ $article->url }}" target="_blank" class="text-sm font-medium text-indigo-600 hover:text-indigo-900">
                                    {{ $article->title }}
                                </a>
                                @if($article->description)
                                    <p class="mt-2 text-sm text-gray-700">
                                        {{ Str::limit($article->description, 200) }}
                                    </p>
                                @endif
                                
                                <!-- Metadata -->
                                <div class="mt-2 flex items-center text-xs text-gray-500 space-x-4">
                                    <span>{{ $article->source?->name ?? 'Unknown' }}</span>
                                    <span>{{ $article->fetched_at->format('M d, Y') }}</span>
                                    @if($article->topics->isNotEmpty())
                                        <span>📁 {{ $article->topics->pluck('name')->join(', ') }}</span>
                                    @endif
                                </div>

                                <!-- AI Analysis Info -->
                                @if($article->is_analyzed)
                                    <div class="mt-3 flex items-center space-x-4">
                                        @if($article->sentiment)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                                @if($article->sentiment === 'positive') bg-green-100 text-green-800
                                                @elseif($article->sentiment === 'negative') bg-red-100 text-red-800
                                                @else bg-gray-100 text-gray-800
                                                @endif">
                                                @if($article->sentiment === 'positive') 😊
                                                @elseif($article->sentiment === 'negative') 😟
                                                @else 😐
                                                @endif
                                                {{ ucfirst($article->sentiment) }}
                                            </span>
                                        @endif

                                        @if($article->bias_rating)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                ⚖️ {{ ucfirst($article->bias_rating) }}
                                            </span>
                                        @endif

                                        @if($article->factual_score)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                                ✓ Factual: {{ $article->factual_score }}/100
                                            </span>
                                        @endif
                                    </div>

                                    @if($article->summary)
                                        <div class="mt-3 p-3 bg-gray-50 rounded-md">
                                            <p class="text-sm text-gray-700"><strong>AI Summary:</strong> {{ $article->summary }}</p>
                                        </div>
                                    @endif

                                    @if($article->key_points && count($article->key_points) > 0)
                                        <div class="mt-2">
                                            <p class="text-xs font-medium text-gray-700 mb-1">Key Points:</p>
                                            <ul class="text-xs text-gray-600 space-y-1 pl-4">
                                                @foreach($article->key_points as $point)
                                                    <li>• {{ $point }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                @else
                                    <span class="mt-3 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                        ⏳ Pending Analysis
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </li>
            @empty
                <li class="px-4 py-12 text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">No articles found</h3>
                    <p class="mt-1 text-sm text-gray-500">Try adjusting your filters or run a curation job.</p>
                </li>
            @endforelse
        </ul>
    </div>

    <!-- Pagination -->
    <div class="mt-6">
        {{ $articles->links() }}
    </div>
</div>
