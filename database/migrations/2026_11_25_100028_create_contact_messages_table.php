<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.28.
     */
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->string('email', 191);
            $table->string('phone', 50)->nullable();
            $table->string('subject', 191)->nullable();
            $table->text('message');
            $table->string('status', 32)->default('new');
            $table->unsignedBigInteger('handled_by')->nullable();
            $table->dateTime('handled_at')->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->binary('ip_hash', 32, fixed: true)->nullable();
            $table->datetimes();
            $table->softDeletesDatetime();

            $table->index('email', 'idx_contact_messages_email');
            $table->index(['status', 'created_at'], 'idx_contact_messages_status_created_at');
            $table->index('ip_hash', 'idx_contact_messages_ip_hash');
            $table->foreign('handled_by', 'fk_contact_messages_handled_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
