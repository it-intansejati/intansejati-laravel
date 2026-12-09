<?php

namespace App\Support;

use App\Models\Role;

/**
 * Single source for role and permission seeding.
 *
 * Permission slugs: docs/architecture/07-role-permission-matrix.md lines 24-97.
 * Role defaults: 07:140-148, 17:21-31; Administrator per pending decision O12 (docs/DECISION_REGISTER.md).
 */
final class PermissionCatalog
{
    /**
     * @var array<string, array{label: string, actions: list<string>}>
     */
    private const MODULES = [
        'dashboard' => ['label' => 'Dashboard', 'actions' => ['view']],
        'users' => ['label' => 'Pengguna', 'actions' => ['view', 'create', 'update', 'delete', 'manage_roles']],
        'roles' => ['label' => 'Role', 'actions' => ['view', 'create', 'update', 'delete', 'manage_permissions']],
        'pages' => ['label' => 'Halaman', 'actions' => ['view', 'create', 'update', 'publish', 'delete']],
        'menus' => ['label' => 'Menu', 'actions' => ['view', 'create', 'update', 'publish', 'delete']],
        'products' => ['label' => 'Produk', 'actions' => ['view', 'create', 'update', 'publish', 'feature', 'delete']],
        'categories' => ['label' => 'Kategori Produk', 'actions' => ['view', 'create', 'update', 'delete']],
        'manufacturing' => ['label' => 'Manufacturing', 'actions' => ['view', 'create', 'update', 'publish', 'delete']],
        'articles' => ['label' => 'Artikel', 'actions' => ['view', 'create', 'update', 'publish', 'delete']],
        'galleries' => ['label' => 'Galeri', 'actions' => ['view', 'create', 'update', 'publish', 'delete']],
        'media' => ['label' => 'Media', 'actions' => ['view', 'upload', 'update', 'delete']],
        'seo' => ['label' => 'SEO', 'actions' => ['view', 'update']],
        'redirects' => ['label' => 'Redirect', 'actions' => ['view', 'create', 'update', 'delete']],
        'settings' => ['label' => 'Pengaturan', 'actions' => ['view', 'manage']],
        'contact_messages' => ['label' => 'Pesan Kontak', 'actions' => ['view', 'update', 'delete', 'export']],
        'activity_logs' => ['label' => 'Log Aktivitas', 'actions' => ['view', 'export']],
        'rfqs' => ['label' => 'RFQ', 'actions' => ['view', 'view_all', 'assign', 'update_status', 'view_internal', 'download_attachment', 'export']],
    ];

    /**
     * @var array<string, string>
     */
    private const ACTION_LABELS = [
        'view' => 'Lihat',
        'create' => 'Buat',
        'update' => 'Ubah',
        'delete' => 'Hapus',
        'publish' => 'Publikasikan',
        'feature' => 'Tandai unggulan',
        'upload' => 'Unggah',
        'manage' => 'Kelola',
        'manage_roles' => 'Kelola role pengguna',
        'manage_permissions' => 'Kelola permission role',
        'export' => 'Ekspor',
        'view_all' => 'Lihat semua',
        'assign' => 'Tetapkan PIC',
        'update_status' => 'Ubah status',
        'view_internal' => 'Lihat catatan internal',
        'download_attachment' => 'Unduh lampiran',
    ];

    /**
     * @var array<string, string>
     */
    private const ROLES = [
        Role::SUPER_ADMIN => 'Super Admin',
        Role::ADMINISTRATOR => 'Administrator',
        Role::CONTENT_EDITOR => 'Content Editor',
        Role::MARKETING => 'Marketing',
        Role::SALES_MANAGER => 'Sales Manager',
        Role::SALES => 'Sales',
        Role::VIEWER => 'Viewer',
    ];

    /**
     * @return array<string, string> slug => human label
     */
    public static function permissions(): array
    {
        $permissions = [];

        foreach (self::MODULES as $module => $definition) {
            foreach ($definition['actions'] as $action) {
                $permissions["{$module}.{$action}"] = $definition['label'].' — '.self::ACTION_LABELS[$action];
            }
        }

        return $permissions;
    }

    /**
     * Permissions grouped by module for the role permission editor.
     *
     * @return array<string, array{label: string, permissions: array<string, string>}>
     */
    public static function modules(): array
    {
        $modules = [];

        foreach (self::MODULES as $module => $definition) {
            $permissions = [];
            foreach ($definition['actions'] as $action) {
                $permissions["{$module}.{$action}"] = self::ACTION_LABELS[$action];
            }

            $modules[$module] = ['label' => $definition['label'], 'permissions' => $permissions];
        }

        return $modules;
    }

    /**
     * @return array<string, string> slug => display name
     */
    public static function roles(): array
    {
        return self::ROLES;
    }

    /**
     * Default permission slugs per role slug.
     *
     * @return array<string, list<string>>
     */
    public static function rolePermissions(): array
    {
        $all = array_keys(self::permissions());

        return [
            Role::SUPER_ADMIN => $all,
            Role::ADMINISTRATOR => $all,
            Role::CONTENT_EDITOR => [
                'dashboard.view',
                ...self::module('pages'),
                ...self::module('menus'),
                ...self::module('articles'),
                ...self::module('galleries'),
                'media.view', 'media.upload', 'media.update',
            ],
            Role::MARKETING => [
                'dashboard.view',
                ...self::module('products'),
                ...self::module('categories'),
                ...self::module('articles'),
                ...self::module('galleries'),
                ...self::module('media'),
                ...self::module('seo'),
            ],
            Role::SALES_MANAGER => [
                'dashboard.view',
                ...self::module('rfqs'),
            ],
            Role::SALES => [
                'dashboard.view',
                'rfqs.view',
                'rfqs.update_status',
                'rfqs.view_internal',
            ],
            Role::VIEWER => [
                'dashboard.view',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    private static function module(string $module): array
    {
        return array_map(
            static fn (string $action): string => "{$module}.{$action}",
            self::MODULES[$module]['actions'],
        );
    }
}
