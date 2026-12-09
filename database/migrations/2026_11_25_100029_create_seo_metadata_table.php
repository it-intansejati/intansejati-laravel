<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.29. Polymorphic target has no physical FK; canonical_url is never indexed.
     */
    public function up(): void
    {
        Schema::create('seo_metadata', function (Blueprint $table) {
            $table->id();
            $table->string('seoable_type', 191);
            $table->unsignedBigInteger('seoable_id');
            $table->string('meta_title', 191)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->string('canonical_url', 2048)->nullable();
            $table->string('og_title', 191)->nullable();
            $table->string('og_description', 500)->nullable();
            $table->unsignedBigInteger('og_image_id')->nullable();
            $table->string('robots', 64)->nullable();
            $table->datetimes();

            $table->unique(['seoable_type', 'seoable_id'], 'uq_seo_metadata_seoable_type_seoable_id');
            $table->foreign('og_image_id', 'fk_seo_metadata_og_image_id')->references('id')->on('media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_metadata');
    }
};
