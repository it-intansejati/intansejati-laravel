<?php

namespace Tests\Integrity;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Runs against the real MariaDB schema (decision P9).
 *
 * - Only the local database `intansejati_dev` is allowed; anything else fails before a test runs.
 * - Every test runs inside a transaction that is rolled back (DatabaseTransactions); no DDL, no data left behind.
 * - The schema must already be migrated (`php artisan migrate`); these tests never migrate or wipe.
 */
abstract class IntegrityTestCase extends TestCase
{
    use DatabaseTransactions;

    public const ALLOWED_DATABASE = 'intansejati_dev';

    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $config = $app['config'];
        $config->set('database.connections.integrity', array_merge(
            $config->get('database.connections.mysql'),
            ['database' => self::ALLOWED_DATABASE],
        ));
        $config->set('database.default', 'integrity');

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $database = DB::selectOne('SELECT DATABASE() AS name')->name;
        if ($database !== self::ALLOWED_DATABASE) {
            $this->fail("Integrity tests refuse to run on database [{$database}].");
        }

        if (! Schema::hasTable('rfqs')) {
            $this->markTestSkipped('Schema is not migrated on '.self::ALLOWED_DATABASE.'; run `php artisan migrate` first.');
        }
    }
}
