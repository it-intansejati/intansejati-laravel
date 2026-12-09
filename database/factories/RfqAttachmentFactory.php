<?php

namespace Database\Factories;

use App\Enums\AttachmentPurgeStatus;
use App\Models\Rfq;
use App\Models\RfqAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<RfqAttachment>
 */
class RfqAttachmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $storedName = Str::lower(Str::random(40)).'.pdf';

        return [
            'rfq_id' => Rfq::factory(),
            'uploaded_by' => null,
            'original_name' => fake()->word().'.pdf',
            'stored_name' => $storedName,
            'disk_path' => 'rfq/'.$storedName,
            'mime_type' => 'application/pdf',
            'size_bytes' => fake()->numberBetween(10_000, 5_000_000),
            'checksum' => hash('sha256', $storedName),
            'purge_status' => AttachmentPurgeStatus::Retained,
            'purge_attempted_at' => null,
        ];
    }
}
