<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.10.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->string('slug', 191);
            $table->string('sku', 191)->nullable();
            $table->string('excerpt', 500)->nullable();
            $table->longText('description')->nullable();
            $table->unsignedBigInteger('featured_media_id')->nullable();
            $table->string('status', 32)->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->datetimes();
            $table->softDeletesDatetime();

            $table->unique('slug', 'uq_products_slug');
            $table->unique('sku', 'uq_products_sku');
            $table->index(['status', 'published_at'], 'idx_products_status_published_at');
            $table->index('is_featured', 'idx_products_is_featured');
            $table->foreign('featured_media_id', 'fk_products_featured_media_id')->references('id')->on('media')->nullOnDelete();
            $table->foreign('created_by', 'fk_products_created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by', 'fk_products_updated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
