<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleTag;
use App\Models\ContactMessage;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\ManufacturingItem;
use App\Models\ManufacturingSection;
use App\Models\Media;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Models\Redirect;
use App\Models\Rfq;
use App\Models\RfqActivity;
use App\Models\RfqAttachment;
use App\Models\RfqItem;
use App\Models\Role;
use App\Models\SeoMetadata;
use App\Models\Setting;
use App\Models\User;
use App\Services\PublicNavigation;
use App\Services\PublicSeo;
use App\Services\SiteSettings;
use App\Support\PermissionCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One instance per request: settings are read once and reused by every view and service.
        $this->app->scoped(SiteSettings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::enforceMorphMap(self::morphMap());

        $this->registerPermissionGates();

        View::composer(['layouts.site', 'site.*'], function (\Illuminate\View\View $view): void {
            $view->with([
                'siteName' => app(PublicSeo::class)->siteName(),
                'site' => app(SiteSettings::class)->publicValues(),
            ]);
        });
        View::composer('layouts.site', function (\Illuminate\View\View $view): void {
            $view->with([
                'headerMenu' => app(PublicNavigation::class)->menu('header'),
                'footerMenu' => app(PublicNavigation::class)->menu('footer'),
            ]);
        });
    }

    /**
     * Every permission slug becomes a Gate ability (e.g. Gate::allows('pages.update')).
     * Policies handle record-level rules such as the RFQ data scope.
     */
    private function registerPermissionGates(): void
    {
        foreach (array_keys(PermissionCatalog::permissions()) as $slug) {
            Gate::define($slug, fn (User $user): bool => $user->hasPermission($slug));
        }
    }

    /**
     * Stable aliases for polymorphic columns (seo_metadata.seoable_type, activity_logs.subject_type).
     * Changing an alias breaks stored rows; only add new aliases.
     *
     * @return array<string, class-string<Model>>
     */
    public static function morphMap(): array
    {
        return [
            'user' => User::class,
            'role' => Role::class,
            'permission' => Permission::class,
            'media' => Media::class,
            'page' => Page::class,
            'menu' => Menu::class,
            'menu_item' => MenuItem::class,
            'product_category' => ProductCategory::class,
            'product' => Product::class,
            'product_image' => ProductImage::class,
            'product_specification' => ProductSpecification::class,
            'manufacturing_section' => ManufacturingSection::class,
            'manufacturing_item' => ManufacturingItem::class,
            'article_category' => ArticleCategory::class,
            'article_tag' => ArticleTag::class,
            'article' => Article::class,
            'gallery' => Gallery::class,
            'gallery_item' => GalleryItem::class,
            'rfq' => Rfq::class,
            'rfq_item' => RfqItem::class,
            'rfq_attachment' => RfqAttachment::class,
            'rfq_activity' => RfqActivity::class,
            'contact_message' => ContactMessage::class,
            'seo_metadata' => SeoMetadata::class,
            'redirect' => Redirect::class,
            'setting' => Setting::class,
            'activity_log' => ActivityLog::class,
        ];
    }
}
