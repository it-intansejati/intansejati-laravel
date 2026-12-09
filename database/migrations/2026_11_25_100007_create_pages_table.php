<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.6.
     */
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title', 191);
            $table->string('slug', 191);
            $table->string('excerpt', 500)->nullable();
            $table->longText('body')->nullable();
            $table->string('template', 64)->default('default');
            $table->string('status', 32)->default('draft');
            $table->unsignedBigInteger('featured_media_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->datetimes();
            $table->softDeletesDatetime();

            $table->unique('slug', 'uq_pages_slug');
            $table->index(['status', 'published_at'], 'idx_pages_status_published_at');
            $table->foreign('featured_media_id', 'fk_pages_featured_media_id')->references('id')->on('media')->nullOnDelete();
            $table->foreign('created_by', 'fk_pages_created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by', 'fk_pages_updated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
