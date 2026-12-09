<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.17. One category per article (P4), category is RESTRICT.
     */
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('article_category_id');
            $table->unsignedBigInteger('author_id')->nullable();
            $table->string('title', 191);
            $table->string('slug', 191);
            $table->string('excerpt', 500)->nullable();
            $table->longText('body');
            $table->unsignedBigInteger('featured_media_id')->nullable();
            $table->string('status', 32)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->datetimes();
            $table->softDeletesDatetime();

            $table->unique('slug', 'uq_articles_slug');
            $table->index(['status', 'published_at'], 'idx_articles_status_published_at');
            $table->foreign('article_category_id', 'fk_articles_article_category_id')->references('id')->on('article_categories')->restrictOnDelete();
            $table->foreign('author_id', 'fk_articles_author_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('featured_media_id', 'fk_articles_featured_media_id')->references('id')->on('media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
