<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.24. No soft delete; rfq_number is finalised inside the submission transaction.
     */
    public function up(): void
    {
        Schema::create('rfqs', function (Blueprint $table) {
            $table->id();
            $table->string('rfq_number', 32);
            $table->string('company_name', 191);
            $table->string('contact_name', 191);
            $table->string('email', 191);
            $table->string('phone', 50);
            $table->string('country', 191)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 32)->default('new');
            $table->unsignedBigInteger('assigned_user_id')->nullable();
            $table->text('internal_notes')->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->binary('ip_hash', 32, fixed: true)->nullable();
            $table->dateTime('requested_at');
            $table->datetimes();

            $table->unique('rfq_number', 'uq_rfqs_rfq_number');
            $table->index('company_name', 'idx_rfqs_company_name');
            $table->index('email', 'idx_rfqs_email');
            $table->index(['status', 'assigned_user_id'], 'idx_rfqs_status_assigned_user_id');
            $table->index(['status', 'requested_at'], 'idx_rfqs_status_requested_at');
            $table->index(['assigned_user_id', 'requested_at'], 'idx_rfqs_assigned_user_id_requested_at');
            $table->index('ip_hash', 'idx_rfqs_ip_hash');
            $table->foreign('assigned_user_id', 'fk_rfqs_assigned_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rfqs');
    }
};
