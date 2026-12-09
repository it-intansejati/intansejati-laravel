<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rfq;
use App\Models\RfqAttachment;
use App\Services\RfqWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a private RFQ attachment (08 §Proteksi attachment): login, rfqs.download_attachment + data scope,
 * only while the file is retained, always as a download, and every download is recorded.
 */
class RfqAttachmentController extends Controller
{
    public function __invoke(Request $request, Rfq $rfq, RfqAttachment $attachment, RfqWorkflow $workflow): StreamedResponse
    {
        abort_unless((int) $attachment->rfq_id === (int) $rfq->id, 404);
        Gate::authorize('downloadAttachment', $rfq);
        abort_unless($attachment->purge_status->allowsDownload(), 410);

        $disk = Storage::disk(RfqAttachment::DISK);
        abort_unless($disk->exists($attachment->disk_path), 404);

        $workflow->recordAttachmentDownload($attachment, $request->user());

        return $disk->download($attachment->disk_path, $attachment->original_name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
