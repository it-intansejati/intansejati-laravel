<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.19.
     */
    public function up(): void
    {
        Schema::create('article_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->string('slug', 191);
            $table->datetimes();
            $table->softDeletesDatetime();

            $table->unique('slug', 'uq_article_tags_slug');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_tags');
    }
};
