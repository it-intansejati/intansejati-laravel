<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.3. slug is the technical identifier; name is a human label.
     */
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 191);
            $table->string('name', 191);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->datetimes();

            $table->unique('slug', 'uq_permissions_slug');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
