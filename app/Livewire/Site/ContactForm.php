<?php

namespace App\Livewire\Site;

use App\Services\ContactSubmission;
use App\Support\IpHasher;
use App\Support\SpamGuard;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ContactForm extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $subject = '';

    public string $message = '';

    public bool $consent = false;

    /** Honeypot: hidden from people, filled in by naive bots. */
    public string $website = '';

    #[Locked]
    public int $startedAt = 0;

    #[Locked]
    public ?string $sourceUrl = null;

    public bool $sent = false;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->startedAt = now()->timestamp;
        $this->sourceUrl = mb_substr(url()->current(), 0, 2048);
    }

    public function submit(ContactSubmission $submission): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'string', 'email:rfc', 'max:191'],
            'phone' => ['nullable', 'string', 'max:50', 'regex:/^[0-9+\-\s().]*$/'],
            'subject' => ['nullable', 'string', 'max:191'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'consent' => ['accepted'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, dan tanda kurung.',
            'message.required' => 'Pesan wajib diisi.',
            'message.min' => 'Pesan minimal 10 karakter.',
            'consent.accepted' => 'Mohon setujui penggunaan data untuk menanggapi pesan Anda.',
        ]);

        $ipHash = IpHasher::hash(request()->ip(), IpHasher::CONTEXT_CONTACT);
        $this->errorMessage = SpamGuard::check('contact', $this->website, $this->startedAt, $ipHash, $validated['email']);
        if ($this->errorMessage !== null) {
            return;
        }

        SpamGuard::hit('contact', $ipHash, $validated['email']);
        $submission->submit([
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'phone' => trim((string) $validated['phone']) ?: null,
            'subject' => trim((string) $validated['subject']) ?: null,
            'message' => trim($validated['message']),
            'source_url' => $this->sourceUrl,
            'ip_hash' => $ipHash,
        ]);

        $this->reset('name', 'email', 'phone', 'subject', 'message', 'consent');
        $this->sent = true;
    }

    public function render()
    {
        return view('livewire.site.contact-form');
    }
}
