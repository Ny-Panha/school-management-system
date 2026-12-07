<x-layouts.app title="គ្រប់គ្រងមុខវិជ្ជា">
    <div x-data="{ edit: { id: '', code: '', name: '', khmer_name: '', credits: 1.0, max_score: 100.00, pass_score: 50.00, description: '' } }">
        <x-ui.data-table :paginator="$subjects" searchPlaceholder="ស្វែងរកតាមកូដ ឬឈ្មោះមុខវិជ្ជា..." emptyTitle="មិនទាន់មានមុខវិជ្ជាទេ">
            <x-slot:actions>
                <button type="button" @click="$dispatch('open-modal', 'create-subject')" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    + បន្ថែមមុខវិជ្ជា
                </button>
            </x-slot:actions>

            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">កូដ</th>
                    <th class="px-4 py-3">ឈ្មោះខ្មែរ</th>
                    <th class="px-4 py-3">ឈ្មោះអង់គ្លេស</th>
                    <th class="px-4 py-3">ក្រេឌីត</th>
                    <th class="px-4 py-3">ពិន្ទុពេញ / ជាប់</th>
                    <th class="px-4 py-3 text-right">សកម្មភាព</th>
                </tr>
            </x-slot:head>

            <x-slot:body>
                @foreach ($subjects as $subject)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $subject->code }}</td>
                        <td class="px-4 py-3">{{ $subject->khmer_name ?: '—' }}</td>
                        <td class="px-4 py-3">{{ $subject->name }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $subject->credits }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $subject->max_score }} / {{ $subject->pass_score }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="edit = @js(['id' => $subject->id, 'code' => $subject->code, 'name' => $subject->name, 'khmer_name' => $subject->khmer_name ?? '', 'credits' => $subject->credits, 'max_score' => $subject->max_score, 'pass_score' => $subject->pass_score, 'description' => $subject->description ?? '']); $dispatch('open-modal', 'edit-subject')"
                                    class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                >
                                    កែប្រែ
                                </button>
                                <button
                                    type="button"
                                    @click="$dispatch('open-confirm', { action: @js(route('admin.subjects.destroy', $subject)), title: 'លុបមុខវិជ្ជា', message: 'តើអ្នកប្រាកដថាចង់លុបមុខវិជ្ជា ' + @js($subject->khmer_name ?: $subject->name) + ' មែនទេ?', confirmLabel: 'បញ្ជាក់ការលុប' })"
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

        <x-ui.form-modal name="create-subject" title="បន្ថែមមុខវិជ្ជាថ្មី" :action="route('admin.subjects.store')" submitLabel="បង្កើតថ្មី">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">កូដមុខវិជ្ជា</label>
                    <input type="text" name="code" required placeholder="PHYS-12" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឈ្មោះភាសាខ្មែរ</label>
                    <input type="text" name="khmer_name" placeholder="រូបវិទ្យា" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឈ្មោះភាសាអង់គ្លេស</label>
                    <input type="text" name="name" required placeholder="Physics" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ក្រេឌីត / មេគុណ</label>
                    <input type="number" step="0.5" name="credits" value="1.0" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ពិន្ទុពេញ</label>
                    <input type="number" step="0.01" name="max_score" value="100" min="1" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ពិន្ទុជាប់</label>
                    <input type="number" step="0.01" name="pass_score" value="50" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">ការពិពណ៌នា</label>
                    <textarea name="description" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
            </div>
        </x-ui.form-modal>

        <x-ui.form-modal
            name="edit-subject"
            title="កែប្រែមុខវិជ្ជា"
            actionBinding="'{{ url('/admin/subjects') }}/' + edit.id"
            method="PATCH"
            submitLabel="រក្សាទុកការកែប្រែ"
        >
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">កូដមុខវិជ្ជា</label>
                    <input type="text" name="code" x-model="edit.code" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឈ្មោះភាសាខ្មែរ</label>
                    <input type="text" name="khmer_name" x-model="edit.khmer_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឈ្មោះភាសាអង់គ្លេស</label>
                    <input type="text" name="name" x-model="edit.name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ក្រេឌីត / មេគុណ</label>
                    <input type="number" step="0.5" name="credits" x-model="edit.credits" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ពិន្ទុពេញ</label>
                    <input type="number" step="0.01" name="max_score" x-model="edit.max_score" min="1" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ពិន្ទុជាប់</label>
                    <input type="number" step="0.01" name="pass_score" x-model="edit.pass_score" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">ការពិពណ៌នា</label>
                    <textarea name="description" x-model="edit.description" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
            </div>
        </x-ui.form-modal>

        <x-ui.confirm-dialog />
    </div>
</x-layouts.app>
