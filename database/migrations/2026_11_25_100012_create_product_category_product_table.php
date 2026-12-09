<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.11. Pure pivot: composite primary key.
     */
    public function up(): void
    {
        Schema::create('product_category_product', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('category_id');
            $table->datetimes();

            $table->primary(['product_id', 'category_id']);
            $table->foreign('product_id', 'fk_product_category_product_product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('category_id', 'fk_product_category_product_category_id')->references('id')->on('product_categories')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_category_product');
    }
};
