<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.16. Pure pivot with metadata: composite primary key; media is RESTRICT.
     */
    public function up(): void
    {
        Schema::create('manufacturing_item_media', function (Blueprint $table) {
            $table->unsignedBigInteger('manufacturing_item_id');
            $table->unsignedBigInteger('media_id');
            $table->string('caption', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->datetimes();

            $table->primary(['manufacturing_item_id', 'media_id']);
            $table->index(['manufacturing_item_id', 'sort_order'], 'idx_manufacturing_item_media_manufacturing_item_id_sort_order');
            $table->foreign('manufacturing_item_id', 'fk_manufacturing_item_media_manufacturing_item_id')->references('id')->on('manufacturing_items')->cascadeOnDelete();
            $table->foreign('media_id', 'fk_manufacturing_item_media_media_id')->references('id')->on('media')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manufacturing_item_media');
    }
};
