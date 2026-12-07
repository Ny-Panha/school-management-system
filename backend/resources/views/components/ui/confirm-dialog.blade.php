@props([
    'name' => 'confirm-action',
    'title' => 'បញ្ជាក់សកម្មភាព',
    'message' => 'តើអ្នកប្រាកដថាចង់បន្តសកម្មភាពនេះមែនទេ?',
    'variant' => 'danger',
    'confirmLabel' => 'យល់ព្រម',
    'cancelLabel' => 'បោះបង់',
    'method' => 'DELETE',
    'requireReason' => false,
    'reasonField' => 'reason',
    'reasonLabel' => 'មូលហេតុ',
])

@php
    $confirmBtnClass = match ($variant) {
        'warning' => 'bg-amber-600 hover:bg-amber-700 text-white',
        'primary' => 'bg-indigo-600 hover:bg-indigo-700 text-white',
        default => 'bg-rose-600 hover:bg-rose-700 text-white',
    };
@endphp

<div
    x-data="{
        open: false,
        processing: false,
        action: '',
        title: @js($title),
        message: @js($message),
        confirmLabel: @js($confirmLabel),
        reason: '',
    }"
    x-on:open-confirm.window="
        if ($event.detail && ($event.detail.name ?? 'confirm-action') === @js($name)) {
            action = $event.detail.action || '';
            title = $event.detail.title || @js($title);
            message = $event.detail.message || @js($message);
            confirmLabel = $event.detail.confirmLabel || @js($confirmLabel);
            reason = '';
            processing = false;
            open = true;
        }
    "
    x-on:keydown.escape.window="if (open && !processing) open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
    role="dialog"
    aria-modal="true"
>
    <div @click.outside="if (!processing) open = false" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
        <h3 class="text-base font-bold text-slate-900" x-text="title"></h3>
        <p class="mt-2 text-sm text-slate-600" x-text="message"></p>

        <form method="POST" :action="action" @submit="processing = true" class="mt-4">
            @csrf
            @if (in_array(strtoupper($method), ['PUT', 'PATCH', 'DELETE'], true))
                @method(strtoupper($method))
            @endif

            @if ($requireReason)
                <div class="mb-4">
                    <label class="mb-1 block text-sm font-medium text-slate-700">{{ $reasonLabel }}</label>
                    <textarea
                        name="{{ $reasonField }}"
                        x-model="reason"
                        rows="3"
                        placeholder="បញ្ជាក់មូលហេតុ..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                    ></textarea>
                    <p x-show="reason.trim() === ''" class="mt-1 text-xs text-rose-600">សូមបញ្ចូលមូលហេតុ</p>
                </div>
            @endif

            <div class="mt-5 flex justify-end gap-2.5">
                <button
                    type="button"
                    @click="if (!processing) open = false"
                    :disabled="processing"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                >
                    {{ $cancelLabel }}
                </button>
                <button
                    type="submit"
                    :disabled="processing || (@json((bool) $requireReason) && reason.trim() === '')"
                    class="rounded-lg px-4 py-2 text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-60 {{ $confirmBtnClass }}"
                >
                    <span x-show="!processing" x-text="confirmLabel"></span>
                    <span x-show="processing" x-cloak>កំពុងដំណើរការ...</span>
                </button>
            </div>
        </form>
    </div>
</div>
