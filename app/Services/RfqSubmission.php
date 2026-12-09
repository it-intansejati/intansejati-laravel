<?php

namespace App\Services;

use App\Enums\AttachmentPurgeStatus;
use App\Enums\RfqStatus;
use App\Models\Product;
use App\Models\Rfq;
use App\Models\RfqActivity;
use App\Models\RfqAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Stores a public RFQ (08 §Workflow 1-3, §Strategi nomor RFQ, L6/L7):
 * one transaction for the RFQ, its item snapshots, attachments and the "created" activity.
 * The number is RFQ-YYYY-{id padded 6}: the row is inserted with a unique temporary value, then renumbered
 * from its AUTO_INCREMENT id inside the same transaction. The year is the business-time (Asia/Jakarta) year.
 */
class RfqSubmission
{
    public function __construct(private readonly StaffNotifier $notifier) {}

    /**
     * @param  array{company_name: string, contact_name: string, email: string, phone: string, country: ?string, message: ?string, source_url: ?string, ip_hash: ?string}  $customer
     * @param  list<array{product_id: ?int, product_name: ?string, quantity: string, unit: ?string, target_date: ?string}>  $items
     * @param  list<array{file: UploadedFile, extension: string, mime: string}>  $attachments  already inspected
     */
    public function submit(array $customer, array $items, array $attachments): Rfq
    {
        $storedPaths = [];
        $disk = Storage::disk(RfqAttachment::DISK);

        try {
            $rfq = DB::transaction(function () use ($customer, $items, $attachments, $disk, &$storedPaths): Rfq {
                $requestedAt = now();

                $rfq = Rfq::create([
                    ...$customer,
                    'rfq_number' => Str::lower(str_replace('-', '', (string) Str::uuid())),
                    'status' => RfqStatus::New,
                    'requested_at' => $requestedAt,
                ]);

                $year = $requestedAt->copy()->timezone(config('app.business_timezone'))->year;
                $rfq->update(['rfq_number' => sprintf('RFQ-%d-%06d', $year, $rfq->id)]);

                $products = Product::query()->published()->with('specifications')
                    ->whereKey(array_filter(array_column($items, 'product_id')))
                    ->get()->keyBy('id');

                foreach ($items as $item) {
                    $product = $item['product_id'] !== null ? $products->get($item['product_id']) : null;

                    $rfq->items()->create([
                        'product_id' => $product?->id,
                        'product_name' => $product?->name ?? trim((string) $item['product_name']),
                        'product_sku' => $product?->sku,
                        'quantity' => $item['quantity'],
                        'unit' => $item['unit'] !== null && trim($item['unit']) !== '' ? trim($item['unit']) : null,
                        'specifications_snapshot' => $product !== null && $product->specifications->isNotEmpty()
                            ? $product->specifications->map(fn ($spec): array => ['label' => $spec->label, 'value' => $spec->value, 'unit' => $spec->unit])->values()->all()
                            : null,
                        'target_date' => $item['target_date'] ?: null,
                    ]);
                }

                RfqActivity::create(['rfq_id' => $rfq->id, 'user_id' => null, 'activity_type' => RfqActivity::CREATED, 'new_value' => RfqStatus::New->value]);

                foreach ($attachments as $attachment) {
                    $storedName = Str::lower(Str::random(40)).'.'.$attachment['extension'];
                    $directory = $requestedAt->format('Y/m');
                    $path = $disk->putFileAs($directory, $attachment['file'], $storedName);
                    if ($path === false) {
                        throw new \RuntimeException('Attachment could not be stored.');
                    }
                    $storedPaths[] = $path;

                    $record = $rfq->attachments()->create([
                        'uploaded_by' => null,
                        'original_name' => self::safeOriginalName($attachment['file']->getClientOriginalName(), $attachment['extension']),
                        'stored_name' => $storedName,
                        'disk_path' => $path,
                        'mime_type' => $attachment['mime'],
                        'size_bytes' => (int) $attachment['file']->getSize(),
                        'checksum' => hash_file('sha256', (string) $attachment['file']->getRealPath()),
                        'purge_status' => AttachmentPurgeStatus::Retained,
                    ]);

                    RfqActivity::create(['rfq_id' => $rfq->id, 'user_id' => null, 'activity_type' => RfqActivity::ATTACHMENT_UPLOADED, 'new_value' => (string) $record->id]);
                }

                return $rfq;
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                $disk->delete($path);
            }

            throw $exception;
        }

        $this->notifier->rfqSubmitted($rfq);

        return $rfq;
    }

    /**
     * Keeps only the base name, strips control and path characters, and limits the length.
     */
    public static function safeOriginalName(string $name, string $extension): string
    {
        $base = pathinfo(str_replace('\\', '/', $name), PATHINFO_FILENAME);
        $base = trim((string) preg_replace('/[\x00-\x1F\x7F\/:*?"<>|]+/u', '', $base));

        return Str::limit($base !== '' ? $base : 'lampiran', 200, '').'.'.$extension;
    }
}
