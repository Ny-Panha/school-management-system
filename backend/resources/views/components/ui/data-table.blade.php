@props([
    'paginator' => null,
    'searchName' => 'search',
    'searchValue' => request('search', ''),
    'searchPlaceholder' => 'ស្វែងរក...',
    'actionUrl' => url()->current(),
    'hasFilters' => false,
    'emptyTitle' => 'មិនមានទិន្នន័យទេ',
    'emptyDescription' => 'មិនមានលទ្ធផលត្រូវនឹងការស្វែងរករបស់អ្នក',
])

@php
    $isEmpty = $paginator ? $paginator->isEmpty() : false;
    $activeSearch = trim((string) $searchValue) !== '';
    $showClear = $hasFilters || $activeSearch;
@endphp

<div class="rounded-xl border border-slate-200 bg-white shadow-xs">
    <!-- Toolbar -->
    <form method="GET" action="{{ $actionUrl }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-1 flex-wrap items-center gap-2.5">
            <div class="relative w-full sm:max-w-xs">
                <input
                    type="text"
                    name="{{ $searchName }}"
                    value="{{ $searchValue }}"
                    placeholder="{{ $searchPlaceholder }}"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                >
            </div>

            @isset($filters)
                {{ $filters }}
            @endisset

            <button
                type="submit"
                class="rounded-lg bg-slate-800 px-3.5 py-2 text-sm font-medium text-white transition hover:bg-slate-700"
            >
                ស្វែងរក
            </button>

            @if ($showClear)
                <a
                    href="{{ $actionUrl }}"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
                >
                    សម្អាតតម្រង
                </a>
            @endif
        </div>

        @isset($actions)
            <div class="flex shrink-0 items-center gap-2">
                {{ $actions }}
            </div>
        @endisset
    </form>

    <!-- Table or Empty State -->
    @if ($isEmpty)
        <div class="px-6 py-14 text-center">
            <div class="mx-auto mb-3 inline-flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-lg text-slate-400">
                ∅
            </div>
            <h3 class="text-base font-semibold text-slate-800">{{ $emptyTitle }}</h3>
            <p class="mt-1 text-sm text-slate-500">{{ $emptyDescription }}</p>
            <div class="mt-5 flex justify-center gap-2.5">
                @if ($showClear)
                    <a
                        href="{{ $actionUrl }}"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        សម្អាតតម្រង
                    </a>
                @endif
                @isset($emptyAction)
                    {{ $emptyAction }}
                @endisset
            </div>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                    {{ $head }}
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                    {{ $body }}
                </tbody>
            </table>
        </div>

        @if ($paginator && $paginator->hasPages())
            <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-sm text-slate-600 sm:flex-row">
                <p class="tabular-nums">
                    បង្ហាញ {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} នៃ {{ $paginator->total() }} ជួរ
                </p>
                <div class="flex items-center gap-1.5">
                    @if ($paginator->onFirstPage())
                        <span class="cursor-not-allowed rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-slate-400">មុន</span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50">មុន</a>
                    @endif

                    <span class="px-2 text-xs font-medium text-slate-500 tabular-nums">
                        ទំព័រ {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
                    </span>

                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50">បន្ទាប់</a>
                    @else
                        <span class="cursor-not-allowed rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-slate-400">បន្ទាប់</span>
                    @endif
                </div>
            </div>
        @endif
    @endif
</div>
