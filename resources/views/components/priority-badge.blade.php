@props(['priority'])

@php
    $tones = [
        'baja' => 'bg-slate-100 text-slate-700',
        'media' => 'bg-blue-50 text-blue-800',
        'alta' => 'bg-orange-100 text-orange-900',
        'critica' => 'bg-red-100 text-red-900',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium '.($tones[$priority->value] ?? 'bg-slate-100')]) }}>
    {{ $priority->label() }}
</span>
