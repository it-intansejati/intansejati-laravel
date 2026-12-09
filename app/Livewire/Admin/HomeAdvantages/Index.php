<?php

namespace App\Livewire\Admin\HomeAdvantages;

use App\Exceptions\MediaRuleViolation;
use App\Livewire\Concerns\PicksMedia;
use App\Models\Media;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\HomeAdvantages;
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
 * CMS form for the home page "Card Unggulan" section (D126).
 * Viewing needs pages.view; saving needs pages.update + pages.publish (changes go live at once);
 * uploading an image needs media.upload and goes through MediaLibrary::store().
 */
#[Layout('layouts.admin')]
#[Title('Card Unggulan')]
class Index extends Component
{
    use PicksMedia {
        pickMedia as assignPickedMedia;
    }
    use WithFileUploads;

    /** Pseudo-property for the media picker; the target card is $pickingCardIndex. */
    private const MEDIA_PICKER = 'card';

    public string $heading = '';

    public string $subheading = '';

    /** @var list<array{media_id: ?int, title: string, text: string}> */
    public array $cards = [];

    /** @var array<int, UploadedFile|null> New image per card index, stored as soon as it is chosen. */
    public array $cardUploads = [];

    public ?int $pickingCardIndex = null;

    public ?string $notice = null;

    public function mount(HomeAdvantages $advantages): void
    {
        Gate::authorize('pages.view');

        $this->fill($advantages->content());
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
    public function cardMedia(): Collection
    {
        return Media::query()->whereKey(array_filter(array_column($this->cards, 'media_id')))->get()->keyBy('id');
    }

    public function addCard(): void
    {
        Gate::authorize('pages.update');

        if (count($this->cards) >= HomeAdvantages::MAX_CARDS) {
            $this->addError('cards', 'Maksimal '.HomeAdvantages::MAX_CARDS.' card.');

            return;
        }

        $this->cards[] = ['media_id' => null, 'title' => '', 'text' => ''];
    }

    public function removeCard(int $index): void
    {
        Gate::authorize('pages.update');

        unset($this->cards[$index]);
        $this->cards = array_values($this->cards);
        $this->cardUploads = [];
        unset($this->cardMedia);
    }

    public function moveCard(int $index, string $direction): void
    {
        $cards = array_values($this->cards);
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if (isset($cards[$index], $cards[$target])) {
            [$cards[$index], $cards[$target]] = [$cards[$target], $cards[$index]];
        }

        $this->cards = $cards;
        $this->cardUploads = [];
    }

    /**
     * Stores a newly chosen card image in the Media Library right away and attaches it to the card.
     */
    public function updatedCardUploads(mixed $value, string $key): void
    {
        Gate::authorize('media.upload');

        $index = (int) $key;
        if (! isset($this->cards[$index])) {
            $this->cardUploads = [];

            return;
        }

        $this->validate(
            ["cardUploads.{$index}" => ['required', 'file', 'mimetypes:'.implode(',', array_keys(MediaLibrary::allowedTypes())), 'max:'.MediaLibrary::MAX_KILOBYTES]],
            [
                "cardUploads.{$index}.mimetypes" => 'Hanya JPG, PNG, atau WebP.',
                "cardUploads.{$index}.max" => 'Ukuran maksimal 5 MB.',
            ],
        );

        try {
            /** @var User $user */
            $user = Auth::user();
            $media = app(MediaLibrary::class)->store($this->cardUploads[$index], $user);
        } catch (MediaRuleViolation $exception) {
            $this->addError("cardUploads.{$index}", $exception->getMessage());

            return;
        } finally {
            unset($this->cardUploads[$index]);
        }

        $this->cards[$index]['media_id'] = (int) $media->id;
        unset($this->cardMedia);
    }

    public function openCardPicker(int $index): void
    {
        abort_unless(isset($this->cards[$index]), 404);

        $this->pickingCardIndex = $index;
        $this->openMediaPicker(self::MEDIA_PICKER);
    }

    public function pickMedia(int $mediaId): void
    {
        if ($this->pickingMediaFor !== self::MEDIA_PICKER) {
            $this->assignPickedMedia($mediaId);

            return;
        }

        $index = $this->pickingCardIndex;
        $this->pickingMediaFor = null;
        $this->pickingCardIndex = null;

        if ($index !== null && isset($this->cards[$index])) {
            $this->cards[$index]['media_id'] = Media::query()->whereKey($mediaId)->value('id');
            unset($this->cardMedia);
        }
    }

    public function clearCardImage(int $index): void
    {
        if (isset($this->cards[$index])) {
            $this->cards[$index]['media_id'] = null;
        }
    }

    public function save(HomeAdvantages $advantages, ActivityLogger $activityLogger): void
    {
        Gate::authorize('pages.update');
        Gate::authorize('pages.publish');

        $this->cards = array_values($this->cards);

        $validated = $this->validate(
            [
                'heading' => ['required', 'string', 'max:191'],
                'subheading' => ['nullable', 'string', 'max:500'],
                'cards' => ['array', 'max:'.HomeAdvantages::MAX_CARDS],
                'cards.*.title' => ['required', 'string', 'max:100'],
                'cards.*.text' => ['required', 'string', 'max:500'],
                'cards.*.media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            ],
            [
                'heading.required' => 'Judul wajib diisi.',
                'cards.*.title.required' => 'Judul card wajib diisi.',
                'cards.*.text.required' => 'Isi card wajib diisi.',
                'cards.*.media_id.exists' => 'Gambar tidak lagi tersedia di Media Library.',
            ],
            [
                'heading' => 'Judul',
                'subheading' => 'Sub judul',
                'cards.*.title' => 'Judul card',
                'cards.*.text' => 'Isi card',
            ],
        );

        if ($advantages->save($validated, Auth::id())) {
            $activityLogger->log('home_advantages.updated', null, ['cards' => count($validated['cards'])]);
            $this->notice = 'Card Unggulan disimpan dan langsung tampil di beranda.';
        } else {
            $this->notice = 'Tidak ada perubahan.';
        }

        $this->fill($advantages->content());
        unset($this->cardMedia);
    }

    public function render()
    {
        return view('livewire.admin.home-advantages.index');
    }

    /**
     * @return list<string>
     */
    protected function pickableMediaProperties(): array
    {
        return [self::MEDIA_PICKER];
    }
}
