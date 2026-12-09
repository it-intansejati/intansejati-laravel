<?php

namespace App\Livewire\Admin\Rfqs;

use App\Enums\RfqStatus;
use App\Models\Rfq;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\RfqWorkflow;
use App\Support\CsvExport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * RFQ inbox. Every query goes through Rfq::visibleTo(), so Sales only ever see RFQs assigned to them.
 */
#[Layout('layouts.admin')]
#[Title('RFQ')]
class Index extends Component
{
    use WithPagination;

    public const EXPORT_LIMIT = 5000;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    /** '' = all, 'none' = without PIC, numeric = user id (only for users with rfqs.view_all) */
    #[Url(except: '')]
    public string $assignee = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Rfq::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'assignee'], true)) {
            $this->resetPage();
        }
    }

    #[Computed]
    public function canViewAll(): bool
    {
        return (bool) Auth::user()?->hasPermission('rfqs.view_all');
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function assigneeOptions(): Collection
    {
        return $this->canViewAll ? app(RfqWorkflow::class)->eligibleAssignees() : collect();
    }

    /**
     * @return LengthAwarePaginator<int, Rfq>
     */
    #[Computed]
    public function rfqs(): LengthAwarePaginator
    {
        return $this->filteredQuery()
            ->with('assignedUser:id,name')
            ->withCount('items')
            ->latest('requested_at')
            ->latest('id')
            ->paginate(20);
    }

    /**
     * CSV of the filtered list, limited to the user's data scope. Internal notes and messages are never exported.
     */
    public function export(RfqWorkflow $workflow, ActivityLogger $activityLogger): StreamedResponse
    {
        $this->authorize('export', Rfq::class);
        $user = Auth::user();

        $rfqs = $this->filteredQuery()
            ->with('assignedUser:id,name')
            ->withCount('items')
            ->latest('requested_at')
            ->latest('id')
            ->limit(self::EXPORT_LIMIT)
            ->get();

        $workflow->recordExport($rfqs->pluck('id'), $user);
        $activityLogger->log('rfqs.exported', null, [
            'count' => $rfqs->count(),
            'filters' => array_filter(['search' => trim($this->search) !== '', 'status' => $this->status, 'assignee' => $this->assignee]),
        ]);

        $timezone = config('app.business_timezone');

        return CsvExport::download(
            'rfq-'.now()->timezone($timezone)->format('Ymd-His').'.csv',
            ['Nomor RFQ', 'Tanggal (WIB)', 'Perusahaan', 'Kontak', 'Email', 'Telepon', 'Negara', 'Status', 'PIC', 'Jumlah item'],
            $rfqs,
            fn (Rfq $rfq): array => [
                $rfq->rfq_number,
                $rfq->requested_at->timezone($timezone)->format('Y-m-d H:i'),
                $rfq->company_name,
                $rfq->contact_name,
                $rfq->email,
                $rfq->phone,
                $rfq->country,
                $rfq->status->label(),
                $rfq->assignedUser?->name,
                $rfq->items_count,
            ],
        );
    }

    public function render()
    {
        return view('livewire.admin.rfqs.index', [
            'statusOptions' => collect(RfqStatus::cases())->mapWithKeys(fn (RfqStatus $status): array => [$status->value => $status->label()])->all(),
        ]);
    }

    /**
     * @return Builder<Rfq>
     */
    private function filteredQuery(): Builder
    {
        $search = trim($this->search);

        return Rfq::query()
            ->visibleTo(Auth::user())
            ->when(RfqStatus::tryFrom($this->status) !== null, fn (Builder $query) => $query->where('status', $this->status))
            ->when($this->canViewAll && $this->assignee === 'none', fn (Builder $query) => $query->whereNull('assigned_user_id'))
            ->when($this->canViewAll && ctype_digit($this->assignee), fn (Builder $query) => $query->where('assigned_user_id', (int) $this->assignee))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $inner) => $inner
                    ->where('rfq_number', 'like', $term)
                    ->orWhere('company_name', 'like', $term)
                    ->orWhere('contact_name', 'like', $term)
                    ->orWhere('email', 'like', $term));
            });
    }
}
