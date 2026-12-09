<?php

namespace Tests\Integrity;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;

/**
 * Verifies the migrated MariaDB schema against docs/architecture/23-final-database-specification.md.
 */
class SchemaStructureTest extends IntegrityTestCase
{
    /**
     * @var list<string>
     */
    private const DOMAIN_TABLES = [
        'users', 'roles', 'permissions', 'role_user', 'permission_role', 'pages', 'menus', 'menu_items',
        'product_categories', 'products', 'product_category_product', 'product_images', 'product_specifications',
        'manufacturing_sections', 'manufacturing_items', 'manufacturing_item_media', 'articles', 'article_categories',
        'article_tags', 'article_tag', 'galleries', 'gallery_items', 'media', 'rfqs', 'rfq_items', 'rfq_attachments',
        'rfq_activities', 'contact_messages', 'seo_metadata', 'redirects', 'settings', 'activity_logs',
    ];

    /**
     * @var list<string>
     */
    private const FRAMEWORK_TABLES = [
        'migrations', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
    ];

    /**
     * Spec 23 §5: "table.column" => [referenced table, ON DELETE rule].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const FOREIGN_KEYS = [
        'media.uploaded_by' => ['users', 'SET NULL'],
        'role_user.role_id' => ['roles', 'CASCADE'],
        'role_user.user_id' => ['users', 'CASCADE'],
        'permission_role.permission_id' => ['permissions', 'CASCADE'],
        'permission_role.role_id' => ['roles', 'CASCADE'],
        'pages.featured_media_id' => ['media', 'SET NULL'],
        'pages.created_by' => ['users', 'SET NULL'],
        'pages.updated_by' => ['users', 'SET NULL'],
        'menu_items.menu_id' => ['menus', 'CASCADE'],
        'menu_items.parent_id' => ['menu_items', 'SET NULL'],
        'menu_items.page_id' => ['pages', 'SET NULL'],
        'product_categories.parent_id' => ['product_categories', 'SET NULL'],
        'product_categories.featured_media_id' => ['media', 'SET NULL'],
        'products.featured_media_id' => ['media', 'SET NULL'],
        'products.created_by' => ['users', 'SET NULL'],
        'products.updated_by' => ['users', 'SET NULL'],
        'product_category_product.product_id' => ['products', 'CASCADE'],
        'product_category_product.category_id' => ['product_categories', 'CASCADE'],
        'product_images.product_id' => ['products', 'CASCADE'],
        'product_images.media_id' => ['media', 'RESTRICT'],
        'product_specifications.product_id' => ['products', 'CASCADE'],
        'manufacturing_sections.featured_media_id' => ['media', 'SET NULL'],
        'manufacturing_items.section_id' => ['manufacturing_sections', 'CASCADE'],
        'manufacturing_item_media.manufacturing_item_id' => ['manufacturing_items', 'CASCADE'],
        'manufacturing_item_media.media_id' => ['media', 'RESTRICT'],
        'articles.article_category_id' => ['article_categories', 'RESTRICT'],
        'articles.author_id' => ['users', 'SET NULL'],
        'articles.featured_media_id' => ['media', 'SET NULL'],
        'article_tag.article_id' => ['articles', 'CASCADE'],
        'article_tag.tag_id' => ['article_tags', 'CASCADE'],
        'galleries.cover_media_id' => ['media', 'SET NULL'],
        'gallery_items.gallery_id' => ['galleries', 'CASCADE'],
        'gallery_items.media_id' => ['media', 'RESTRICT'],
        'rfqs.assigned_user_id' => ['users', 'SET NULL'],
        'rfq_items.rfq_id' => ['rfqs', 'RESTRICT'],
        'rfq_items.product_id' => ['products', 'SET NULL'],
        'rfq_attachments.rfq_id' => ['rfqs', 'RESTRICT'],
        'rfq_attachments.uploaded_by' => ['users', 'SET NULL'],
        'rfq_activities.rfq_id' => ['rfqs', 'RESTRICT'],
        'rfq_activities.user_id' => ['users', 'SET NULL'],
        'contact_messages.handled_by' => ['users', 'SET NULL'],
        'seo_metadata.og_image_id' => ['media', 'SET NULL'],
        'settings.updated_by' => ['users', 'SET NULL'],
        'activity_logs.causer_id' => ['users', 'SET NULL'],
    ];

    /**
     * Tables with deleted_at (decision P2, spec 23 §6).
     *
     * @var list<string>
     */
    private const SOFT_DELETE_TABLES = [
        'users', 'pages', 'product_categories', 'products', 'manufacturing_sections', 'manufacturing_items',
        'articles', 'article_categories', 'article_tags', 'galleries', 'contact_messages',
    ];

