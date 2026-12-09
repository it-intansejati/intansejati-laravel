<?php

namespace App\Models;

use Database\Factories\RfqActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only RFQ audit trail. Only created_at exists (spec 23 §4.27).
 */
#[Fillable(['rfq_id', 'user_id', 'activity_type', 'old_value', 'new_value', 'note'])]
class RfqActivity extends Model
{
    /** @use HasFactory<RfqActivityFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public const CREATED = 'created';

    public const STATUS_CHANGED = 'status_changed';

    public const ASSIGNED = 'assigned';

    public const INTERNAL_NOTE_ADDED = 'internal_note_added';

    public const ATTACHMENT_UPLOADED = 'attachment_uploaded';

    public const ATTACHMENT_REMOVED = 'attachment_removed';

    public const ATTACHMENT_DOWNLOADED = 'attachment_downloaded';

    public const EXPORTED = 'exported';

    public const CONTACTED_CUSTOMER = 'contacted_customer';

    public const ANONYMIZED = 'anonymized';

    public const ATTACHMENT_PURGED = 'attachment_purged';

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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
