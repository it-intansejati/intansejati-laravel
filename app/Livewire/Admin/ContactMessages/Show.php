<?php

namespace App\Livewire\Admin\ContactMessages;

use App\Models\ContactMessage;
use App\Services\ActivityLogger;
use App\Services\ContactMessageInbox;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.admin')]
class Show extends Component
{
    #[Locked]
    public int $messageId;

    public ?string $notice = null;

    public function mount(ContactMessage $message, ContactMessageInbox $inbox): void
    {
        $this->authorize('view', $message);

        $this->messageId = $message->id;
        $inbox->markReadOnOpen($message, Auth::user());
    }

    #[Computed]
    public function message(): ContactMessage
    {
        return ContactMessage::query()->with('handler:id,name')->findOrFail($this->messageId);
    }

    public function setStatus(string $status, ContactMessageInbox $inbox): void
    {
        $message = $this->message;
        $this->authorize('update', $message);
        abort_unless(array_key_exists($status, ContactMessage::statusOptions()), 422);

        $this->notice = $inbox->changeStatus($message, $status, Auth::user())
            ? 'Status diubah menjadi '.ContactMessage::statusOptions()[$status].'.'
            : null;
        unset($this->message);
    }

    public function delete(ActivityLogger $activityLogger): void
    {
        $message = $this->message;
        $this->authorize('delete', $message);

        $message->delete();
        $activityLogger->log('contact_messages.deleted', $message, ['status' => $message->status]);

        session()->flash('status', 'Pesan dihapus dan dapat dipulihkan dari filter "Terhapus".');
        $this->redirectRoute('admin.contact-messages.index');
    }

    public function render()
    {
        return view('livewire.admin.contact-messages.show')->title('Pesan Kontak');
    }
}
