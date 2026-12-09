<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.23. No soft delete; path is never indexed.
     */
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('disk', 32)->default('public');
            $table->string('path', 2048);
            $table->string('original_name', 255);
            $table->string('stored_name', 255);
            $table->string('mime_type', 191);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('checksum', 128)->nullable();
            $table->string('alt_text', 255)->nullable();
            $table->string('caption', 500)->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->datetimes();

            $table->unique('stored_name', 'uq_media_stored_name');
            $table->index('mime_type', 'idx_media_mime_type');
            $table->index('checksum', 'idx_media_checksum');
            $table->foreign('uploaded_by', 'fk_media_uploaded_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