    #[Test]
    public function it_contains_exactly_the_32_domain_tables_plus_framework_tables(): void
    {
        $tables = collect(DB::select('SELECT table_name AS name FROM information_schema.tables WHERE table_schema = DATABASE()'))
            ->pluck('name')->sort()->values()->all();

        $expected = collect([...self::DOMAIN_TABLES, ...self::FRAMEWORK_TABLES])->sort()->values()->all();

        $this->assertCount(32, self::DOMAIN_TABLES);
        $this->assertSame($expected, $tables);
    }

    #[Test]
    public function every_table_uses_innodb_and_unicode_collation(): void
    {
        $nonStandard = DB::select(
            "SELECT table_name AS name, engine, table_collation AS collation FROM information_schema.tables
             WHERE table_schema = DATABASE() AND (engine <> 'InnoDB' OR table_collation <> 'utf8mb4_unicode_ci')"
        );

        $this->assertSame([], $nonStandard);
    }

    #[Test]
    public function foreign_keys_match_the_registry_exactly(): void
    {
        $actual = collect(DB::select(
            'SELECT k.table_name AS tbl, k.column_name AS col, k.referenced_table_name AS ref, k.referenced_column_name AS ref_col,
                    r.delete_rule AS on_delete, r.update_rule AS on_update, k.constraint_name AS name
             FROM information_schema.key_column_usage k
             JOIN information_schema.referential_constraints r
               ON r.constraint_schema = k.constraint_schema AND r.constraint_name = k.constraint_name AND r.table_name = k.table_name
             WHERE k.table_schema = DATABASE() AND k.referenced_table_name IS NOT NULL'
        ));

        $this->assertCount(44, $actual);

        $mapped = $actual->mapWithKeys(fn (object $fk): array => ["{$fk->tbl}.{$fk->col}" => [$fk->ref, $fk->on_delete]])
            ->sortKeys()->all();
        $expected = collect(self::FOREIGN_KEYS)->sortKeys()->all();
        $this->assertSame($expected, $mapped);

        foreach ($actual as $fk) {
            $this->assertSame('id', $fk->ref_col, "{$fk->name} must reference id");
            $this->assertSame('RESTRICT', $fk->on_update, "{$fk->name} must not declare ON UPDATE");
            $this->assertSame("fk_{$fk->tbl}_{$fk->col}", $fk->name, 'FK naming convention fk_<table>_<column>');
        }
    }

    #[Test]
    public function the_three_rfq_child_foreign_keys_are_restrict(): void
    {
        $rules = collect(DB::select(
            "SELECT table_name AS tbl, delete_rule AS rule FROM information_schema.referential_constraints
             WHERE constraint_schema = DATABASE() AND referenced_table_name = 'rfqs'"
        ))->pluck('rule', 'tbl')->sortKeys()->all();

        $this->assertSame([
            'rfq_activities' => 'RESTRICT',
            'rfq_attachments' => 'RESTRICT',
            'rfq_items' => 'RESTRICT',
        ], $rules);
    }

