<?php

namespace Tests\Feature\Site;

use App\Enums\RfqStatus;
use App\Livewire\Site\ContactForm;
use App\Livewire\Site\RfqForm;
use App\Mail\ContactMessageReceived;
use App\Mail\RfqAssigned;
use App\Mail\RfqSubmitted;
use App\Models\ContactMessage;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductSpecification;
use App\Models\Rfq;
use App\Models\RfqActivity;
use App\Models\RfqAttachment;
use App\Models\Role;
use App\Services\RfqSubmission;
use App\Services\RfqWorkflow;
use App\Services\SiteSettings;
use App\Support\IpHasher;
use App\Support\RfqAttachmentInspector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class PublicFormsTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        Mail::fake();
        Storage::fake(RfqAttachment::DISK);
        RateLimiter::clear('x');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function a_contact_message_is_stored_with_a_keyed_ip_hash_and_staff_are_notified(): void
    {
        app(SiteSettings::class)->save(['notify_contact_emails' => 'cs@contoh.id'], $this->userWithRole(Role::ADMINISTRATOR)->id);

        $this->get(route('contact'))->assertOk()->assertSee('Kirim pesan')->assertSeeLivewire(ContactForm::class);

        $form = Livewire::test(ContactForm::class);
        Carbon::setTestNow(now()->addSeconds(10));
        $form->set('name', 'Budi')->set('email', 'budi@contoh.id')->set('subject', 'Tanya katalog')
            ->set('message', 'Mohon kirimkan katalog produk terbaru.')->set('consent', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        $message = ContactMessage::query()->sole();
        $this->assertSame('new', $message->status);
        $this->assertSame(IpHasher::hash('127.0.0.1', IpHasher::CONTEXT_CONTACT), $message->ip_hash);
        $this->assertSame(32, strlen($message->ip_hash));
        $this->assertNotSame(IpHasher::hash('127.0.0.1', IpHasher::CONTEXT_RFQ), $message->ip_hash, 'RFQ and contact use separate keys.');
        Mail::assertSent(ContactMessageReceived::class, fn ($mail) => $mail->hasTo('cs@contoh.id'));
    }

    #[Test]
    public function contact_form_validates_input_and_blocks_bots_and_floods(): void
    {
        Livewire::test(ContactForm::class)->call('submit')
            ->assertHasErrors(['name' => 'required', 'email' => 'required', 'message' => 'required', 'consent' => 'accepted']);

        $bot = Livewire::test(ContactForm::class);
        Carbon::setTestNow(now()->addSeconds(10));
        $bot->set('name', 'Bot')->set('email', 'bot@contoh.id')->set('message', 'Pesan otomatis dari bot.')->set('consent', true)
            ->set('website', 'http://spam.example')->call('submit')
            ->assertSet('sent', false)->assertSet('errorMessage', 'Permintaan tidak dapat diproses. Silakan muat ulang halaman dan coba lagi.');
        Carbon::setTestNow();

        Livewire::test(ContactForm::class)
            ->set('name', 'Cepat')->set('email', 'cepat@contoh.id')->set('message', 'Diisi terlalu cepat sekali.')->set('consent', true)
            ->call('submit')->assertSet('sent', false);

        $this->assertSame(0, ContactMessage::query()->count());
        Mail::assertNothingSent();

        for ($i = 1; $i <= 6; $i++) {
            $form = Livewire::test(ContactForm::class);
            Carbon::setTestNow(now()->addSeconds(10));
            $form->set('name', 'Sama')->set('email', 'sama@contoh.id')->set('message', 'Pesan berulang nomor '.$i)->set('consent', true)->call('submit');
            Carbon::setTestNow();
        }
        $this->assertSame(5, ContactMessage::query()->count(), 'The sixth message from the same email within an hour is refused.');
    }

    #[Test]
    public function an_rfq_is_numbered_in_business_time_with_snapshots_attachments_activities_and_notifications(): void
    {
        $manager = $this->userWithRole(Role::SALES_MANAGER, ['email' => 'manager@contoh.id']);
        $this->userWithRole(Role::SALES_MANAGER, ['email' => 'nonaktif@contoh.id', 'is_active' => false]);
        app(SiteSettings::class)->save(['notify_rfq_emails' => 'sales@contoh.id'], $manager->id);

        $category = ProductCategory::factory()->create(['slug' => 'kalender', 'status' => 'published']);
        $product = Product::factory()->published()->create(['slug' => 'kalender-meja', 'name' => 'Kalender Meja', 'sku' => 'KM-1']);
        $product->categories()->attach($category);
        ProductSpecification::factory()->create(['product_id' => $product->id, 'label' => 'Ukuran', 'value' => 'A5', 'unit' => null]);

        $this->get(route('rfq.create', ['produk' => 'kalender-meja']))->assertOk()->assertSeeLivewire(RfqForm::class);

        $form = Livewire::test(RfqForm::class, ['productSlug' => 'kalender-meja'])
            ->assertSet('items.0.product_id', (string) $product->id);
        Carbon::setTestNow(now()->addSeconds(10));
        $targetDate = now()->timezone(config('app.business_timezone'))->addMonth()->toDateString();

        $form->set('company_name', 'PT Pelanggan')->set('contact_name', 'Sari')->set('email', 'sari@contoh.id')->set('phone', '+62 812-0000')
            ->set('items.0.quantity', '1500')->set('items.0.unit', 'pcs')->set('items.0.target_date', $targetDate)
            ->call('addItem')
            ->set('items.1.product_name', 'Map folder custom')->set('items.1.quantity', '2.5')->set('items.1.unit', 'rim')
            ->set('attachments', [
                UploadedFile::fake()->createWithContent('../Desain Final.pdf', "%PDF-1.4\n%test\n"),
                UploadedFile::fake()->createWithContent('logo.png', base64_decode(self::PNG_BASE64)),
            ])
            ->set('consent', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('rfq.thanks'));

        $rfq = Rfq::query()->with(['items', 'attachments', 'activities'])->sole();
        $this->assertSame(sprintf('RFQ-%d-%06d', $rfq->requested_at->timezone('Asia/Jakarta')->year, $rfq->id), $rfq->rfq_number);
        $this->assertSame(RfqStatus::New, $rfq->status);
        $this->assertNull($rfq->assigned_user_id);
        $this->assertSame(32, strlen((string) $rfq->getRawOriginal('ip_hash')));

        $this->assertSame(['Kalender Meja', 'Map folder custom'], $rfq->items->pluck('product_name')->all());
        $this->assertSame('KM-1', $rfq->items[0]->product_sku);
        $this->assertSame([['label' => 'Ukuran', 'value' => 'A5', 'unit' => null]], $rfq->items[0]->specifications_snapshot);
        $this->assertNull($rfq->items[1]->product_id);
        $this->assertSame('2.500', (string) $rfq->items[1]->quantity);

        $this->assertSame(['Desain Final.pdf', 'logo.png'], $rfq->attachments->pluck('original_name')->all());
        $this->assertSame(['application/pdf', 'image/png'], $rfq->attachments->pluck('mime_type')->all());
        foreach ($rfq->attachments as $attachment) {
            Storage::disk(RfqAttachment::DISK)->assertExists($attachment->disk_path);
            $this->assertStringStartsWith($rfq->requested_at->format('Y/m/'), $attachment->disk_path);
            $this->assertSame(64, strlen($attachment->checksum));
        }
        $this->assertSame(['created', 'attachment_uploaded', 'attachment_uploaded'], $rfq->activities->pluck('activity_type')->all());
        $this->assertNull($rfq->activities->first()->user_id);

        Mail::assertSent(RfqSubmitted::class, fn ($mail) => $mail->hasTo('manager@contoh.id') && $mail->hasTo('sales@contoh.id') && ! $mail->hasTo('nonaktif@contoh.id'));

        $this->withSession(['rfq_number' => $rfq->rfq_number])->get(route('rfq.thanks'))->assertOk()->assertSee($rfq->rfq_number);
        $this->flushSession();
        $this->get(route('rfq.thanks'))->assertRedirect(route('rfq.create'));
    }

    #[Test]
    public function the_rfq_year_follows_business_time_and_numbers_never_reuse_ids(): void
    {
        $submission = app(RfqSubmission::class);
        $customer = ['company_name' => 'PT A', 'contact_name' => 'A', 'email' => 'a@contoh.id', 'phone' => '0812', 'country' => null, 'message' => null, 'source_url' => null, 'ip_hash' => null];
        $items = [['product_id' => null, 'product_name' => 'Buku', 'quantity' => '1', 'unit' => null, 'target_date' => null]];

        Carbon::setTestNow('2026-12-31 16:59:00');
        $lastOf2026 = $submission->submit($customer, $items, []);
        Carbon::setTestNow('2026-12-31 17:00:00');
        $firstOf2027 = $submission->submit($customer, $items, []);

        $this->assertSame(sprintf('RFQ-2026-%06d', $lastOf2026->id), $lastOf2026->rfq_number, '23:59 WIB is still 2026.');
        $this->assertSame(sprintf('RFQ-2027-%06d', $firstOf2027->id), $firstOf2027->rfq_number, '00:00 WIB on 1 January is 2027; no yearly reset.');
        $this->assertSame($lastOf2026->id + 1, $firstOf2027->id);
    }

    #[Test]
    public function rfq_items_and_attachments_are_validated_and_disguised_files_are_rejected(): void
    {
        $draft = Product::factory()->create(['status' => 'draft']);

        $form = Livewire::test(RfqForm::class);
        Carbon::setTestNow(now()->addSeconds(10));
        $form->set('company_name', 'PT Uji')->set('contact_name', 'Uji')->set('email', 'uji@contoh.id')->set('phone', '0812345678')->set('consent', true)
            ->call('submit')->assertHasErrors(['items.0.product_name' => 'required_without', 'items.0.quantity' => 'required'])
            ->set('items.0.product_id', (string) $draft->id)->set('items.0.quantity', '0')->set('items.0.target_date', '2000-01-01')
            ->call('submit')->assertHasErrors(['items.0.product_id' => 'exists', 'items.0.quantity' => 'gt', 'items.0.target_date' => 'after_or_equal'])
            ->set('items.0.product_id', '')->set('items.0.product_name', 'Buku')->set('items.0.quantity', '10')->set('items.0.target_date', '')
            ->set('attachments', [UploadedFile::fake()->createWithContent('setup.exe', 'MZ')])
            ->call('submit')->assertHasErrors(['attachments.0' => 'extensions'])
            ->set('attachments', [UploadedFile::fake()->createWithContent('faktur.pdf', "MZ\x90\x00 bukan pdf")])
            ->call('submit')->assertHasErrors('attachments.0')
            ->set('attachments', [UploadedFile::fake()->createWithContent('foto.png', "%PDF-1.4\n")])
            ->call('submit')->assertHasErrors('attachments.0');

        $this->assertSame(0, Rfq::query()->count());
        $this->assertSame([], Storage::disk(RfqAttachment::DISK)->allFiles());
        Mail::assertNothingSent();
    }

    #[Test]
    public function office_documents_must_really_be_office_files(): void
    {
        $docx = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new \ZipArchive;
        $zip->open($docx, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<Types/>');
        $zip->addFromString('word/document.xml', '<w:document/>');
        $zip->close();

        $plainZip = tempnam(sys_get_temp_dir(), 'zip');
        $zip->open($plainZip, \ZipArchive::OVERWRITE);
        $zip->addFromString('payload.txt', 'bukan dokumen');
        $zip->close();

        $this->assertNotNull(RfqAttachmentInspector::inspect(new UploadedFile($docx, 'penawaran.docx', null, null, true)));
        $this->assertNull(RfqAttachmentInspector::inspect(new UploadedFile($plainZip, 'arsip.docx', null, null, true)));
        $this->assertNull(RfqAttachmentInspector::inspect(new UploadedFile($docx, 'penawaran.xlsx', null, null, true)));

        @unlink($docx);
        @unlink($plainZip);
    }

    #[Test]
    public function the_pic_is_emailed_when_an_rfq_is_assigned_to_them(): void
    {
        $manager = $this->userWithRole(Role::SALES_MANAGER);
        $sales = $this->userWithRole(Role::SALES, ['email' => 'pic@contoh.id']);
        $rfq = Rfq::factory()->create();

        app(RfqWorkflow::class)->assign($rfq, $sales, $manager);
        Mail::assertSent(RfqAssigned::class, fn ($mail) => $mail->hasTo('pic@contoh.id'));

        app(RfqWorkflow::class)->assign($rfq, $sales, $manager);
        Mail::assertSent(RfqAssigned::class, 1);

        $this->assertSame(1, RfqActivity::query()->where('activity_type', 'assigned')->count());
    }

    #[Test]
    public function ip_hashes_are_keyed_per_context_and_ignore_invalid_addresses(): void
    {
        $this->assertSame(IpHasher::hash('203.0.113.7', 'rfq'), IpHasher::hash('203.0.113.7', 'rfq'));
        $this->assertNotSame(IpHasher::hash('203.0.113.7', 'rfq'), IpHasher::hash('203.0.113.7', 'contact'));
        $this->assertNotSame(hash('sha256', '203.0.113.7', true), IpHasher::hash('203.0.113.7', 'rfq'), 'Not a plain (reversible by brute force) SHA-256.');
        $this->assertNull(IpHasher::hash('bukan-ip', 'rfq'));
        $this->assertNull(IpHasher::hash(null, 'rfq'));
    }
}
