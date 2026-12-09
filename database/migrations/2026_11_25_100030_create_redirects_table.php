<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Spec 23 §4.30. Uniqueness via SHA-256 of the normalised old_url (P1).
     */
    public function up(): void
    {
        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('old_url', 2048);
            $table->binary('old_url_hash', 32, fixed: true);
            $table->string('new_url', 2048)->nullable();
            $table->string('method', 16)->default('GET');
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('hit_count')->default(0);
            $table->datetimes();

            $table->unique(['old_url_hash', 'method'], 'uq_redirects_old_url_hash_method');
            $table->index('is_active', 'idx_redirects_is_active');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                'ALTER TABLE redirects ADD CONSTRAINT chk_redirects_status_target CHECK ('
                .'(status_code IN (301, 302) AND new_url IS NOT NULL) OR (status_code = 410 AND new_url IS NULL))'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');
    }
};
