<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.7. No soft delete (P2).
     */
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->string('slug', 191);
            $table->string('location', 64)->nullable();
            $table->string('status', 32)->default('active');
            $table->datetimes();

            $table->unique('slug', 'uq_menus_slug');
            $table->index('location', 'idx_menus_location');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
