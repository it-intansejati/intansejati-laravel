<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.32. Append-only general audit; subject is polymorphic without a physical FK.
     */
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('causer_id')->nullable();
            $table->string('subject_type', 191)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('action', 64);
            $table->string('description', 500)->nullable();
            $table->json('properties')->nullable();
            $table->string('ip_address_masked', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->dateTime('created_at');

            $table->index(['subject_type', 'subject_id'], 'idx_activity_logs_subject_type_subject_id');
            $table->index('action', 'idx_activity_logs_action');
            $table->index('created_at', 'idx_activity_logs_created_at');
            $table->foreign('causer_id', 'fk_activity_logs_causer_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
