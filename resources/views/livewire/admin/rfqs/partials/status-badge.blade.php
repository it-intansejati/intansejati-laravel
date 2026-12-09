{{-- Expects: $status (App\Enums\RfqStatus) --}}
<span @class([
    'rounded-full px-2 py-0.5 text-xs',
    'bg-sky-100 text-sky-800' => $status === \App\Enums\RfqStatus::New,
    'bg-indigo-100 text-indigo-800' => $status === \App\Enums\RfqStatus::Reviewed,
    'bg-amber-100 text-amber-800' => $status === \App\Enums\RfqStatus::InProgress,
    'bg-violet-100 text-violet-800' => $status === \App\Enums\RfqStatus::Quoted,
    'bg-emerald-100 text-emerald-800' => $status === \App\Enums\RfqStatus::Closed,
    'bg-slate-200 text-slate-700' => in_array($status, [\App\Enums\RfqStatus::Rejected, \App\Enums\RfqStatus::Cancelled], true),
])>{{ $status->label() }}</span>
