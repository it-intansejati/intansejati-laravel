<?php

namespace Tests\Integrity;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Media;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductImage;
use App\Models\Redirect;
use App\Models\Rfq;
use App\Models\RfqActivity;
use App\Models\RfqAttachment;
use App\Models\RfqItem;
use App\Models\User;
use App\Services\RfqSubmission;
use App\Support\IpHasher;
use App\Support\RedirectRules;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;

/**
 * Exercises FK, UNIQUE and CHECK behaviour on MariaDB. Each test is rolled back.
 */
class ConstraintBehaviourTest extends IntegrityTestCase
{
    #[Test]
    public function rfq_cannot_be_deleted_while_it_has_items(): void
    {
        $item = RfqItem::factory()->create();

        $this->assertThrows(fn () => DB::table('rfqs')->where('id', $item->rfq_id)->delete(), QueryException::class);
        $this->assertDatabaseHas('rfqs', ['id' => $item->rfq_id]);
    }

    #[Test]
    public function rfq_cannot_be_deleted_while_it_has_attachments(): void
    {
        $attachment = RfqAttachment::factory()->create();

        $this->assertThrows(fn () => DB::table('rfqs')->where('id', $attachment->rfq_id)->delete(), QueryException::class);
    }

    #[Test]
    public function rfq_cannot_be_deleted_while_it_has_activities(): void
    {
        $activity = RfqActivity::factory()->create();

        $this->assertThrows(fn () => DB::table('rfqs')->where('id', $activity->rfq_id)->delete(), QueryException::class);
    }

    #[Test]
    public function rfq_can_be_deleted_after_children_are_removed_explicitly(): void
    {
        $rfq = Rfq::factory()->create();
        RfqItem::factory()->for($rfq)->create();
        RfqActivity::factory()->for($rfq)->create();

        $rfq->items()->delete();
        $rfq->activities()->delete();
        DB::table('rfqs')->where('id', $rfq->id)->delete();

        $this->assertDatabaseMissing('rfqs', ['id' => $rfq->id]);
    }

    #[Test]
    public function deleting_a_user_nulls_rfq_assignment_and_activity_actor(): void
    {
        $user = User::factory()->create();
        $rfq = Rfq::factory()->create(['assigned_user_id' => $user->id]);
        $activity = RfqActivity::factory()->for($rfq)->create(['user_id' => $user->id]);

        $user->forceDelete();

        $this->assertNull($rfq->fresh()->assigned_user_id);
        $this->assertNull($activity->fresh()->user_id);
    }

    #[Test]
    public function deleting_a_product_keeps_the_rfq_item_snapshot(): void
    {
        $product = Product::factory()->create(['name' => 'Snapshot Product']);
        $item = RfqItem::factory()->create(['product_id' => $product->id, 'product_name' => 'Snapshot Product']);

        $product->forceDelete();

        $item->refresh();
        $this->assertNull($item->product_id);
        $this->assertSame('Snapshot Product', $item->product_name);
    }

    #[Test]
    public function rfq_item_quantity_must_be_positive(): void
    {
        $rfq = Rfq::factory()->create();

        foreach (['0', '-1.000'] as $quantity) {
            $this->assertThrows(
                fn () => DB::table('rfq_items')->insert([
                    'rfq_id' => $rfq->id,
                    'product_name' => 'X',
                    'quantity' => $quantity,
                ]),
                QueryException::class,
            );
        }
    }

    #[Test]
    public function media_in_use_cannot_be_deleted_but_optional_cover_is_nulled(): void
    {
        $image = ProductImage::factory()->create();
        $this->assertThrows(fn () => DB::table('media')->where('id', $image->media_id)->delete(), QueryException::class);

        $cover = Media::factory()->create();
        $page = Page::factory()->create(['featured_media_id' => $cover->id]);
        $cover->delete();
        $this->assertNull($page->fresh()->featured_media_id);
    }

    #[Test]
    public function deleting_a_product_cascades_its_images_and_category_links(): void
    {
        $product = Product::factory()->create();
        $image = ProductImage::factory()->for($product)->create();
        $product->categories()->attach(ProductCategory::factory()->create());

        $product->forceDelete();

        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
        $this->assertDatabaseMissing('product_category_product', ['product_id' => $product->id]);
        $this->assertDatabaseHas('media', ['id' => $image->media_id]);
    }

    #[Test]
    public function article_category_in_use_cannot_be_deleted(): void
    {
        $article = Article::factory()->create();

        $this->assertThrows(
            fn () => ArticleCategory::query()->whereKey($article->article_category_id)->forceDelete(),
            QueryException::class,
        );
    }

    #[Test]
    public function soft_deleted_slug_stays_reserved(): void
    {
        $page = Page::factory()->create(['slug' => 'reserved-slug-test']);
        $page->delete();

        $this->assertSoftDeleted($page);
        $this->assertThrows(fn () => Page::factory()->create(['slug' => 'reserved-slug-test']), QueryException::class);
    }

