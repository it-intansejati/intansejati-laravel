<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.4. Pure pivot: composite primary key, no surrogate id.
     */
    public function up(): void
    {
        Schema::create('role_user', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('user_id');
            $table->datetimes();

            $table->primary(['role_id', 'user_id']);
            $table->foreign('role_id', 'fk_role_user_role_id')->references('id')->on('roles')->cascadeOnDelete();
            $table->foreign('user_id', 'fk_role_user_user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_user');
    }
};
