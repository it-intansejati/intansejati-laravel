<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.15.
     */
    public function up(): void
    {
        Schema::create('manufacturing_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('section_id');
            $table->string('title', 191);
            $table->string('slug', 191);
            $table->text('description')->nullable();
            $table->string('status', 32)->default('draft');
            $table->unsignedInteger('sort_order')->default(0);
            $table->datetimes();
            $table->softDeletesDatetime();

            $table->unique('slug', 'uq_manufacturing_items_slug');
            $table->index(['section_id', 'sort_order'], 'idx_manufacturing_items_section_id_sort_order');
            $table->index('status', 'idx_manufacturing_items_status');
            $table->foreign('section_id', 'fk_manufacturing_items_section_id')->references('id')->on('manufacturing_sections')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manufacturing_items');
    }
};
