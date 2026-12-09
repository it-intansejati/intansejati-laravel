<?php

namespace App\Livewire\Admin\ContactMessages;

use App\Models\ContactMessage;
use App\Services\ActivityLogger;
use App\Support\CsvExport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.admin')]
#[Title('Pesan Kontak')]
class Index extends Component
{
    use WithPagination;

    public const EXPORT_LIMIT = 5000;

    #[Url(except: '')]
    public string $search = '';

    /** new | read | handled | spam | trashed | '' (all except spam) */
    #[Url(except: '')]
    public string $status = '';

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorize('viewAny', ContactMessage::class);
        $this->notice = session('status');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    /**
     * @return LengthAwarePaginator<int, ContactMessage>
     */
    #[Computed]
    public function messages(): LengthAwarePaginator
    {
        return $this->filteredQuery()->with('handler:id,name')->latest()->latest('id')->paginate(20);
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function counts(): array
    {
        return ContactMessage::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')
            ->map(fn ($total): int => (int) $total)->all();
    }

    public function delete(int $messageId, ActivityLogger $activityLogger): void
    {
        $message = ContactMessage::query()->findOrFail($messageId);
        $this->authorize('delete', $message);

        $message->delete();
        $activityLogger->log('contact_messages.deleted', $message, ['status' => $message->status]);

        $this->notice = 'Pesan dihapus dan dapat dipulihkan dari filter "Terhapus".';
        unset($this->messages, $this->counts);
    }

    public function restore(int $messageId, ActivityLogger $activityLogger): void
    {
        $message = ContactMessage::onlyTrashed()->findOrFail($messageId);
        $this->authorize('restore', $message);

        $message->restore();
        $activityLogger->log('contact_messages.restored', $message);

        $this->notice = 'Pesan dipulihkan.';
        unset($this->messages, $this->counts);
    }

    /**
     * CSV of the filtered list (without IP hash or source URL).
     */
    public function export(ActivityLogger $activityLogger): StreamedResponse
    {
        $this->authorize('export', ContactMessage::class);

        $messages = $this->filteredQuery()->with('handler:id,name')->latest()->latest('id')->limit(self::EXPORT_LIMIT)->get();
        $activityLogger->log('contact_messages.exported', null, [
            'count' => $messages->count(),
            'filters' => array_filter(['search' => trim($this->search) !== '', 'status' => $this->status]),
        ]);

        $timezone = config('app.business_timezone');

        return CsvExport::download(
            'pesan-kontak-'.now()->timezone($timezone)->format('Ymd-His').'.csv',
            ['Diterima (WIB)', 'Nama', 'Email', 'Telepon', 'Subjek', 'Pesan', 'Status', 'Ditangani oleh'],
            $messages,
            fn (ContactMessage $message): array => [
                $message->created_at?->timezone($timezone)->format('Y-m-d H:i'),
                $message->name,
                $message->email,
                $message->phone,
                $message->subject,
                $message->message,
                $message->statusLabel(),
                $message->handler?->name,
            ],
        );
    }

    public function render()
    {
        return view('livewire.admin.contact-messages.index');
    }

    /**
     * Spam is hidden from the default view and only shown when filtered explicitly.
     *
     * @return Builder<ContactMessage>
     */
    private function filteredQuery(): Builder
    {
        $search = trim($this->search);

        return ContactMessage::query()
            ->when($this->status === 'trashed', fn (Builder $query) => $query->onlyTrashed())
            ->when($this->status === '', fn (Builder $query) => $query->where('status', '!=', ContactMessage::STATUS_SPAM))
            ->when(array_key_exists($this->status, ContactMessage::statusOptions()), fn (Builder $query) => $query->where('status', $this->status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('subject', 'like', $term));
            });
    }
}
