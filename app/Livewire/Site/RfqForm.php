<?php

namespace App\Livewire\Site;

use App\Models\Product;
use App\Services\RfqSubmission;
use App\Support\IpHasher;
use App\Support\RfqAttachmentInspector;
use App\Support\SpamGuard;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Public RFQ form (08 §Workflow). Products are optional: a visitor may pick a published product or describe one.
 */
class RfqForm extends Component
{
    use WithFileUploads;

    public string $company_name = '';

    public string $contact_name = '';

    public string $email = '';

    public string $phone = '';

    public string $country = '';

    public string $message = '';

    /** @var list<array{product_id: string, product_name: string, quantity: string, unit: string, target_date: string}> */
    public array $items = [];

    /** @var array<int, mixed> */
    public array $attachments = [];

    public bool $consent = false;

    /** Honeypot: hidden from people, filled in by naive bots. */
    public string $website = '';

    #[Locked]
    public int $startedAt = 0;

    #[Locked]
    public ?string $sourceUrl = null;

    public ?string $errorMessage = null;

    public function mount(?string $productSlug = null): void
    {
        $this->startedAt = now()->timestamp;
        $this->sourceUrl = mb_substr(url()->full(), 0, 2048);

        $productId = $productSlug === null ? null : Product::query()->published()->where('slug', $productSlug)->value('id');
        $this->items = [$this->emptyItem($productId !== null ? (string) $productId : '')];
    }

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function productOptions(): Collection
    {
        return Product::query()->published()
            ->whereHas('categories', fn ($query) => $query->published())
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name']);
    }

    public function addItem(): void
    {
        if (count($this->items) < (int) config('rfq.items.max', 10)) {
            $this->items[] = $this->emptyItem('');
        }
    }

    public function removeItem(int $index): void
    {
        if (count($this->items) > 1) {
            unset($this->items[$index]);
            $this->items = array_values($this->items);
        }
    }

    public function removeAttachment(int $index): void
    {
        unset($this->attachments[$index]);
        $this->attachments = array_values($this->attachments);
    }

    public function submit(RfqSubmission $submission): void
    {
        $this->items = array_values($this->items);
        $this->attachments = array_values($this->attachments);
        $types = config('rfq.attachments.types', []);
        $today = now()->timezone(config('app.business_timezone'))->toDateString();

        $validated = $this->validate([
            'company_name' => ['required', 'string', 'max:191'],
            'contact_name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'string', 'email:rfc', 'max:191'],
            'phone' => ['required', 'string', 'max:50', 'regex:/^[0-9+\-\s().]{6,}$/'],
            'country' => ['nullable', 'string', 'max:191'],
            'message' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:'.(int) config('rfq.items.max', 10)],
            'items.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')->where('status', 'published')],
            'items.*.product_name' => ['nullable', 'string', 'max:191', 'required_without:items.*.product_id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999', 'decimal:0,3'],
            'items.*.unit' => ['nullable', 'string', 'max:50'],
            'items.*.target_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$today],
            'attachments' => ['array', 'max:'.(int) config('rfq.attachments.max_files', 5)],
            'attachments.*' => ['file', 'max:'.(int) config('rfq.attachments.max_kilobytes', 10240), 'extensions:'.implode(',', array_keys($types))],
            'consent' => ['accepted'],
        ], [
            'company_name.required' => 'Nama perusahaan wajib diisi.',
            'contact_name.required' => 'Nama kontak wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, dan tanda kurung.',
            'items.*.product_id.exists' => 'Produk tidak tersedia.',
            'items.*.product_name.required_without' => 'Pilih produk atau tuliskan nama produk.',
            'items.*.quantity.required' => 'Jumlah wajib diisi.',
            'items.*.quantity.gt' => 'Jumlah harus lebih dari 0.',
            'items.*.quantity.decimal' => 'Jumlah maksimal 3 angka desimal.',
            'items.*.target_date.after_or_equal' => 'Tanggal target tidak boleh di masa lalu.',
            'attachments.max' => 'Maksimal :max lampiran.',
            'attachments.*.max' => 'Ukuran lampiran maksimal '.((int) config('rfq.attachments.max_kilobytes', 10240) / 1024).' MB.',
            'attachments.*.extensions' => 'Jenis file tidak diizinkan. Gunakan: '.implode(', ', array_keys($types)).'.',
            'consent.accepted' => 'Mohon setujui penggunaan data untuk memproses permintaan ini.',
        ]);

        $inspected = [];
        foreach ($this->attachments as $index => $file) {
            $result = RfqAttachmentInspector::inspect($file);
            if ($result === null) {
                $this->addError("attachments.{$index}", 'Isi file "'.$file->getClientOriginalName().'" tidak sesuai jenisnya dan ditolak.');

                return;
            }
            $inspected[] = ['file' => $file, ...$result];
        }

        $ipHash = IpHasher::hash(request()->ip(), IpHasher::CONTEXT_RFQ);
        $this->errorMessage = SpamGuard::check('rfq', $this->website, $this->startedAt, $ipHash, $validated['email']);
        if ($this->errorMessage !== null) {
            return;
        }

        SpamGuard::hit('rfq', $ipHash, $validated['email']);
        $rfq = $submission->submit(
            [
                'company_name' => trim($validated['company_name']),
                'contact_name' => trim($validated['contact_name']),
                'email' => trim($validated['email']),
                'phone' => trim($validated['phone']),
                'country' => trim((string) $validated['country']) ?: null,
                'message' => trim((string) $validated['message']) ?: null,
                'source_url' => $this->sourceUrl,
                'ip_hash' => $ipHash,
            ],
            array_map(fn (array $item): array => [
                'product_id' => ($item['product_id'] ?? '') !== '' && $item['product_id'] !== null ? (int) $item['product_id'] : null,
                'product_name' => $item['product_name'] ?? null,
                'quantity' => (string) $item['quantity'],
                'unit' => $item['unit'] ?? null,
                'target_date' => $item['target_date'] ?? null,
            ], $validated['items']),
            $inspected,
        );

        session()->flash('rfq_number', $rfq->rfq_number);
        $this->redirectRoute('rfq.thanks');
    }

    public function render()
    {
        return view('livewire.site.rfq-form', [
            'allowedTypes' => implode(', ', array_map('strtoupper', array_keys(config('rfq.attachments.types', [])))),
            'maxMegabytes' => (int) config('rfq.attachments.max_kilobytes', 10240) / 1024,
            'maxFiles' => (int) config('rfq.attachments.max_files', 5),
            'maxItems' => (int) config('rfq.items.max', 10),
        ]);
    }

    /**
     * @return array{product_id: string, product_name: string, quantity: string, unit: string, target_date: string}
     */
    private function emptyItem(string $productId): array
    {
        return ['product_id' => $productId, 'product_name' => '', 'quantity' => '', 'unit' => '', 'target_date' => ''];
    }
}
