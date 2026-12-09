<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.5. Pure pivot: composite primary key, no surrogate id.
     */
    public function up(): void
    {
        Schema::create('permission_role', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->datetimes();

            $table->primary(['permission_id', 'role_id']);
            $table->foreign('permission_id', 'fk_permission_role_permission_id')->references('id')->on('permissions')->cascadeOnDelete();
            $table->foreign('role_id', 'fk_permission_role_role_id')->references('id')->on('roles')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
    }
};
