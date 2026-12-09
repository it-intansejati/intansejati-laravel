<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.8. No soft delete (P2). url is never indexed.
     */
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('menu_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('label', 191);
            $table->string('url', 2048)->nullable();
            $table->string('route_name', 191)->nullable();
            $table->unsignedBigInteger('page_id')->nullable();
            $table->string('target', 32)->default('_self');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->datetimes();

            $table->index(['menu_id', 'sort_order'], 'idx_menu_items_menu_id_sort_order');
            $table->foreign('menu_id', 'fk_menu_items_menu_id')->references('id')->on('menus')->cascadeOnDelete();
            $table->foreign('parent_id', 'fk_menu_items_parent_id')->references('id')->on('menu_items')->nullOnDelete();
            $table->foreign('page_id', 'fk_menu_items_page_id')->references('id')->on('pages')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
