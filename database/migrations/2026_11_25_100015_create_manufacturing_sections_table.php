<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.14.
     */
    public function up(): void
    {
        Schema::create('manufacturing_sections', function (Blueprint $table) {
            $table->id();
            $table->string('title', 191);
            $table->string('slug', 191);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('featured_media_id')->nullable();
            $table->string('status', 32)->default('draft');
            $table->unsignedInteger('sort_order')->default(0);
            $table->datetimes();
            $table->softDeletesDatetime();

            $table->unique('slug', 'uq_manufacturing_sections_slug');
            $table->index(['status', 'sort_order'], 'idx_manufacturing_sections_status_sort_order');
            $table->foreign('featured_media_id', 'fk_manufacturing_sections_featured_media_id')->references('id')->on('media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manufacturing_sections');
    }
};
