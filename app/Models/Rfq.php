<?php

namespace App\Models;

use App\Enums\RfqStatus;
use Database\Factories\RfqFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * RFQ header. No soft delete and no CRUD delete (locked decision 17:111); removal only via the purge service.
 * rfq_number is assigned inside the submission transaction (spec 23 §8), never through model events.
 */
#[Fillable(['rfq_number', 'company_name', 'contact_name', 'email', 'phone', 'country', 'message', 'status', 'assigned_user_id', 'internal_notes', 'source_url', 'ip_hash', 'requested_at'])]
#[Hidden(['ip_hash'])]
class Rfq extends Model
{
    /** @use HasFactory<RfqFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RfqStatus::class,
            'requested_at' => 'datetime',
        ];
    }

    /**
     * Data scope (07:108-117): rfqs.view_all sees every RFQ including unassigned ones;
     * rfqs.view alone sees only RFQs assigned to the user; anyone else sees nothing.
     *
     * @param  Builder<Rfq>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->hasPermission('rfqs.view_all')) {
            return;
        }

        if ($user->hasPermission('rfqs.view')) {
            $query->where('assigned_user_id', $user->getKey());

            return;
        }

        $query->whereRaw('1 = 0');
    }

    public function isAssignedTo(User $user): bool
    {
        return $this->assigned_user_id !== null && (int) $this->assigned_user_id === (int) $user->getKey();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /**
     * @return HasMany<RfqItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(RfqItem::class);
    }

    /**
     * @return HasMany<RfqAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(RfqAttachment::class);
    }

    /**
     * @return HasMany<RfqActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(RfqActivity::class)->orderBy('created_at');
    }
}
