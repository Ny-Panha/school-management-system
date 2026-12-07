@props([
    'label',
    'value' => '0',
    'helperText' => null,
    'tone' => 'default',
])

@php
    $accent = match ($tone) {
        'success' => 'border-l-emerald-500',
        'warning' => 'border-l-amber-500',
        'danger' => 'border-l-rose-500',
        'info' => 'border-l-sky-500',
        default => 'border-l-indigo-600',
    };
@endphp

<div class="rounded-xl border border-slate-200 border-l-4 {{ $accent }} bg-white p-5 shadow-xs">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">{{ $value }}</p>
            @if ($helperText)
                <p class="mt-1 text-xs text-slate-500">{{ $helperText }}</p>
            @endif
        </div>
        @isset($icon)
            <div class="rounded-lg bg-slate-100 p-2.5 text-slate-600">
                {{ $icon }}
            </div>
        @endisset
    </div>
</div>
