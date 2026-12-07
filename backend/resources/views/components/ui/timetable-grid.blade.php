@props([
    'slots',
    'includeSunday' => false,
    'editable' => false,
    'highlightDay' => now('Asia/Phnom_Penh')->dayOfWeekIso,
])

@php
    $days = [
        1 => 'ច័ន្ទ',
        2 => 'អង្គារ',
        3 => 'ពុធ',
        4 => 'ព្រហស្បតិ៍',
        5 => 'សុក្រ',
        6 => 'សៅរ៍',
    ];
    if ($includeSunday || $slots->contains(fn ($s) => (int) $s->day_of_week === 7)) {
        $days[7] = 'អាទិត្យ';
    }

    $timeRanges = $slots
        ->map(fn ($s) => substr((string) $s->start_time, 0, 5).' - '.substr((string) $s->end_time, 0, 5))
        ->unique()
        ->sort()
        ->values();
@endphp

<div class="rounded-xl border border-slate-200 bg-white shadow-xs">
    @if ($slots->isEmpty())
        <div class="px-6 py-12 text-center">
            <div class="mx-auto mb-3 inline-flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-lg text-slate-400">
                📅
            </div>
            <h3 class="text-base font-semibold text-slate-800">មិនទាន់មានកាលវិភាគសិក្សាទេ</h3>
            <p class="mt-1 text-sm text-slate-500">សូមជ្រើសរើសថ្នាក់ ឬបន្ថែមម៉ោងសិក្សាថ្មី</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold text-slate-600">
                    <tr>
                        <th class="sticky left-0 z-10 bg-slate-50 px-4 py-3 text-left">ម៉ោងសិក្សា</th>
                        @foreach ($days as $dayNum => $dayLabel)
                            <th class="min-w-[160px] px-3 py-3 text-left {{ (int) $highlightDay === $dayNum ? 'bg-indigo-50 text-indigo-700' : '' }}">
                                {{ $dayLabel }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($timeRanges as $range)
                        @php [$start, $end] = explode(' - ', $range); @endphp
                        <tr>
                            <td class="sticky left-0 z-10 whitespace-nowrap bg-white px-4 py-3 font-semibold text-slate-800 tabular-nums">
                                {{ $range }}
                            </td>
                            @foreach ($days as $dayNum => $dayLabel)
                                @php
                                    $cellSlots = $slots->filter(
                                        fn ($s) => (int) $s->day_of_week === $dayNum
                                            && substr((string) $s->start_time, 0, 5) === $start
                                            && substr((string) $s->end_time, 0, 5) === $end
                                    );
                                @endphp
                                <td class="align-top px-2.5 py-2.5 {{ (int) $highlightDay === $dayNum ? 'bg-indigo-50/30' : '' }}">
                                    <div class="space-y-2">
                                        @foreach ($cellSlots as $slot)
                                            <div class="rounded-lg border border-indigo-100 bg-indigo-50/70 p-2.5 text-xs">
                                                <p class="font-bold text-indigo-950">
                                                    {{ $slot->subject?->khmer_name ?: $slot->subject?->name }}
                                                </p>
                                                <p class="mt-0.5 text-slate-700">
                                                    ថ្នាក់៖ {{ $slot->schoolClass?->name }}
                                                </p>
                                                <p class="text-slate-600">
                                                    គ្រូ៖ {{ $slot->teacher?->khmer_name ?: $slot->teacher?->user?->full_name }}
                                                </p>
                                                @if ($slot->room)
                                                    <p class="text-slate-500">បន្ទប់៖ {{ $slot->room }}</p>
                                                @endif
                                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                                    <a
                                                        href="{{ route('attendance.index', ['class_id' => $slot->class_id, 'schedule_id' => $slot->id, 'date' => now('Asia/Phnom_Penh')->toDateString()]) }}"
                                                        class="rounded bg-white px-2 py-0.5 font-medium text-indigo-700 ring-1 ring-indigo-200 hover:bg-indigo-100"
                                                    >
                                                        ស្រង់វត្តមាន
                                                    </a>
                                                    @if ($editable)
                                                        <button
                                                            type="button"
                                                            @click="$dispatch('open-confirm', { action: @js(route('admin.schedules.destroy', $slot)), title: 'លុបម៉ោងសិក្សា', message: 'តើអ្នកប្រាកដថាចង់លុបម៉ោងសិក្សានេះមែនទេ?', confirmLabel: 'បញ្ជាក់ការលុប' })"
                                                            class="rounded bg-rose-50 px-2 py-0.5 font-medium text-rose-700 ring-1 ring-rose-200 hover:bg-rose-100"
                                                        >
                                                            លុប
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
