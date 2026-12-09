<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.27. Append-only; rfq_id is RESTRICT (locked decision 17:91).
     */
    public function up(): void
    {
        Schema::create('rfq_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('rfq_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('activity_type', 64);
            $table->string('old_value', 255)->nullable();
            $table->string('new_value', 255)->nullable();
            $table->text('note')->nullable();
            $table->dateTime('created_at');

            $table->index(['rfq_id', 'created_at'], 'idx_rfq_activities_rfq_id_created_at');
            $table->index('activity_type', 'idx_rfq_activities_activity_type');
            $table->foreign('rfq_id', 'fk_rfq_activities_rfq_id')->references('id')->on('rfqs')->restrictOnDelete();
            $table->foreign('user_id', 'fk_rfq_activities_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rfq_activities');
    }
};
