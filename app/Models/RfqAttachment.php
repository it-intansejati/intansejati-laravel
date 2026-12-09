<?php

namespace App\Models;

use App\Enums\AttachmentPurgeStatus;
use Database\Factories\RfqAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Private RFQ attachment metadata; the file lives on the rfq_private disk.
 */
#[Fillable(['rfq_id', 'uploaded_by', 'original_name', 'stored_name', 'disk_path', 'mime_type', 'size_bytes', 'checksum', 'purge_status', 'purge_attempted_at'])]
class RfqAttachment extends Model
{
    /** @use HasFactory<RfqAttachmentFactory> */
    use HasFactory;

    public const DISK = 'rfq_private';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purge_status' => AttachmentPurgeStatus::class,
            'purge_attempted_at' => 'datetime',
            'size_bytes' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Rfq, $this>
     */
    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
