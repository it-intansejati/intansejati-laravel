<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.12. Surrogate id + unique pair; media is RESTRICT.
     */
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('media_id');
            $table->string('caption', 500)->nullable();
            $table->string('alt_text', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->datetimes();

            $table->unique(['product_id', 'media_id'], 'uq_product_images_product_id_media_id');
            $table->index(['product_id', 'sort_order'], 'idx_product_images_product_id_sort_order');
            $table->foreign('product_id', 'fk_product_images_product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('media_id', 'fk_product_images_media_id')->references('id')->on('media')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
