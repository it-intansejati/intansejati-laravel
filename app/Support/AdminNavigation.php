<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Admin sidebar registry. Items appear only when their route exists and the user holds the permission,
 * so modules become visible as they are delivered. Hiding a link is not authorization:
 * every route also enforces its own permission/policy.
 */
final class AdminNavigation
{
    /**
     * @var list<array{label: string, route: string, permission: string}>
     */
    private const ITEMS = [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'permission' => 'dashboard.view'],
        ['label' => 'Pengguna', 'route' => 'admin.users.index', 'permission' => 'users.view'],
        ['label' => 'Role & Permission', 'route' => 'admin.roles.index', 'permission' => 'roles.view'],
        ['label' => 'Halaman', 'route' => 'admin.pages.index', 'permission' => 'pages.view'],
        ['label' => 'Card Unggulan', 'route' => 'admin.home-advantages.index', 'permission' => 'pages.view'],
        ['label' => 'Partner Kami', 'route' => 'admin.home-partners.index', 'permission' => 'pages.view'],
        ['label' => 'Menu', 'route' => 'admin.menus.index', 'permission' => 'menus.view'],
        ['label' => 'Media', 'route' => 'admin.media.index', 'permission' => 'media.view'],
        ['label' => 'Kategori Produk', 'route' => 'admin.product-categories.index', 'permission' => 'categories.view'],
        ['label' => 'Produk', 'route' => 'admin.products.index', 'permission' => 'products.view'],
        ['label' => 'Manufacturing', 'route' => 'admin.manufacturing.index', 'permission' => 'manufacturing.view'],
        ['label' => 'Artikel', 'route' => 'admin.articles.index', 'permission' => 'articles.view'],
        ['label' => 'Galeri', 'route' => 'admin.galleries.index', 'permission' => 'galleries.view'],
        ['label' => 'RFQ', 'route' => 'admin.rfqs.index', 'permission' => 'rfqs.view'],
        ['label' => 'Pesan Kontak', 'route' => 'admin.contact-messages.index', 'permission' => 'contact_messages.view'],
        ['label' => 'SEO', 'route' => 'admin.seo.index', 'permission' => 'seo.view'],
        ['label' => 'Redirect', 'route' => 'admin.redirects.index', 'permission' => 'redirects.view'],
        ['label' => 'Pengaturan', 'route' => 'admin.settings.index', 'permission' => 'settings.view'],
        ['label' => 'Log Aktivitas', 'route' => 'admin.activity-logs.index', 'permission' => 'activity_logs.view'],
    ];

    /**
     * @return list<array{label: string, url: string, active: bool}>
     */
    public static function itemsFor(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $items = [];

        foreach (self::ITEMS as $item) {
            if (! Route::has($item['route']) || ! $user->hasPermission($item['permission'])) {
                continue;
            }

            $items[] = [
                'label' => $item['label'],
                'url' => route($item['route']),
                'active' => request()->routeIs($item['route'], str_replace('.index', '.*', $item['route'])),
            ];
        }

        return $items;
    }
}
