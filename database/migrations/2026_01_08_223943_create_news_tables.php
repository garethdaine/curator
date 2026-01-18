<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Topics table - configurable news topics
        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->json('keywords')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // News sources table
        Schema::create('news_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('domain')->unique();
            $table->string('type')->default('web');
            $table->integer('reliability_score')->nullable();
            $table->string('political_lean')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // News articles table
        Schema::create('news_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->nullable()->constrained('news_sources')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->longText('content')->nullable();
            $table->string('url')->unique();
            $table->string('image_url')->nullable();
            $table->string('author')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('fetched_at');
            
            // AI-analyzed fields
            $table->text('summary')->nullable();
            $table->json('quotes')->nullable();
            $table->json('key_points')->nullable();
            $table->json('entities')->nullable();
            
            // Sentiment and bias analysis
            $table->string('sentiment')->nullable();
            $table->decimal('sentiment_score', 5, 2)->nullable();
            $table->string('bias_rating')->nullable();
            $table->decimal('bias_score', 5, 2)->nullable();
            $table->integer('factual_score')->nullable();
            $table->json('fact_check_notes')->nullable();
            
            // Metadata
            $table->string('language')->default('en');
            $table->json('tags')->nullable();
            $table->boolean('is_analyzed')->default(false);
            $table->timestamp('analyzed_at')->nullable();
            
            $table->timestamps();
            $table->index('published_at');
            $table->index('fetched_at');
            $table->index('sentiment');
            $table->index('bias_rating');
        });

        // Article-Topic pivot table
        Schema::create('article_topic', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('news_articles')->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained('topics')->cascadeOnDelete();
            $table->decimal('relevance_score', 5, 2)->default(1.0);
            $table->timestamps();
            
            $table->unique(['article_id', 'topic_id']);
        });

        // Curation runs table
        Schema::create('curation_runs', function (Blueprint $table) {
            $table->id();
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->string('status')->default('running');
            $table->integer('articles_fetched')->default(0);
            $table->integer('articles_analyzed')->default(0);
            $table->json('topics_processed')->nullable();
            $table->text('error_message')->nullable();
            $table->json('stats')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('article_topic');
        Schema::dropIfExists('curation_runs');
        Schema::dropIfExists('news_articles');
        Schema::dropIfExists('news_sources');
        Schema::dropIfExists('topics');
    }
};
