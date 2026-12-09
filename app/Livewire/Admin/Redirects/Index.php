<?php

namespace App\Livewire\Admin\Redirects;

use App\Models\Redirect;
use App\Services\ActivityLogger;
use App\Support\RedirectRules;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Redirect rules for old (WordPress) URLs. Only GET is managed; serving them to visitors happens in Phase E.
 */
#[Layout('layouts.admin')]
#[Title('Redirect')]
class Index extends Component
{
    use WithPagination;

    private const METHOD = 'GET';

    #[Url(except: '')]
    public string $search = '';

    /** '' | 301 | 302 | 410 | inactive */
    #[Url(except: '')]
    public string $filter = '';

    /** null = form closed, 0 = new redirect, >0 = editing that redirect */
    #[Locked]
    public ?int $editingId = null;

    public string $old_url = '';

    public string $new_url = '';

    public int $status_code = 301;

    public bool $is_active = true;

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Redirect::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'filter'], true)) {
            $this->resetPage();
        }
    }

    /**
     * @return LengthAwarePaginator<int, Redirect>
     */
    #[Computed]
    public function redirects(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return Redirect::query()
            ->when(array_key_exists((int) $this->filter, RedirectRules::STATUS_CODES), fn ($query) => $query->where('status_code', (int) $this->filter))
            ->when($this->filter === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($inner) => $inner->where('old_url', 'like', $term)->orWhere('new_url', 'like', $term));
            })
            ->latest('id')
            ->paginate(25);
    }

    public function create(): void
    {
        $this->authorize('create', Redirect::class);
        $this->resetForm();
        $this->editingId = 0;
    }

    public function edit(int $redirectId): void
    {
        $redirect = Redirect::query()->findOrFail($redirectId);
        $this->authorize('update', $redirect);

        $this->resetForm();
        $this->editingId = $redirect->id;
        $this->old_url = $redirect->old_url;
        $this->new_url = (string) $redirect->new_url;
        $this->status_code = $redirect->status_code;
        $this->is_active = $redirect->is_active;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(ActivityLogger $activityLogger): void
    {
        abort_if($this->editingId === null, 400);
        $redirect = $this->editingId === 0 ? null : Redirect::query()->findOrFail($this->editingId);
        $redirect === null ? $this->authorize('create', Redirect::class) : $this->authorize('update', $redirect);

        $this->old_url = trim($this->old_url);
        $this->new_url = trim($this->new_url);
        $isGone = $this->status_code === 410;

        $this->validate([
            'old_url' => ['required', 'string', 'max:2048'],
            'new_url' => [$isGone ? 'nullable' : 'required', 'string', 'max:2048'],
            'status_code' => ['required', 'integer', Rule::in(array_keys(RedirectRules::STATUS_CODES))],
            'is_active' => ['boolean'],
        ], [
            'old_url.required' => 'URL lama wajib diisi.',
            'new_url.required' => 'URL tujuan wajib diisi untuk 301/302.',
        ]);

        $errors = array_filter([
            'old_url' => RedirectRules::oldUrlError($this->old_url) ?? RedirectRules::duplicateError($this->old_url, self::METHOD, $redirect?->id),
            'new_url' => $isGone ? null : RedirectRules::newUrlError($this->old_url, $this->new_url),
        ]);
        if ($errors !== []) {
            foreach ($errors as $field => $message) {
                $this->addError($field, $message);
            }

            return;
        }

        $attributes = [
            'old_url' => $this->old_url,
            'new_url' => $isGone ? null : $this->new_url,
            'method' => self::METHOD,
            'status_code' => $this->status_code,
            'is_active' => $this->is_active,
        ];

        try {
            if ($redirect === null) {
                $redirect = Redirect::create($attributes);
                $activityLogger->log('redirects.created', $redirect, ['status_code' => $redirect->status_code]);
                $this->notice = 'Redirect ditambahkan.';
            } else {
                $redirect->fill($attributes);
                $changed = array_values(array_diff(array_keys($redirect->getDirty()), ['updated_at', 'old_url_hash']));
                $redirect->save();
                if ($changed !== []) {
                    $activityLogger->log('redirects.updated', $redirect, ['fields' => $changed]);
                }
                $this->notice = 'Redirect disimpan.';
            }
        } catch (UniqueConstraintViolationException) {
            $this->addError('old_url', 'Redirect untuk URL ini baru saja dibuat pengguna lain.');

            return;
        }

        $this->resetForm();
        unset($this->redirects);
    }

    public function toggleActive(int $redirectId, ActivityLogger $activityLogger): void
    {
        $redirect = Redirect::query()->findOrFail($redirectId);
        $this->authorize('update', $redirect);

        $redirect->update(['is_active' => ! $redirect->is_active]);
        $activityLogger->log('redirects.updated', $redirect, ['fields' => ['is_active']]);

        $this->notice = $redirect->is_active ? 'Redirect diaktifkan.' : 'Redirect dinonaktifkan.';
        unset($this->redirects);
    }

    public function delete(int $redirectId, ActivityLogger $activityLogger): void
    {
        $redirect = Redirect::query()->findOrFail($redirectId);
        $this->authorize('delete', $redirect);

        $redirect->delete();
        $activityLogger->log('redirects.deleted', $redirect, ['old_url' => $redirect->old_url, 'status_code' => $redirect->status_code]);

        $this->notice = 'Redirect dihapus permanen.';
        unset($this->redirects);
    }

    public function render()
    {
        return view('livewire.admin.redirects.index', ['statusCodes' => RedirectRules::STATUS_CODES]);
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'old_url', 'new_url', 'status_code', 'is_active');
        $this->resetValidation();
    }
}
