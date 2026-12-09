<?php

namespace Tests\Unit;

use App\Enums\AttachmentPurgeStatus;
use App\Enums\RfqStatus;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class RfqStatusTest extends TestCase
{
    #[Test]
    public function stored_values_are_snake_case_keys(): void
    {
        $this->assertSame(
            ['new', 'reviewed', 'in_progress', 'quoted', 'closed', 'rejected', 'cancelled'],
            array_map(fn (RfqStatus $status): string => $status->value, RfqStatus::cases()),
        );
        $this->assertSame('In Progress', RfqStatus::InProgress->label());
    }

    #[Test]
    public function transitions_follow_document_08(): void
    {
        $this->assertTrue(RfqStatus::New->canTransitionTo(RfqStatus::Reviewed));
        $this->assertTrue(RfqStatus::Quoted->canTransitionTo(RfqStatus::Closed));
        $this->assertTrue(RfqStatus::InProgress->canTransitionTo(RfqStatus::Cancelled));
        $this->assertFalse(RfqStatus::New->canTransitionTo(RfqStatus::Quoted));
        $this->assertFalse(RfqStatus::Reviewed->canTransitionTo(RfqStatus::New));

        foreach ([RfqStatus::Closed, RfqStatus::Rejected, RfqStatus::Cancelled] as $terminal) {
            $this->assertTrue($terminal->isTerminal());
        }
    }

    #[Test]
    public function only_retained_attachments_can_be_downloaded(): void
    {
        foreach (AttachmentPurgeStatus::cases() as $status) {
            $this->assertSame($status === AttachmentPurgeStatus::Retained, $status->allowsDownload(), $status->value);
        }
    }
}
