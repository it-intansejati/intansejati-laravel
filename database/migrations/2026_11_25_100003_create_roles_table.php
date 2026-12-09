<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.2.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->string('slug', 191);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->datetimes();

            $table->unique('name', 'uq_roles_name');
            $table->unique('slug', 'uq_roles_slug');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
