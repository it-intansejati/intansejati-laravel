<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.26. rfq_id is RESTRICT (locked decision 17:90). disk_path is never indexed.
     */
    public function up(): void
    {
        Schema::create('rfq_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('rfq_id');
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->string('original_name', 255);
            $table->string('stored_name', 255);
            $table->string('disk_path', 2048);
            $table->string('mime_type', 191);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('checksum', 128)->nullable();
            $table->string('purge_status', 32)->default('retained');
            $table->dateTime('purge_attempted_at')->nullable();
            $table->datetimes();

            $table->unique('stored_name', 'uq_rfq_attachments_stored_name');
            $table->index('purge_status', 'idx_rfq_attachments_purge_status');
            $table->foreign('rfq_id', 'fk_rfq_attachments_rfq_id')->references('id')->on('rfqs')->restrictOnDelete();
            $table->foreign('uploaded_by', 'fk_rfq_attachments_uploaded_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rfq_attachments');
    }
};