    #[Test]
    public function soft_deleted_user_email_stays_reserved(): void
    {
        $user = User::factory()->create(['email' => 'reserved@example.test']);
        $user->delete();

        $this->assertThrows(fn () => User::factory()->create(['email' => 'RESERVED@example.test']), QueryException::class);
    }

    #[Test]
    public function permission_slug_is_unique_but_name_is_not(): void
    {
        Permission::factory()->create(['slug' => 'integrity.test', 'name' => 'Same label']);
        Permission::factory()->create(['slug' => 'integrity.other', 'name' => 'Same label']);

        $this->assertThrows(
            fn () => Permission::factory()->create(['slug' => 'integrity.test', 'name' => 'Another']),
            QueryException::class,
        );
    }

    #[Test]
    public function redirects_are_unique_per_normalised_url_and_method_and_keep_path_case(): void
    {
        Redirect::factory()->create(['old_url' => '/Produk/Alpha', 'method' => 'GET']);

        Redirect::factory()->create(['old_url' => '/produk/alpha', 'method' => 'GET']);
        Redirect::factory()->create(['old_url' => '/Produk/Alpha', 'method' => 'HEAD']);

        $this->assertThrows(
            fn () => Redirect::factory()->create(['old_url' => '/Produk/Alpha#section', 'method' => 'GET']),
            QueryException::class,
        );
    }

    #[Test]
    public function a_public_rfq_submission_is_stored_and_numbered_on_mariadb(): void
    {
        Mail::fake();
        $ipHash = IpHasher::hash('203.0.113.9', IpHasher::CONTEXT_RFQ);

        $rfq = app(RfqSubmission::class)->submit(
            ['company_name' => 'PT Integritas', 'contact_name' => 'Uji', 'email' => 'uji@contoh.id', 'phone' => '0812', 'country' => null, 'message' => null, 'source_url' => null, 'ip_hash' => $ipHash],
            [['product_id' => null, 'product_name' => 'Buku', 'quantity' => '12.345', 'unit' => 'pcs', 'target_date' => null]],
            [],
        );

        $row = DB::table('rfqs')->where('id', $rfq->id)->first();
        $this->assertMatchesRegularExpression('/^RFQ-\d{4}-\d{6,}$/', $row->rfq_number);
        $this->assertSame($ipHash, $row->ip_hash);
        $this->assertSame('12.345', DB::table('rfq_items')->where('rfq_id', $rfq->id)->value('quantity'));
        $this->assertSame(1, DB::table('rfq_activities')->where('rfq_id', $rfq->id)->where('activity_type', 'created')->count());

        $this->assertThrows(
            fn () => app(RfqSubmission::class)->submit(
                ['company_name' => 'PT Nol', 'contact_name' => 'Uji', 'email' => 'uji@contoh.id', 'phone' => '0812', 'country' => null, 'message' => null, 'source_url' => null, 'ip_hash' => null],
                [['product_id' => null, 'product_name' => 'Buku', 'quantity' => '0', 'unit' => null, 'target_date' => null]],
                [],
            ),
            QueryException::class,
        );
        $this->assertSame(0, DB::table('rfqs')->where('company_name', 'PT Nol')->count(), 'The failed submission is rolled back completely.');
    }

    #[Test]
    public function redirect_duplicate_lookup_matches_the_binary_hash_on_mariadb(): void
    {
        $redirect = Redirect::factory()->create(['old_url' => '/Produk/Beta', 'method' => 'GET']);

        $this->assertNotNull(RedirectRules::duplicateError('/Produk/%42eta', 'GET', null));
        $this->assertNull(RedirectRules::duplicateError('/produk/beta', 'GET', null), 'Path case stays significant.');
        $this->assertNull(RedirectRules::duplicateError('/Produk/Beta', 'GET', $redirect->id), 'The row being edited is ignored.');
    }

    #[Test]
    public function redirect_target_must_match_status_code(): void
    {
        Redirect::factory()->gone()->create();

        $this->assertThrows(
            fn () => Redirect::factory()->create(['status_code' => 410, 'new_url' => '/somewhere']),
            QueryException::class,
        );
        $this->assertThrows(
            fn () => Redirect::factory()->create(['status_code' => 301, 'new_url' => null]),
            QueryException::class,
        );
        $this->assertThrows(
            fn () => Redirect::factory()->create(['status_code' => 307, 'new_url' => '/x']),
            QueryException::class,
        );
    }

    #[Test]
    public function rfq_number_is_unique(): void
    {
        Rfq::factory()->create(['rfq_number' => 'RFQ-2026-999999']);

        $this->assertThrows(fn () => Rfq::factory()->create(['rfq_number' => 'RFQ-2026-999999']), QueryException::class);
    }

    #[Test]
    public function rfq_activity_requires_created_at(): void
    {
        $rfq = Rfq::factory()->create();

        $this->assertThrows(
            fn () => DB::table('rfq_activities')->insert(['rfq_id' => $rfq->id, 'activity_type' => 'created']),
            QueryException::class,
        );
    }
}
