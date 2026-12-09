<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.9.
     */
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name', 191);
            $table->string('slug', 191);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('featured_media_id')->nullable();
            $table->string('status', 32)->default('draft');
            $table->unsignedInteger('sort_order')->default(0);
            $table->datetimes();
            $table->softDeletesDatetime();

            $table->unique('slug', 'uq_product_categories_slug');
            $table->index(['status', 'sort_order'], 'idx_product_categories_status_sort_order');
            $table->foreign('parent_id', 'fk_product_categories_parent_id')->references('id')->on('product_categories')->nullOnDelete();
            $table->foreign('featured_media_id', 'fk_product_categories_featured_media_id')->references('id')->on('media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_categories');
    }
};
