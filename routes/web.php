<?php

use App\Http\Controllers\Admin\LogoutController;
use App\Http\Controllers\Admin\RfqAttachmentController;
use App\Http\Controllers\Site\ContentController;
use App\Http\Controllers\Site\FallbackController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\ProductController;
use App\Http\Controllers\Site\SitemapController;
use App\Livewire\Admin\ActivityLogs;
use App\Livewire\Admin\Articles;
use App\Livewire\Admin\Auth\Login;
use App\Livewire\Admin\ContactMessages;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Galleries;
use App\Livewire\Admin\HomeAdvantages;
use App\Livewire\Admin\HomePartners;
use App\Livewire\Admin\Manufacturing;
use App\Livewire\Admin\Media;
use App\Livewire\Admin\Menus;
use App\Livewire\Admin\Pages;
use App\Livewire\Admin\ProductCategories;
use App\Livewire\Admin\Products;
use App\Livewire\Admin\Redirects;
use App\Livewire\Admin\Rfqs;
use App\Livewire\Admin\Roles;
use App\Livewire\Admin\Seo;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Users;
use Illuminate\Support\Facades\Route;

$slugPattern = '[a-z0-9]+(?:-[a-z0-9]+)*';

/*
|--------------------------------------------------------------------------
| Public website (sitemap 03:3-19)
|--------------------------------------------------------------------------
| Read-only, server-rendered. "/{slug}" (pages) and the fallback (redirects) must stay last.
*/
Route::get('/', HomeController::class)->name('home');
Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
Route::get('/produk/{category}', [ProductController::class, 'category'])->where('category', $slugPattern)->name('products.category');
Route::get('/produk/{category}/{product}', [ProductController::class, 'show'])->where(['category' => $slugPattern, 'product' => $slugPattern])->name('products.show');
Route::get('/manufaktur', [ContentController::class, 'manufacturing'])->name('manufacturing.index');
Route::get('/manufaktur/{section}', [ContentController::class, 'manufacturingSection'])->where('section', $slugPattern)->name('manufacturing.show');
Route::get('/berita', [ContentController::class, 'news'])->name('news.index');
Route::get('/berita/{article}', [ContentController::class, 'article'])->where('article', $slugPattern)->name('news.show');
Route::get('/galeri', [ContentController::class, 'galleries'])->name('gallery.index');
Route::get('/galeri/{gallery}', [ContentController::class, 'gallery'])->where('gallery', $slugPattern)->name('gallery.show');
Route::get('/kontak', [ContentController::class, 'contact'])->name('contact');
Route::get('/rfq', [ContentController::class, 'rfq'])->name('rfq.create');
Route::get('/rfq/terkirim', [ContentController::class, 'rfqThanks'])->name('rfq.thanks');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

