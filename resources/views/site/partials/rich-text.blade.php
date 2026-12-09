{{-- Expects: $html (stored, already sanitised). It is sanitised again on output as defence in depth (D41). --}}
@php($clean = \App\Support\HtmlSanitizer::clean($html))
@if ($clean)
    <div class="prose-site max-w-none text-slate-700">{!! $clean !!}</div>
@endif
