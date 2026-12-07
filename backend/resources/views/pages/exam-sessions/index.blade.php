<x-layouts.app title="កាលវិភាគប្រឡង">
    <div class="space-y-5">
        <x-ui.data-table
            :paginator="$examSessions"
            searchPlaceholder="ស្វែងរក..."
            :hasFilters="request()->filled('class_id') || request()->filled('term') || request()->filled('status')"
            emptyTitle="មិនទាន់មានកាលវិភាគប្រឡងទេ"
        >
            <x-slot:filters>
                <select name="class_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ថ្នាក់ទាំងអស់</option>
                    @foreach ($classes as $cls)
                        <option value="{{ $cls->id }}" @selected((string) request('class_id') === (string) $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
                <select name="term" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ឆមាសទាំងអស់</option>
                    @foreach (\App\Enums\TermCode::cases() as $t)
                        <option value="{{ $t->value }}" @selected(request('term') === $t->value)>{{ $t->labelKm() }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ស្ថានភាពទាំងអស់</option>
                    @foreach (\App\Enums\ExamSessionStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->labelKm() }}</option>
                    @endforeach
                </select>
            </x-slot:filters>

            <x-slot:actions>
                <button type="button" @click="$dispatch('open-modal', 'create-exam-session')" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    + បន្ថែមម៉ោងប្រឡង
                </button>
            </x-slot:actions>

            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">កាលបរិច្ឆេទ / ម៉ោង</th>
                    <th class="px-4 py-3">ចំណងជើងប្រឡង</th>
                    <th class="px-4 py-3">ថ្នាក់ / មុខវិជ្ជា</th>
                    <th class="px-4 py-3">បន្ទប់</th>
                    <th class="px-4 py-3">ពិន្ទុពេញ</th>
                    <th class="px-4 py-3">ស្ថានភាព</th>
                    <th class="px-4 py-3 text-right">សកម្មភាព</th>
                </tr>
            </x-slot:head>

            <x-slot:body>
                @foreach ($examSessions as $session)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 tabular-nums">
                            <p class="font-semibold text-slate-900">{{ $session->exam_date?->format('Y-m-d') }}</p>
                            <p class="text-xs text-slate-500">{{ substr((string) $session->start_time, 0, 5) }} – {{ substr((string) $session->end_time, 0, 5) }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-900">{{ $session->title }}</p>
                            <p class="text-xs text-slate-500">{{ $session->term->labelKm() }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p>{{ $session->schoolClass?->name }}</p>
                            <p class="text-xs text-slate-500">{{ $session->subject?->khmer_name ?: $session->subject?->name }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $session->room ?: '—' }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $session->max_score }}</td>
                        <td class="px-4 py-3">
                            <x-ui.status-badge :label="$session->status->labelKm()" :tone="$session->status->tone()" />
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button
                                type="button"
                                @click="$dispatch('open-confirm', { action: @js(route('exam-sessions.destroy', $session)), title: 'លុបកាលវិភាគប្រឡង', message: 'តើអ្នកប្រាកដថាចង់លុបកាលវិភាគប្រឡងនេះមែនទេ?', confirmLabel: 'បញ្ជាក់ការលុប' })"
                                class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100"
                            >
                                លុប
                            </button>
                        </td>
                    </tr>
                @endforeach
            </x-slot:body>
        </x-ui.data-table>

        <x-ui.form-modal name="create-exam-session" title="បន្ថែមកាលវិភាគប្រឡងថ្មី" size="lg" :action="route('exam-sessions.store')" submitLabel="បង្កើតម៉ោងប្រឡង">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ថ្នាក់រៀន</label>
                    <select name="class_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($classes as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->name }} ({{ $cls->academicYear?->name }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">មុខវិជ្ជា</label>
                    <select name="subject_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($subjects as $subject)
                            <option value="{{ $subject->id }}">{{ $subject->khmer_name ?: $subject->name }} ({{ $subject->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">ចំណងជើងប្រឡង</label>
                    <input type="text" name="title" required placeholder="ប្រឡងឆមាសទី ១" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឆមាស</label>
                    <select name="term" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (\App\Enums\TermCode::cases() as $t)
                            <option value="{{ $t->value }}">{{ $t->labelKm() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">កាលបរិច្ឆេទប្រឡង</label>
                    <input type="date" name="exam_date" value="{{ now()->addDays(7)->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ម៉ោងចាប់ផ្តើម</label>
                    <input type="time" name="start_time" value="08:00" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ម៉ោងបញ្ចប់</label>
                    <input type="time" name="end_time" value="10:00" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">បន្ទប់ប្រឡង</label>
                    <input type="text" name="room" placeholder="B-201" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ពិន្ទុពេញ</label>
                    <input type="number" step="0.01" min="1" name="max_score" value="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </x-ui.form-modal>

        <x-ui.confirm-dialog />
    </div>
</x-layouts.app>
