<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\IpAddress;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Writes append-only general audit entries to activity_logs (AD-17, 11:67-69).
 * RFQ lifecycle events belong in rfq_activities instead.
 */
class ActivityLogger
{
    public function __construct(private readonly Request $request) {}

    /**
     * @param  array<string, mixed>  $properties  Non-sensitive context only; never passwords or secrets.
     */
    public function log(
        string $action,
        ?Model $subject = null,
        array $properties = [],
        ?string $description = null,
        ?User $causer = null,
    ): ActivityLog {
        $causer ??= $this->request->user();

        return ActivityLog::create([
            'causer_id' => $causer?->getKey(),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'action' => $action,
            'description' => $description !== null ? Str::limit($description, 497) : null,
            'properties' => $properties === [] ? null : $properties,
            'ip_address_masked' => IpAddress::mask($this->request->ip()),
            'user_agent' => Str::limit((string) $this->request->userAgent(), 497, '...') ?: null,
        ]);
    }
}
