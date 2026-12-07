<x-layouts.app title="កិច្ចការផ្ទះ">
    <div class="space-y-5">
        <x-ui.data-table
            :paginator="$assignments"
            searchPlaceholder="ស្វែងរក..."
            :hasFilters="request()->filled('class_id') || request()->filled('status')"
            emptyTitle="មិនទាន់មានកិច្ចការផ្ទះទេ"
        >
            <x-slot:filters>
                <select name="class_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ថ្នាក់ទាំងអស់</option>
                    @foreach ($classes as $cls)
                        <option value="{{ $cls->id }}" @selected((string) request('class_id') === (string) $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ស្ថានភាពទាំងអស់</option>
                    @foreach (\App\Enums\AssignmentStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->labelKm() }}</option>
                    @endforeach
                </select>
            </x-slot:filters>

            <x-slot:actions>
                <button type="button" @click="$dispatch('open-modal', 'create-assignment')" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    + បង្កើតកិច្ចការផ្ទះ
                </button>
            </x-slot:actions>

            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">ចំណងជើង</th>
                    <th class="px-4 py-3">ថ្នាក់ / មុខវិជ្ជា</th>
                    <th class="px-4 py-3">ផុតកំណត់ប្រគល់</th>
                    <th class="px-4 py-3">ពិន្ទុពេញ / ការប្រគល់</th>
                    <th class="px-4 py-3">ស្ថានភាព</th>
                    <th class="px-4 py-3 text-right">សកម្មភាព</th>
                </tr>
            </x-slot:head>

            <x-slot:body>
                @foreach ($assignments as $item)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-900">{{ $item->title }}</p>
                            <p class="text-xs text-slate-500">គ្រូ៖ {{ $item->teacher?->khmer_name ?: $item->teacher?->user?->full_name }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p>{{ $item->schoolClass?->name }}</p>
                            <p class="text-xs text-slate-500">{{ $item->subject?->khmer_name ?: $item->subject?->name }}</p>
                        </td>
                        <td class="px-4 py-3 tabular-nums">{{ $item->due_at?->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3 tabular-nums">
                            {{ $item->max_score }} • {{ $item->submissions_count ?? 0 }} នាក់
                        </td>
                        <td class="px-4 py-3">
                            <x-ui.status-badge :label="$item->status->labelKm()" :tone="$item->status->tone()" />
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex flex-wrap justify-end gap-1.5">
                                <a href="{{ route('assignments.show', $item) }}" class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-100">
                                    មើលការប្រគល់
                                </a>
                                @if ($item->status === \App\Enums\AssignmentStatus::DRAFT)
                                    <form method="POST" action="{{ route('assignments.publish', $item) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-100">
                                            ផ្សព្វផ្សាយ
                                        </button>
                                    </form>
                                @elseif ($item->status === \App\Enums\AssignmentStatus::PUBLISHED)
                                    <form method="POST" action="{{ route('assignments.close', $item) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 hover:bg-amber-100">
                                            បិទការប្រគល់
                                        </button>
                                    </form>
                                @endif
                                <button
                                    type="button"
                                    @click="$dispatch('open-confirm', { action: @js(route('assignments.destroy', $item)), title: 'លុបកិច្ចការផ្ទះ', message: 'តើអ្នកប្រាកដថាចង់លុបកិច្ចការផ្ទះនេះមែនទេ?', confirmLabel: 'បញ្ជាក់ការលុប' })"
                                    class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100"
                                >
                                    លុប
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-slot:body>
        </x-ui.data-table>

        <x-ui.form-modal name="create-assignment" title="បង្កើតកិច្ចការផ្ទះថ្មី" size="lg" :action="route('assignments.store')" submitLabel="រក្សាទុកកិច្ចការផ្ទះ">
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
                    <label class="mb-1 block text-sm font-medium text-slate-700">ចំណងជើងកិច្ចការ</label>
                    <input type="text" name="title" required placeholder="លំហាត់ជំពូកទី ១" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">សេចក្តីណែនាំ</label>
                    <textarea name="description" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">កាលបរិច្ឆេទផុតកំណត់</label>
                    <input type="datetime-local" name="due_at" value="{{ now()->addDays(7)->format('Y-m-d\T17:00') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ពិន្ទុពេញ</label>
                    <input type="number" step="0.01" min="1" name="max_score" value="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">ស្ថានភាព</label>
                    <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="PUBLISHED">ផ្សព្វផ្សាយភ្លាម (ផ្ញើសារជូនដំណឹង)</option>
                        <option value="DRAFT">រក្សាទុកជាព្រាង</option>
                    </select>
                </div>
            </div>
        </x-ui.form-modal>

        <x-ui.confirm-dialog />
    </div>
</x-layouts.app>
