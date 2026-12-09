<?php

namespace App\Livewire\Admin\Media;

use App\Exceptions\MediaRuleViolation;
use App\Models\Media;
use App\Models\User;
use App\Services\MediaLibrary;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Media')]
class Index extends Component
{
    use WithFileUploads, WithPagination;

    public const MAX_FILES_PER_UPLOAD = 10;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $type = '';

    /** @var array<int, TemporaryUploadedFile> */
    public array $uploads = [];

    public ?int $editingId = null;

    public string $alt_text = '';

    public string $caption = '';

    public ?string $notice = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Media::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'type'], true)) {
            $this->resetPage();
        }
    }

    /**
     * @return LengthAwarePaginator<int, Media>
     */
    #[Computed]
    public function items(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return Media::query()
            ->when($this->type !== '', fn ($query) => $query->where('mime_type', $this->type))
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($inner) => $inner->where('original_name', 'like', $term)
                    ->orWhere('alt_text', 'like', $term)
                    ->orWhere('caption', 'like', $term));
            })
            ->latest('id')
            ->paginate(24);
    }

    #[Computed]
    public function editing(): ?Media
    {
        return $this->editingId === null ? null : Media::query()->find($this->editingId);
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function editingUsages(): array
    {
        return $this->editing === null ? [] : app(MediaLibrary::class)->usages($this->editing);
    }

    public function saveUploads(MediaLibrary $library): void
    {
        $this->authorize('create', Media::class);
        $this->reset('notice', 'errorMessage');

        $mimes = implode(',', array_unique([...array_values(MediaLibrary::allowedTypes()), 'jpeg']));
        $this->validate(
            [
                'uploads' => ['required', 'array', 'max:'.self::MAX_FILES_PER_UPLOAD],
                'uploads.*' => ['file', 'mimes:'.$mimes, 'mimetypes:'.implode(',', array_keys(MediaLibrary::allowedTypes())), 'max:'.MediaLibrary::MAX_KILOBYTES],
            ],
            [
                'uploads.required' => 'Pilih minimal satu gambar.',
                'uploads.max' => 'Maksimal '.self::MAX_FILES_PER_UPLOAD.' file per unggahan.',
                'uploads.*.mimes' => 'Hanya JPG, PNG, atau WebP.',
                'uploads.*.mimetypes' => 'Hanya JPG, PNG, atau WebP.',
                'uploads.*.max' => 'Ukuran maksimal 5 MB per file.',
            ],
        );

        $stored = 0;
        $failures = [];

        foreach ($this->uploads as $upload) {
            try {
                $library->store($upload, $this->actor());
                $stored++;
            } catch (MediaRuleViolation $exception) {
                $failures[] = $upload->getClientOriginalName().': '.$exception->getMessage();
            }
        }

        $this->uploads = [];
        $this->resetPage();
        unset($this->items);

        if ($stored > 0) {
            $this->notice = "{$stored} gambar diunggah. Lengkapi teks alternatif (alt) agar aksesibel.";
        }

        if ($failures !== []) {
            $this->errorMessage = implode(' ', $failures);
        }
    }

    public function edit(int $mediaId): void
    {
        $media = Media::query()->findOrFail($mediaId);
        $this->authorize('view', $media);

        $this->resetValidation();
        $this->editingId = $media->id;
        $this->alt_text = (string) $media->alt_text;
        $this->caption = (string) $media->caption;
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'alt_text', 'caption');
    }

    public function saveDetails(MediaLibrary $library): void
    {
        $media = Media::query()->findOrFail($this->editingId);
        $this->authorize('update', $media);

        $validated = $this->validate([
            'alt_text' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:500'],
        ]);

        $library->updateDetails($media, [
            'alt_text' => trim($validated['alt_text']) ?: null,
            'caption' => trim($validated['caption']) ?: null,
        ]);

        $this->notice = 'Detail media disimpan.';
        $this->errorMessage = null;
        $this->cancelEdit();
        unset($this->items);
    }

    public function delete(int $mediaId, MediaLibrary $library): void
    {
        $media = Media::query()->findOrFail($mediaId);
        $this->authorize('delete', $media);
        $this->reset('notice', 'errorMessage');

        try {
            $library->delete($media);
            $this->notice = 'Media dihapus.';
            if ($this->editingId === $mediaId) {
                $this->cancelEdit();
            }
        } catch (MediaRuleViolation $exception) {
            $this->errorMessage = $exception->getMessage();
        }

        unset($this->items);
    }

    public function render()
    {
        return view('livewire.admin.media.index');
    }

    private function actor(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
