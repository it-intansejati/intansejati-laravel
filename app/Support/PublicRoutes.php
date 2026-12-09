<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Named public routes that menu items may point to (sitemap 03:3-19).
 * The routes themselves are built in Phase E; a menu item whose route does not exist yet is simply not rendered.
 */
final class PublicRoutes
{
    /**
     * @var array<string, string> route name => label
     */
    public const MENU_TARGETS = [
        'home' => 'Beranda',
        'products.index' => 'Produk',
        'manufacturing.index' => 'Manufaktur',
        'news.index' => 'Berita',
        'gallery.index' => 'Galeri',
        'contact' => 'Kontak',
        'rfq.create' => 'Permintaan Penawaran (RFQ)',
    ];

    public static function urlFor(string $routeName): ?string
    {
        if (! array_key_exists($routeName, self::MENU_TARGETS) || ! Route::has($routeName)) {
            return null;
        }

        return route($routeName);
    }
}
