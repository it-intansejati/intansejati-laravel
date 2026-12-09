<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.20. Pure pivot: composite primary key.
     */
    public function up(): void
    {
        Schema::create('article_tag', function (Blueprint $table) {
            $table->unsignedBigInteger('article_id');
            $table->unsignedBigInteger('tag_id');
            $table->datetimes();

            $table->primary(['article_id', 'tag_id']);
            $table->foreign('article_id', 'fk_article_tag_article_id')->references('id')->on('articles')->cascadeOnDelete();
            $table->foreign('tag_id', 'fk_article_tag_tag_id')->references('id')->on('article_tags')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_tag');
    }
};
