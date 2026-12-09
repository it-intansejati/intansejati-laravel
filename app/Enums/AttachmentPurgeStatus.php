<?php

namespace App\Enums;

/**
 * rfq_attachments.purge_status (docs/architecture/22-schema-technical-design-correction.md §3.5).
 */
enum AttachmentPurgeStatus: string
{
    case Retained = 'retained';
    case PendingPurge = 'pending_purge';
    case PurgeFailed = 'purge_failed';
    case FileDeletedRecordPending = 'file_deleted_record_pending';
    case Purged = 'purged';

    public function allowsDownload(): bool
    {
        return $this === self::Retained;
    }
}
