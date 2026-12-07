<x-layouts.app title="លម្អិតវិក្កយបត្រ {{ $invoice->invoice_number }}">
    @php
        $remaining = max(0, (float) $invoice->total_amount - (float) $invoice->paid_amount);
    @endphp

    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4">
                <div>
                    <div class="flex items-center gap-3">
                        <h2 class="text-lg font-bold text-slate-900">{{ $invoice->invoice_number }}</h2>
                        <x-ui.status-badge :label="$invoice->status->labelKm()" :tone="$invoice->status->tone()" size="md" />
                    </div>
                    <p class="mt-1 text-sm text-slate-600">{{ $invoice->title }} — {{ $invoice->student?->khmer_name ?: $invoice->student?->first_name }} ({{ $invoice->student?->student_code }})</p>
                </div>

                <div class="flex flex-wrap gap-2 print:hidden">
                    @if (! in_array($invoice->status, [\App\Enums\InvoiceStatus::PAID, \App\Enums\InvoiceStatus::CANCELLED], true))
                        <button type="button" @click="$dispatch('open-modal', 'record-payment')" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                            + កត់ត្រាការបង់ប្រាក់
                        </button>
                    @endif
                    @if ($invoice->status !== \App\Enums\InvoiceStatus::CANCELLED && (float) $invoice->paid_amount == 0.0)
                        <form method="POST" action="{{ route('admin.tuition.invoices.cancel', $invoice) }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-medium text-rose-700 hover:bg-rose-100">
                                បោះបង់វិក្កយបត្រ
                            </button>
                        </form>
                    @endif
                    <button type="button" onclick="window.print()" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        បោះពុម្ព
                    </button>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                <div>
                    <p class="text-slate-500">សរុបត្រូវបង់</p>
                    <p class="mt-1 text-base font-bold text-slate-900 tabular-nums">{{ $invoice->total_amount }} {{ $invoice->currency->value }}</p>
                </div>
                <div>
                    <p class="text-slate-500">បានបង់រួច</p>
                    <p class="mt-1 text-base font-bold text-emerald-700 tabular-nums">{{ $invoice->paid_amount }} {{ $invoice->currency->value }}</p>
                </div>
                <div>
                    <p class="text-slate-500">នៅខ្វះ</p>
                    <p class="mt-1 text-base font-bold text-rose-700 tabular-nums">{{ number_format($remaining, 2) }} {{ $invoice->currency->value }}</p>
                </div>
                <div>
                    <p class="text-slate-500">ថ្ងៃផុតកំណត់</p>
                    <p class="mt-1 text-base font-semibold text-slate-800 tabular-nums">{{ $invoice->due_date?->format('Y-m-d') }}</p>
                </div>
            </div>
        </div>

        <!-- Payment History -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-base font-bold text-slate-900">ប្រវត្តិការបង់ប្រាក់ (បង្កាន់ដៃ)</h3>
            </div>
            @if ($invoice->payments->isEmpty())
                <p class="px-6 py-10 text-center text-sm text-slate-500">មិនទាន់មានការបង់ប្រាក់ទេ</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold text-slate-600">
                            <tr>
                                <th class="px-4 py-3 text-left">លេខបង្កាន់ដៃ</th>
                                <th class="px-4 py-3 text-left">ចំនួនទឹកប្រាក់</th>
                                <th class="px-4 py-3 text-left">វិធីបង់ប្រាក់</th>
                                <th class="px-4 py-3 text-left">លេខយោង</th>
                                <th class="px-4 py-3 text-left">កាលបរិច្ឆេទ</th>
                                <th class="px-4 py-3 text-left">ស្ថានភាព</th>
                                <th class="px-4 py-3 text-right print:hidden">សកម្មភាព</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($invoice->payments as $pay)
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-slate-900">{{ $pay->receipt_number }}</td>
                                    <td class="px-4 py-3 font-semibold tabular-nums">{{ $pay->amount }} {{ $pay->currency->value }}</td>
                                    <td class="px-4 py-3">{{ $pay->method->labelKm() }}</td>
                                    <td class="px-4 py-3">{{ $pay->reference_no ?: '—' }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ $pay->paid_at?->format('Y-m-d H:i') }}</td>
                                    <td class="px-4 py-3">
                                        <x-ui.status-badge :label="$pay->status->labelKm()" :tone="$pay->status->tone()" />
                                        @if ($pay->void_reason)
                                            <p class="mt-1 text-xs text-rose-600">{{ $pay->void_reason }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right print:hidden">
                                        @if ($pay->status === \App\Enums\PaymentStatus::COMPLETED)
                                            <button
                                                type="button"
                                                @click="$dispatch('open-confirm', { name: 'void-payment', action: @js(route('admin.tuition.payments.void', $pay)), title: 'មោឃៈការបង់ប្រាក់', message: 'តើអ្នកប្រាកដថាចង់មោឃៈបង្កាន់ដៃ ' + @js($pay->receipt_number) + ' មែនទេ?', confirmLabel: 'មោឃៈការបង់ប្រាក់' })"
                                                class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100"
                                            >
                                                មោឃៈ
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <x-ui.form-modal name="record-payment" title="កត់ត្រាការបង់ប្រាក់" :action="route('admin.tuition.payments.store')" submitLabel="បញ្ជាក់ការបង់ប្រាក់">
            <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">ចំនួនទឹកប្រាក់ ({{ $invoice->currency->value }})</label>
                <input type="number" step="0.01" min="0.01" max="{{ $remaining }}" name="amount" value="{{ number_format($remaining, 2, '.', '') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">វិធីបង់ប្រាក់</label>
                <select name="method" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach (\App\Enums\PaymentMethod::cases() as $m)
                        <option value="{{ $m->value }}">{{ $m->labelKm() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">លេខយោង / KHQR Ref</label>
                <input type="text" name="reference_no" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">កំណត់ចំណាំ</label>
                <input type="text" name="note" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </x-ui.form-modal>

        <x-ui.confirm-dialog name="void-payment" method="POST" :requireReason="true" reasonField="void_reason" reasonLabel="មូលហេតុនៃការមោឃៈ" />
    </div>
</x-layouts.app>
