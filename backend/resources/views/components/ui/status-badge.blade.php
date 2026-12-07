@props([
    'label' => '—',
    'tone' => 'neutral',
    'size' => 'sm',
    'showDot' => true,
])

@php
    $toneClasses = match ($tone) {
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'danger' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'warning' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        default => 'bg-slate-100 text-slate-700 ring-slate-500/20',
    };

    $dotClasses = match ($tone) {
        'success' => 'bg-emerald-500',
        'danger' => 'bg-rose-500',
        'warning' => 'bg-amber-500',
        'info' => 'bg-sky-500',
        default => 'bg-slate-400',
    };

    $sizeClasses = $size === 'md' ? 'px-2.5 py-1 text-xs' : 'px-2 py-0.5 text-xs';
@endphp

<span class="inline-flex items-center gap-1.5 rounded-full font-medium ring-1 ring-inset {{ $toneClasses }} {{ $sizeClasses }}">
    @if ($showDot)
        <span class="h-1.5 w-1.5 rounded-full {{ $dotClasses }}"></span>
    @endif
    <span>{{ $label ?? '—' }}</span>
</span>
