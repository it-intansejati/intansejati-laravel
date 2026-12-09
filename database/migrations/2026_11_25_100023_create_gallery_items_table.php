<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.22. Surrogate id + unique pair; media is RESTRICT.
     */
    public function up(): void
    {
        Schema::create('gallery_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('gallery_id');
            $table->unsignedBigInteger('media_id');
            $table->string('caption', 500)->nullable();
            $table->string('alt_text', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->datetimes();

            $table->unique(['gallery_id', 'media_id'], 'uq_gallery_items_gallery_id_media_id');
            $table->index(['gallery_id', 'sort_order'], 'idx_gallery_items_gallery_id_sort_order');
            $table->foreign('gallery_id', 'fk_gallery_items_gallery_id')->references('id')->on('galleries')->cascadeOnDelete();
            $table->foreign('media_id', 'fk_gallery_items_media_id')->references('id')->on('media')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_items');
    }
};
