<x-layouts.app title="គ្រប់គ្រងគណនីអ្នកប្រើប្រាស់">
    <div x-data="{ resetModal: false, resetUserId: null, resetUserName: '', resetAction: '' }" class="space-y-4">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
            <div class="min-w-[220px] flex-1">
                <label class="mb-1 block text-xs font-semibold text-slate-600">ស្វែងរក</label>
                <input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="ឈ្មោះ, Username, Email, លេខទូរស័ព្ទ..."
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                >
            </div>

            <div class="w-44">
                <label class="mb-1 block text-xs font-semibold text-slate-600">តួនាទី (Role)</label>
                <select name="role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">គ្រប់តួនាទី</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>
                            {{ $role->labelKm() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="w-44">
                <label class="mb-1 block text-xs font-semibold text-slate-600">ស្ថានភាព</label>
                <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">គ្រប់ស្ថានភាព</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>
                            {{ $st->labelKm() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                ច្រោះទិន្នន័យ
            </button>
        </form>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">អ្នកប្រើប្រាស់</th>
                            <th class="px-4 py-3">តួនាទី</th>
                            <th class="px-4 py-3">ស្ថានភាព</th>
                            <th class="px-4 py-3">ចូលប្រើចុងក្រោយ</th>
                            <th class="px-4 py-3 text-right">សកម្មភាព</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($users as $u)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900">{{ $u->full_name }}</div>
                                    <div class="text-xs text-slate-500">{{ $u->username }} • {{ $u->email }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <x-ui.status-badge :label="$u->role->labelKm()" :tone="$u->role->tone()" />
                                </td>
                                <td class="px-4 py-3">
                                    @php
                                        $stTone = match ($u->status) {
                                            \App\Enums\UserStatus::ACTIVE => 'success',
                                            \App\Enums\UserStatus::SUSPENDED => 'danger',
                                            default => 'neutral',
                                        };
                                    @endphp
                                    <x-ui.status-badge :label="$u->status->labelKm()" :tone="$stTone" />
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500 tabular-nums">
                                    {{ $u->last_login_at?->format('Y-m-d H:i') ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="resetModal = true; resetUserId = {{ $u->id }}; resetUserName = @js($u->full_name); resetAction = @js(route('admin.users.reset-password', $u))"
                                            class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                                        >
                                            Reset Password
                                        </button>

                                        @if ($u->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.users.status', $u) }}">
                                                @csrf
                                                @method('PATCH')
                                                @if ($u->status === \App\Enums\UserStatus::ACTIVE)
                                                    <input type="hidden" name="status" value="SUSPENDED">
                                                    <button
                                                        type="submit"
                                                        class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                                                    >
                                                        ផ្អាកគណនី
                                                    </button>
                                                @else
                                                    <input type="hidden" name="status" value="ACTIVE">
                                                    <button
                                                        type="submit"
                                                        class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
                                                    >
                                                        បើកដំណើរការ
                                                    </button>
                                                @endif
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                                    មិនមានគណនីអ្នកប្រើប្រាស់ត្រូវនឹងលក្ខខណ្ឌស្វែងរកទេ
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $users->links() }}
            </div>
        </div>

        <!-- Reset Password Modal -->
        <div
            x-show="resetModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
        >
            <div @click.away="resetModal = false" class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-bold text-slate-900">
                    កំណត់ពាក្យសម្ងាត់ថ្មី៖ <span x-text="resetUserName"></span>
                </h3>
                <p class="mt-1 text-xs text-slate-500">
                    Token ចាស់ៗទាំងអស់របស់អ្នកប្រើប្រាស់នេះនឹងត្រូវលុបចោលភ្លាមៗ។
                </p>

                <form method="POST" :action="resetAction" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            ពាក្យសម្ងាត់ថ្មី (យ៉ាងតិច ៨ តួអក្សរ)
                        </label>
                        <input
                            type="password"
                            name="new_password"
                            required
                            minlength="8"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                    </div>
                    <div class="flex justify-end gap-2">
                        <button
                            type="button"
                            @click="resetModal = false"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                            បោះបង់
                        </button>
                        <button
                            type="submit"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                        >
                            កំណត់ឡើងវិញ
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
