Pesan kontak baru telah masuk melalui website.

Subjek  : {{ $contactMessage->subject ?: '(tanpa subjek)' }}
Diterima: {{ $contactMessage->created_at?->timezone(config('app.business_timezone'))->format('d-m-Y H:i') }} WIB

Buka pesan (perlu login): {{ route('admin.contact-messages.show', $contactMessage) }}

Email ini dikirim otomatis.
