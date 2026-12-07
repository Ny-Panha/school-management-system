<x-layouts.app title="ថ្លៃសិក្សា និងការបង់ប្រាក់">
    <div class="space-y-5">
        <x-ui.data-table
            :paginator="$invoices"
            searchPlaceholder="ស្វែងរកតាមលេខវិក្កយបត្រ ឬឈ្មោះសិស្ស..."
            :hasFilters="request()->filled('status')"
            emptyTitle="មិនទាន់មានវិក្កយបត្រថ្លៃសិក្សាទេ"
        >
            <x-slot:filters>
                <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ស្ថានភាពទាំងអស់</option>
                    @foreach (\App\Enums\InvoiceStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->labelKm() }}</option>
                    @endforeach
                </select>
            </x-slot:filters>

            <x-slot:actions>
                <button type="button" @click="$dispatch('open-modal', 'bulk-invoice')" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">
                    + ចេញតាមថ្នាក់
                </button>
                <button type="button" @click="$dispatch('open-modal', 'create-invoice')" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    + ចេញវិក្កយបត្រ
                </button>
            </x-slot:actions>

            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">លេខវិក្កយបត្រ</th>
                    <th class="px-4 py-3">សិស្ស</th>
                    <th class="px-4 py-3">ចំណងជើង</th>
                    <th class="px-4 py-3">សរុប / បានបង់</th>
                    <th class="px-4 py-3">ថ្ងៃផុតកំណត់</th>
                    <th class="px-4 py-3">ស្ថានភាព</th>
                    <th class="px-4 py-3 text-right">លម្អិត</th>
                </tr>
            </x-slot:head>

            <x-slot:body>
                @foreach ($invoices as $inv)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $inv->invoice_number }}</td>
                        <td class="px-4 py-3">
                            {{ $inv->student?->khmer_name ?: ($inv->student?->first_name.' '.$inv->student?->last_name) }}
                            <p class="text-xs text-slate-500">{{ $inv->student?->student_code }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $inv->title }}</td>
                        <td class="px-4 py-3 tabular-nums">
                            <span class="font-semibold">{{ $inv->total_amount }}</span> / <span class="text-emerald-700">{{ $inv->paid_amount }}</span> {{ $inv->currency->value }}
                        </td>
                        <td class="px-4 py-3 tabular-nums">{{ $inv->due_date?->format('Y-m-d') }}</td>
                        <td class="px-4 py-3">
                            <x-ui.status-badge :label="$inv->status->labelKm()" :tone="$inv->status->tone()" />
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.tuition.show', $inv) }}" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                គ្រប់គ្រង និងបង់ប្រាក់
                            </a>
                        </td>
                    </tr>
                @endforeach
            </x-slot:body>
        </x-ui.data-table>

        <!-- Single Invoice Modal -->
        <x-ui.form-modal name="create-invoice" title="បង្កើតវិក្កយបត្រថ្មី" size="lg" :action="route('admin.tuition.invoices.store')" submitLabel="ចេញវិក្កយបត្រ">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">សិស្ស</label>
                    <select name="student_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}">{{ $student->khmer_name ?: $student->first_name }} ({{ $student->student_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឆ្នាំសិក្សា</label>
                    <select name="academic_year_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" @selected($year->is_current)>{{ $year->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">បរិយាយ / ចំណងជើង</label>
                    <input type="text" name="title" required placeholder="ថ្លៃសិក្សាឆមាសទី ១" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ទឹកប្រាក់ដើម</label>
                    <input type="number" step="0.01" min="0" name="subtotal" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">បញ្ចុះតម្លៃ</label>
                    <input type="number" step="0.01" min="0" name="discount" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">រូបិយប័ណ្ណ</label>
                    <select name="currency" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (\App\Enums\CurrencyCode::cases() as $cur)
                            <option value="{{ $cur->value }}">{{ $cur->labelKm() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ស្ថានភាព</label>
                    <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="UNPAID">មិនទាន់បង់ (ផ្ញើសារជូនដំណឹង)</option>
                        <option value="DRAFT">ព្រាង</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ថ្ងៃចេញវិក្កយបត្រ</label>
                    <input type="date" name="issue_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ថ្ងៃផុតកំណត់</label>
                    <input type="date" name="due_date" value="{{ now()->addDays(14)->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </x-ui.form-modal>

        <!-- Bulk Invoice by Class Modal -->
        <x-ui.form-modal name="bulk-invoice" title="ចេញវិក្កយបត្រជាក្រុមតាមថ្នាក់" size="lg" :action="route('admin.tuition.invoices.bulk')" submitLabel="ចេញវិក្កយបត្រទាំងអស់">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">ថ្នាក់រៀន</label>
                    <select name="class_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($classes as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->name }} ({{ $cls->academicYear?->name }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">ចំណងជើង</label>
                    <input type="text" name="title" required placeholder="ថ្លៃសិក្សាឆមាសទី ១" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ទឹកប្រាក់ដើម</label>
                    <input type="number" step="0.01" min="0" name="subtotal" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">រូបិយប័ណ្ណ</label>
                    <select name="currency" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (\App\Enums\CurrencyCode::cases() as $cur)
                            <option value="{{ $cur->value }}">{{ $cur->labelKm() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ថ្ងៃចេញ</label>
                    <input type="date" name="issue_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ថ្ងៃផុតកំណត់</label>
                    <input type="date" name="due_date" value="{{ now()->addDays(14)->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </x-ui.form-modal>
    </div>
</x-layouts.app>
