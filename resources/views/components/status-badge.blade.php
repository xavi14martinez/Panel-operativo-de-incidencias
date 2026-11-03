@props(['status'])

@php
    $tones = [
        'abierta' => 'bg-sky-100 text-sky-900',
        'en_revision' => 'bg-indigo-100 text-indigo-900',
        'bloqueada' => 'bg-amber-100 text-amber-950',
        'resuelta' => 'bg-emerald-100 text-emerald-900',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium '.($tones[$status->value] ?? 'bg-slate-100 text-slate-800')]) }}>
    {{ $status->label() }}
</span>
