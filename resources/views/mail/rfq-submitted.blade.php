RFQ baru telah masuk melalui website.

Nomor   : {{ $rfq->rfq_number }}
Perusahaan: {{ $rfq->company_name }}
Diterima: {{ $rfq->requested_at->timezone(config('app.business_timezone'))->format('d-m-Y H:i') }} WIB

Buka detail (perlu login): {{ route('admin.rfqs.show', $rfq) }}

Email ini dikirim otomatis. Jangan meneruskan email ini ke pihak luar.