    #[Test]
    public function constraint_and_index_names_are_at_most_64_characters(): void
    {
        $tooLong = DB::select(
            'SELECT DISTINCT index_name AS name FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND CHAR_LENGTH(index_name) > 64'
        );

        $this->assertSame([], $tooLong);
    }

    #[Test]
    public function no_index_covers_long_text_or_json_columns(): void
    {
        $indexed = DB::select(
            "SELECT s.table_name AS tbl, s.index_name AS idx, s.column_name AS col
             FROM information_schema.statistics s
             JOIN information_schema.columns c
               ON c.table_schema = s.table_schema AND c.table_name = s.table_name AND c.column_name = s.column_name
             WHERE s.table_schema = DATABASE()
               AND (c.character_maximum_length > 255 OR c.data_type IN ('text', 'mediumtext', 'longtext'))"
        );

        $this->assertSame([], $indexed);
    }

    #[Test]
    public function domain_time_columns_are_datetime_without_database_defaults(): void
    {
        $columns = DB::table('information_schema.columns')
            ->select(['table_name AS tbl', 'column_name AS col', 'data_type AS type', 'column_default AS def', 'extra'])
            ->where('table_schema', DB::raw('DATABASE()'))
            ->whereIn('table_name', self::DOMAIN_TABLES)
            ->whereIn('data_type', ['timestamp', 'datetime'])
            ->get();

        $this->assertNotEmpty($columns);

        foreach ($columns as $column) {
            $this->assertSame('datetime', $column->type, "{$column->tbl}.{$column->col}");
            $this->assertContains($column->def, [null, 'NULL'], "{$column->tbl}.{$column->col} has a DB default");
            $this->assertStringNotContainsStringIgnoringCase('on update', (string) $column->extra, "{$column->tbl}.{$column->col}");
        }
    }

    #[Test]
    public function soft_delete_columns_follow_the_approved_matrix(): void
    {
        $tables = collect(DB::select(
            "SELECT table_name AS name FROM information_schema.columns WHERE table_schema = DATABASE() AND column_name = 'deleted_at'"
        ))->pluck('name')->sort()->values()->all();

        $this->assertSame(collect(self::SOFT_DELETE_TABLES)->sort()->values()->all(), $tables);
    }

    #[Test]
    public function hash_columns_are_fixed_binary_32(): void
    {
        $columns = collect(DB::select(
            "SELECT CONCAT(table_name, '.', column_name) AS col, column_type AS type FROM information_schema.columns
             WHERE table_schema = DATABASE() AND column_name IN ('ip_hash', 'old_url_hash')"
        ))->pluck('type', 'col')->sortKeys()->all();

        $this->assertSame([
            'contact_messages.ip_hash' => 'binary(32)',
            'redirects.old_url_hash' => 'binary(32)',
            'rfqs.ip_hash' => 'binary(32)',
        ], $columns);
    }

    #[Test]
    public function pure_pivots_use_composite_primary_keys(): void
    {
        $expected = [
            'article_tag' => 'article_id,tag_id',
            'manufacturing_item_media' => 'manufacturing_item_id,media_id',
            'permission_role' => 'permission_id,role_id',
            'product_category_product' => 'product_id,category_id',
            'role_user' => 'role_id,user_id',
        ];

        foreach ($expected as $table => $columns) {
            $primary = collect(DB::select(
                "SELECT column_name AS col FROM information_schema.statistics
                 WHERE table_schema = DATABASE() AND table_name = ? AND index_name = 'PRIMARY' ORDER BY seq_in_index",
                [$table]
            ))->pluck('col')->implode(',');

            $this->assertSame($columns, $primary, $table);
        }
    }

    #[Test]
    public function check_constraints_exist(): void
    {
        $checks = collect(DB::select(
            'SELECT constraint_name AS name FROM information_schema.check_constraints WHERE constraint_schema = DATABASE()'
        ))->pluck('name');

        $this->assertContains('chk_rfq_items_quantity_positive', $checks);
        $this->assertContains('chk_redirects_status_target', $checks);
    }
}
