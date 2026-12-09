<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.31. Non-secret CMS configuration only.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key_name', 191);
            $table->text('value')->nullable();
            $table->string('value_type', 32)->default('string');
            $table->string('group_name', 64)->nullable();
            $table->string('description', 255)->nullable();
            $table->boolean('is_public')->default(false);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->datetimes();

            $table->unique('key_name', 'uq_settings_key_name');
            $table->index('group_name', 'idx_settings_group_name');
            $table->foreign('updated_by', 'fk_settings_updated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
