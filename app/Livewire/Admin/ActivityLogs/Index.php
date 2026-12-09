<?php

namespace App\Livewire\Admin\ActivityLogs;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\CsvExport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Read-only view of the append-only audit log. Nothing here can edit or delete entries.
 */
#[Layout('layouts.admin')]
#[Title('Log Aktivitas')]
class Index extends Component
{
    use WithPagination;

    public const EXPORT_LIMIT = 10000;

    /** Module prefix of the action, e.g. "pages" for "pages.updated". */
    #[Url(except: '')]
    public string $module = '';

    #[Url(except: '')]
    public string $causer = '';

    /** Business-time dates (Y-m-d), inclusive. */
    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $until = '';

    public ?int $expandedId = null;

    public function mount(): void
    {
        Gate::authorize('activity_logs.view');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['module', 'causer', 'from', 'until'], true)) {
            $this->expandedId = null;
            $this->resetPage();
        }
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function moduleOptions(): array
    {
        return ActivityLog::query()->distinct()->orderBy('action')->pluck('action')
            ->map(fn (string $action): string => explode('.', $action)[0])
            ->unique()->values()->all();
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function causerOptions(): Collection
    {
        return User::withTrashed()->whereIn('id', ActivityLog::query()->whereNotNull('causer_id')->distinct()->select('causer_id'))
            ->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return LengthAwarePaginator<int, ActivityLog>
     */
    #[Computed]
    public function logs(): LengthAwarePaginator
    {
        return $this->filteredQuery()->with(['causer' => fn ($query) => $query->withTrashed()->select('id', 'name')])
            ->latest('created_at')->latest('id')->paginate(30);
    }

    public function toggle(int $logId): void
    {
        $this->expandedId = $this->expandedId === $logId ? null : $logId;
    }

    public function export(ActivityLogger $activityLogger): StreamedResponse
    {
        Gate::authorize('activity_logs.export');
        $this->validateDates();

        $logs = $this->filteredQuery()->with(['causer' => fn ($query) => $query->withTrashed()->select('id', 'name')])
            ->latest('created_at')->latest('id')->limit(self::EXPORT_LIMIT)->get();
        $activityLogger->log('activity_logs.exported', null, [
            'count' => $logs->count(),
            'filters' => array_filter(['module' => $this->module, 'causer' => $this->causer, 'from' => $this->from, 'until' => $this->until]),
        ]);

        $timezone = config('app.business_timezone');

        return CsvExport::download(
            'log-aktivitas-'.now()->timezone($timezone)->format('Ymd-His').'.csv',
            ['Waktu (WIB)', 'Aksi', 'Pengguna', 'Subjek', 'ID subjek', 'Detail', 'IP (disamarkan)'],
            $logs,
            fn (ActivityLog $log): array => [
                $log->created_at?->timezone($timezone)->format('Y-m-d H:i:s'),
                $log->action,
                $log->causer?->name,
                $log->subject_type,
                $log->subject_id,
                $log->properties === null ? null : json_encode($log->properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                $log->ip_address_masked,
            ],
        );
    }

    public function render()
    {
        return view('livewire.admin.activity-logs.index');
    }

    private function validateDates(): void
    {
        $this->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
    }

    /**
     * @return Builder<ActivityLog>
     */
    private function filteredQuery(): Builder
    {
        $timezone = config('app.business_timezone');
        $from = $this->parseDate($this->from)?->startOfDay()->utc();
        $until = $this->parseDate($this->until)?->endOfDay()->utc();

        return ActivityLog::query()
            ->when($this->module !== '' && preg_match('/^[a-z_]+$/', $this->module) === 1, fn (Builder $query) => $query->where('action', 'like', $this->module.'.%'))
            ->when(ctype_digit($this->causer), fn (Builder $query) => $query->where('causer_id', (int) $this->causer))
            ->when($this->causer === 'system', fn (Builder $query) => $query->whereNull('causer_id'))
            ->when($from !== null, fn (Builder $query) => $query->where('created_at', '>=', $from))
            ->when($until !== null, fn (Builder $query) => $query->where('created_at', '<=', $until));
    }

    private function parseDate(string $value): ?Carbon
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $date = Carbon::createFromFormat('Y-m-d', $value, config('app.business_timezone'));

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }
}
