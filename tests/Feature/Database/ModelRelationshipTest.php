<?php

namespace Tests\Feature\Database;

use App\Enums\AttachmentPurgeStatus;
use App\Enums\RfqStatus;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\ArticleTag;
use App\Models\ContactMessage;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\ManufacturingItem;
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
use App\Support\UrlNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ModelRelationshipTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function migrations_create_all_32_domain_tables(): void
    {
        $tables = [
            'users', 'roles', 'permissions', 'role_user', 'permission_role', 'pages', 'menus', 'menu_items',
            'product_categories', 'products', 'product_category_product', 'product_images', 'product_specifications',
            'manufacturing_sections', 'manufacturing_items', 'manufacturing_item_media', 'articles', 'article_categories',
            'article_tags', 'article_tag', 'galleries', 'gallery_items', 'media', 'rfqs', 'rfq_items', 'rfq_attachments',
            'rfq_activities', 'contact_messages', 'seo_metadata', 'redirects', 'settings', 'activity_logs',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
    }

    #[Test]
    public function users_roles_and_permissions_are_related(): void
    {
        $user = User::factory()->create();
        $role = Role::factory()->create();
        $role->permissions()->attach(Permission::factory()->create());
        $user->roles()->attach($role);

        $this->assertTrue($user->roles->first()->is($role));
        $this->assertCount(1, $user->roles->first()->permissions);
    }

    #[Test]
    public function rfq_has_items_attachments_activities_and_assignee(): void
    {
        $sales = User::factory()->create();
        $rfq = Rfq::factory()->create(['assigned_user_id' => $sales->id]);
        RfqItem::factory()->count(2)->for($rfq)->create(['specifications_snapshot' => ['diameter' => '10 mm']]);
        RfqAttachment::factory()->for($rfq)->create();
        RfqActivity::factory()->for($rfq)->create();

        $rfq->refresh();

        $this->assertSame(RfqStatus::New, $rfq->status);
        $this->assertTrue($rfq->assignedUser->is($sales));
        $this->assertCount(2, $rfq->items);
        $this->assertSame(['diameter' => '10 mm'], $rfq->items->first()->specifications_snapshot);
        $this->assertSame(AttachmentPurgeStatus::Retained, $rfq->attachments->first()->purge_status);
        $this->assertCount(1, $rfq->activities);
        $this->assertNotNull($rfq->activities->first()->created_at);
        $this->assertTrue($sales->assignedRfqs->first()->is($rfq));
    }

    #[Test]
    public function product_has_categories_images_specifications_and_seo(): void
    {
        $product = Product::factory()->create();
        $category = ProductCategory::factory()->create();
        $product->categories()->attach($category);
        ProductImage::factory()->for($product)->create();
        ProductSpecification::factory()->for($product)->create();
        SeoMetadata::factory()->create(['seoable_type' => 'product', 'seoable_id' => $product->id]);

        $product->refresh();

        $this->assertTrue($product->categories->first()->is($category));
        $this->assertTrue($category->products->first()->is($product));
        $this->assertInstanceOf(Media::class, $product->images->first()->media);
        $this->assertCount(1, $product->specifications);
        $this->assertTrue($product->seo->seoable->is($product));
    }

    #[Test]
    public function articles_belong_to_one_category_and_many_tags(): void
    {
        $article = Article::factory()->create();
        $tag = ArticleTag::factory()->create();
        $article->tags()->attach($tag);

        $this->assertTrue($article->category->articles->first()->is($article));
        $this->assertTrue($tag->articles->first()->is($article));
    }

    #[Test]
    public function manufacturing_gallery_menu_and_page_relations_resolve(): void
    {
        $item = ManufacturingItem::factory()->create();
        $media = Media::factory()->create();
        $item->media()->attach($media, ['caption' => 'Line', 'sort_order' => 1]);
        $this->assertSame('Line', $item->media->first()->pivot->caption);
        $this->assertTrue($item->section->items->first()->is($item));
        $this->assertTrue($media->manufacturingItems->first()->is($item));

        $galleryItem = GalleryItem::factory()->create();
        $this->assertTrue($galleryItem->gallery->items->first()->is($galleryItem));

        $page = Page::factory()->create();
        $parent = MenuItem::factory()->create(['page_id' => $page->id]);
        $child = MenuItem::factory()->create(['menu_id' => $parent->menu_id, 'parent_id' => $parent->id]);
        $this->assertTrue($parent->children->first()->is($child));
        $this->assertTrue(Menu::find($parent->menu_id)->items->contains($child));
        $this->assertTrue($page->menuItems->first()->is($parent));
    }

    #[Test]
    public function audit_and_operational_models_persist(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->create();

        $log = ActivityLog::factory()->create([
            'causer_id' => $user->id,
            'subject_type' => 'page',
            'subject_id' => $page->id,
            'properties' => ['field' => 'title'],
        ]);
        $this->assertTrue($log->subject->is($page));
        $this->assertTrue($log->causer->is($user));
        $this->assertSame(['field' => 'title'], $log->fresh()->properties);

        $redirect = Redirect::factory()->create(['old_url' => '/lama']);
        $this->assertSame(UrlNormalizer::hash('/lama'), $redirect->fresh()->old_url_hash);

        $this->assertTrue(ContactMessage::factory()->create(['handled_by' => $user->id])->handler->is($user));
        $this->assertTrue(Setting::factory()->create(['updated_by' => $user->id])->updater->is($user));
        $this->assertInstanceOf(Gallery::class, Gallery::factory()->create());
    }
}
