@php
    $successMessage = session('success') ?? session('status');
    $errorMessage = session('error');
@endphp

@if ($successMessage)
    <div
        x-data="{ show: true }"
        x-show="show"
        class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
        role="status"
    >
        <span>{{ $successMessage }}</span>
        <button type="button" @click="show = false" class="rounded p-1 text-emerald-600 hover:bg-emerald-100" aria-label="បិទ">✕</button>
    </div>
@endif

@if ($errorMessage)
    <div
        x-data="{ show: true }"
        x-show="show"
        class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"
        role="alert"
    >
        <span>{{ $errorMessage }}</span>
        <button type="button" @click="show = false" class="rounded p-1 text-rose-600 hover:bg-rose-100" aria-label="បិទ">✕</button>
    </div>
@endif
