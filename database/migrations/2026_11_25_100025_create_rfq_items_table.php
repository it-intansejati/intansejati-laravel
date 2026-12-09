<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.25. rfq_id is RESTRICT (locked decision 17:89).
     */
    public function up(): void
    {
        Schema::create('rfq_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('rfq_id');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('product_name', 191);
            $table->string('product_sku', 191)->nullable();
            $table->decimal('quantity', 18, 3);
            $table->string('unit', 50)->nullable();
            $table->json('specifications_snapshot')->nullable();
            $table->date('target_date')->nullable();
            $table->datetimes();

            $table->foreign('rfq_id', 'fk_rfq_items_rfq_id')->references('id')->on('rfqs')->restrictOnDelete();
            $table->foreign('product_id', 'fk_rfq_items_product_id')->references('id')->on('products')->nullOnDelete();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE rfq_items ADD CONSTRAINT chk_rfq_items_quantity_positive CHECK (quantity > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rfq_items');
    }
};
