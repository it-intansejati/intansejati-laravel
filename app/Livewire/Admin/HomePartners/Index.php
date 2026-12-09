<?php

namespace App\Livewire\Admin\HomePartners;

use App\Exceptions\MediaRuleViolation;
use App\Livewire\Concerns\PicksMedia;
use App\Models\Media;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\HomePartners;
use App\Services\MediaLibrary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * CMS form for the home page "Partner Kami" logo strip (D127).
 * Viewing needs pages.view; saving needs pages.update + pages.publish (changes go live at once);
 * uploading a logo needs media.upload and goes through MediaLibrary::store().
 */
#[Layout('layouts.admin')]
#[Title('Partner Kami')]
class Index extends Component
{
    use PicksMedia {
        pickMedia as assignPickedMedia;
    }
    use WithFileUploads;

    /** Pseudo-property for the media picker; the target logo is $pickingLogoIndex. */
    private const MEDIA_PICKER = 'logo';

    public string $heading = '';

    public string $subheading = '';

    /** @var list<array{media_id: ?int, name: string}> */
    public array $logos = [];

    /** @var array<int, UploadedFile|null> New image per logo index, stored as soon as it is chosen. */
    public array $logoUploads = [];

    public ?int $pickingLogoIndex = null;

    public ?string $notice = null;

    public function mount(HomePartners $partners): void
    {
        Gate::authorize('pages.view');

        $this->fill($partners->content());
    }

    #[Computed]
    public function canManage(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->can('pages.update') && $user->can('pages.publish');
    }

    #[Computed]
    public function canUpload(): bool
    {
        return (bool) Auth::user()?->can('media.upload');
    }

    /**
     * @return Collection<int, Media>
     */
    #[Computed]
    public function logoMedia(): Collection
    {
        return Media::query()->whereKey(array_filter(array_column($this->logos, 'media_id')))->get()->keyBy('id');
    }

    public function addLogo(): void
    {
        Gate::authorize('pages.update');

        if (count($this->logos) >= HomePartners::MAX_LOGOS) {
            $this->addError('logos', 'Maksimal '.HomePartners::MAX_LOGOS.' logo.');

            return;
        }

        $this->logos[] = ['media_id' => null, 'name' => ''];
    }

    public function removeLogo(int $index): void
    {
        Gate::authorize('pages.update');

        unset($this->logos[$index]);
        $this->logos = array_values($this->logos);
        $this->logoUploads = [];
        unset($this->logoMedia);
    }

    public function moveLogo(int $index, string $direction): void
    {
        $logos = array_values($this->logos);
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if (isset($logos[$index], $logos[$target])) {
            [$logos[$index], $logos[$target]] = [$logos[$target], $logos[$index]];
        }

        $this->logos = $logos;
        $this->logoUploads = [];
    }

    /**
     * Stores a newly chosen logo in the Media Library right away and attaches it to the slot.
     */
    public function updatedLogoUploads(mixed $value, string $key): void
    {
        Gate::authorize('media.upload');

        $index = (int) $key;
        if (! isset($this->logos[$index])) {
            $this->logoUploads = [];

            return;
        }

        $this->validate(
            ["logoUploads.{$index}" => ['required', 'file', 'mimetypes:'.implode(',', array_keys(MediaLibrary::allowedTypes())), 'max:'.MediaLibrary::MAX_KILOBYTES]],
            [
                "logoUploads.{$index}.mimetypes" => 'Hanya JPG, PNG, atau WebP.',
                "logoUploads.{$index}.max" => 'Ukuran maksimal 5 MB.',
            ],
        );

        try {
            /** @var User $user */
            $user = Auth::user();
            $media = app(MediaLibrary::class)->store($this->logoUploads[$index], $user);
        } catch (MediaRuleViolation $exception) {
            $this->addError("logoUploads.{$index}", $exception->getMessage());

            return;
        } finally {
            unset($this->logoUploads[$index]);
        }

        $this->logos[$index]['media_id'] = (int) $media->id;
        unset($this->logoMedia);
    }

    public function openLogoPicker(int $index): void
    {
        abort_unless(isset($this->logos[$index]), 404);

        $this->pickingLogoIndex = $index;
        $this->openMediaPicker(self::MEDIA_PICKER);
    }

    public function pickMedia(int $mediaId): void
    {
        if ($this->pickingMediaFor !== self::MEDIA_PICKER) {
            $this->assignPickedMedia($mediaId);

            return;
        }

        $index = $this->pickingLogoIndex;
        $this->pickingMediaFor = null;
        $this->pickingLogoIndex = null;

        if ($index !== null && isset($this->logos[$index])) {
            $this->logos[$index]['media_id'] = Media::query()->whereKey($mediaId)->value('id');
            unset($this->logoMedia);
        }
    }

    public function save(HomePartners $partners, ActivityLogger $activityLogger): void
    {
        Gate::authorize('pages.update');
        Gate::authorize('pages.publish');

        $this->logos = array_values($this->logos);

        $validated = $this->validate(
            [
                'heading' => ['required', 'string', 'max:191'],
                'subheading' => ['nullable', 'string', 'max:500'],
                'logos' => ['array', 'max:'.HomePartners::MAX_LOGOS],
                'logos.*.media_id' => ['required', 'integer', Rule::exists('media', 'id')],
                'logos.*.name' => ['nullable', 'string', 'max:100'],
            ],
            [
                'heading.required' => 'Judul wajib diisi.',
                'logos.*.media_id.required' => 'Unggah atau pilih logo, atau hapus kolom ini.',
                'logos.*.media_id.exists' => 'Logo tidak lagi tersedia di Media Library.',
            ],
            [
                'heading' => 'Judul',
                'subheading' => 'Sub judul',
                'logos.*.name' => 'Nama partner',
            ],
        );

        if ($partners->save($validated, Auth::id())) {
            $activityLogger->log('home_partners.updated', null, ['logos' => count($validated['logos'])]);
            $this->notice = 'Partner Kami disimpan dan langsung tampil di beranda.';
        } else {
            $this->notice = 'Tidak ada perubahan.';
        }

        $this->fill($partners->content());
        unset($this->logoMedia);
    }

    public function render()
    {
        return view('livewire.admin.home-partners.index');
    }

    /**
     * @return list<string>
     */
    protected function pickableMediaProperties(): array
    {
        return [self::MEDIA_PICKER];
    }
}
