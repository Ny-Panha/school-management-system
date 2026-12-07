@props([
    'name',
    'title',
    'description' => null,
    'size' => 'md',
    'action' => '',
    'actionBinding' => null,
    'method' => 'POST',
    'submitLabel' => 'រក្សាទុក',
    'cancelLabel' => 'បោះបង់',
    'openOnError' => false,
])

@php
    $maxWidthClass = match ($size) {
        'sm' => 'max-w-md',
        'lg' => 'max-w-2xl',
        'xl' => 'max-w-4xl',
        default => 'max-w-lg',
    };

    $httpMethod = strtoupper($method);
    $reopen = $openOnError || (old('_modal') === $name && $errors->any());
@endphp

<div
    x-data="{ open: @json($reopen), submitting: false }"
    x-on:open-modal.window="if ($event.detail === @js($name)) { open = true; submitting = false; }"
    x-on:close-modal.window="if ($event.detail === @js($name) && !submitting) { open = false; }"
    x-on:keydown.escape.window="if (open && !submitting) { open = false; }"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-4"
    role="dialog"
    aria-modal="true"
>
    <div
        @click.outside="if (!submitting) open = false"
        class="w-full {{ $maxWidthClass }} rounded-2xl border border-slate-200 bg-white shadow-xl"
    >
        <div class="flex items-start justify-between border-b border-slate-200 px-6 py-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">{{ $title }}</h3>
                @if ($description)
                    <p class="mt-0.5 text-xs text-slate-500">{{ $description }}</p>
                @endif
            </div>
            <button
                type="button"
                @click="if (!submitting) open = false"
                class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                aria-label="បិទ"
            >
                ✕
            </button>
        </div>

        <form method="POST" @if ($actionBinding) :action="{{ $actionBinding }}" @else action="{{ $action }}" @endif @submit="submitting = true" class="p-6">
            @csrf
            @if (in_array($httpMethod, ['PUT', 'PATCH', 'DELETE'], true))
                @method($httpMethod)
            @endif
            <input type="hidden" name="_modal" value="{{ $name }}">

            @if (old('_modal') === $name && $errors->any())
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-4">
                {{ $slot }}
            </div>

            <div class="mt-6 flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                <button
                    type="button"
                    @click="if (!submitting) open = false"
                    :disabled="submitting"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                >
                    {{ $cancelLabel }}
                </button>
                <button
                    type="submit"
                    :disabled="submitting"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span x-show="!submitting">{{ $submitLabel }}</span>
                    <span x-show="submitting" x-cloak>កំពុងរក្សាទុក...</span>
                </button>
            </div>
        </form>
    </div>
</div>