/*
|--------------------------------------------------------------------------
| Admin CMS
|--------------------------------------------------------------------------
| Guests: login only. Authenticated area: active account + dashboard.view.
| Module routes add their own permission middleware or policy checks.
*/
Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::livewire('/login', Login::class)->name('login');
    });

    Route::middleware(['auth', 'active'])->group(function (): void {
        Route::post('/logout', LogoutController::class)->name('logout');

        Route::middleware('can:dashboard.view')->group(function (): void {
            Route::livewire('/', Dashboard::class)->name('dashboard');
        });

        Route::livewire('/users', Users\Index::class)->middleware('can:users.view')->name('users.index');
        Route::livewire('/users/create', Users\Form::class)->middleware('can:users.create')->name('users.create');
        Route::livewire('/users/{user}/edit', Users\Form::class)->middleware('can:users.update')->name('users.edit');

        Route::livewire('/pages', Pages\Index::class)->middleware('can:pages.view')->name('pages.index');
        Route::livewire('/pages/create', Pages\Form::class)->middleware('can:pages.create')->name('pages.create');
        Route::livewire('/pages/{page}/edit', Pages\Form::class)->middleware('can:pages.update')->name('pages.edit');

        Route::livewire('/home-advantages', HomeAdvantages\Index::class)->middleware('can:pages.view')->name('home-advantages.index');
        Route::livewire('/home-partners', HomePartners\Index::class)->middleware('can:pages.view')->name('home-partners.index');

        Route::livewire('/menus', Menus\Index::class)->middleware('can:menus.view')->name('menus.index');
        Route::livewire('/menus/create', Menus\Form::class)->middleware('can:menus.create')->name('menus.create');
        Route::livewire('/menus/{menu}/edit', Menus\Form::class)->middleware('can:menus.update')->name('menus.edit');
        Route::livewire('/menus/{menu}/items', Menus\Items::class)->middleware('can:menus.view')->name('menus.items');

        Route::livewire('/product-categories', ProductCategories\Index::class)->middleware('can:categories.view')->name('product-categories.index');
        Route::livewire('/product-categories/create', ProductCategories\Form::class)->middleware('can:categories.create')->name('product-categories.create');
        Route::livewire('/product-categories/{category}/edit', ProductCategories\Form::class)->middleware('can:categories.update')->name('product-categories.edit');

        Route::livewire('/products', Products\Index::class)->middleware('can:products.view')->name('products.index');
        Route::livewire('/products/create', Products\Form::class)->middleware('can:products.create')->name('products.create');
        Route::livewire('/products/{product}/edit', Products\Form::class)->middleware('can:products.update')->name('products.edit');

        Route::livewire('/manufacturing', Manufacturing\Index::class)->middleware('can:manufacturing.view')->name('manufacturing.index');
        Route::livewire('/manufacturing/sections/create', Manufacturing\SectionForm::class)->middleware('can:manufacturing.create')->name('manufacturing.sections.create');
        Route::livewire('/manufacturing/sections/{section}/edit', Manufacturing\SectionForm::class)->middleware('can:manufacturing.update')->name('manufacturing.sections.edit');
        Route::livewire('/manufacturing/sections/{section}/items', Manufacturing\Items::class)->middleware('can:manufacturing.view')->name('manufacturing.items');
        Route::livewire('/manufacturing/sections/{section}/items/create', Manufacturing\ItemForm::class)->middleware('can:manufacturing.create')->name('manufacturing.items.create');
        Route::livewire('/manufacturing/items/{item}/edit', Manufacturing\ItemForm::class)->middleware('can:manufacturing.update')->name('manufacturing.items.edit');

        Route::livewire('/articles', Articles\Index::class)->middleware('can:articles.view')->name('articles.index');
        Route::livewire('/articles/create', Articles\Form::class)->middleware('can:articles.create')->name('articles.create');
        Route::livewire('/articles/categories', Articles\Categories::class)->middleware('can:articles.view')->name('articles.categories');
        Route::livewire('/articles/tags', Articles\Tags::class)->middleware('can:articles.view')->name('articles.tags');
        Route::livewire('/articles/{article}/edit', Articles\Form::class)->middleware('can:articles.update')->name('articles.edit');

        Route::livewire('/galleries', Galleries\Index::class)->middleware('can:galleries.view')->name('galleries.index');
        Route::livewire('/galleries/create', Galleries\Form::class)->middleware('can:galleries.create')->name('galleries.create');
        Route::livewire('/galleries/{gallery}/edit', Galleries\Form::class)->middleware('can:galleries.update')->name('galleries.edit');

        Route::livewire('/rfqs', Rfqs\Index::class)->middleware('can:rfqs.view')->name('rfqs.index');
        Route::livewire('/rfqs/{rfq}', Rfqs\Show::class)->middleware('can:rfqs.view')->name('rfqs.show');
        Route::get('/rfqs/{rfq}/attachments/{attachment}', RfqAttachmentController::class)
            ->middleware(['can:rfqs.download_attachment', 'throttle:30,1'])
            ->name('rfqs.attachments.download');

        Route::livewire('/contact-messages', ContactMessages\Index::class)->middleware('can:contact_messages.view')->name('contact-messages.index');
        Route::livewire('/contact-messages/{message}', ContactMessages\Show::class)->middleware('can:contact_messages.view')->name('contact-messages.show');

        Route::livewire('/seo', Seo\Index::class)->middleware('can:seo.view')->name('seo.index');
        Route::livewire('/redirects', Redirects\Index::class)->middleware('can:redirects.view')->name('redirects.index');

        Route::livewire('/settings', Settings\Index::class)->middleware('can:settings.view')->name('settings.index');
        Route::livewire('/activity-logs', ActivityLogs\Index::class)->middleware('can:activity_logs.view')->name('activity-logs.index');

        Route::livewire('/media', Media\Index::class)->middleware('can:media.view')->name('media.index');

        Route::livewire('/roles', Roles\Index::class)->middleware('can:roles.view')->name('roles.index');
        Route::livewire('/roles/{role}', Roles\Permissions::class)->middleware('can:roles.view')->name('roles.permissions');
    });
});

Route::get('/{page}', [ContentController::class, 'page'])->where('page', $slugPattern)->name('page.show');
Route::fallback(FallbackController::class);
