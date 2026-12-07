<x-layouts.app title="សារជូនដំណឹង" :unreadNotifications="$unreadCount">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('notifications.index') }}" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ ! request()->filled('is_read') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                    ទាំងអស់
                </a>
                <a href="{{ route('notifications.index', ['is_read' => '0']) }}" class="rounded-lg px-3 py-1.5 text-sm font-medium {{ request('is_read') === '0' ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                    មិនទាន់អាន ({{ $unreadCount }})
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            សម្គាល់ថាបានអានទាំងអស់
                        </button>
                    </form>
                @endif
                <button type="button" @click="$dispatch('open-modal', 'broadcast-notification')" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    + ផ្ញើសារជូនដំណឹង
                </button>
            </div>
        </div>

        <div class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white shadow-xs">
            @forelse ($notifications as $item)
                <div class="flex items-start justify-between gap-4 p-4 {{ $item->is_read ? '' : 'bg-indigo-50/40' }}">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.status-badge :label="$item->type->labelKm()" :tone="$item->type->tone()" />
                            <h3 class="text-sm {{ $item->is_read ? 'font-medium text-slate-800' : 'font-bold text-slate-900' }}">
                                {{ $item->title }}
                            </h3>
                        </div>
                        <p class="mt-1 text-sm text-slate-600">{{ $item->body }}</p>
                        <p class="mt-1 text-xs text-slate-400 tabular-nums">{{ $item->created_at?->format('Y-m-d H:i') }}</p>
                    </div>

                    @if (! $item->is_read)
                        <form method="POST" action="{{ route('notifications.read', $item) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="shrink-0 rounded-lg border border-indigo-200 bg-white px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-50">
                                សម្គាល់បានអាន
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="px-6 py-12 text-center text-sm text-slate-500">មិនមានសារជូនដំណឹងថ្មីទេ</p>
            @endforelse
        </div>

        @if ($notifications->hasPages())
            <div class="px-2">
                {{ $notifications->links() }}
            </div>
        @endif

        <x-ui.form-modal name="broadcast-notification" title="ផ្ញើសេចក្តីជូនដំណឹង" :action="route('notifications.broadcast')" submitLabel="ផ្ញើសារ">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">ក្រុមគោលដៅ</label>
                <select name="target_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="CLASS">តាមថ្នាក់រៀន</option>
                    @if ($isAdmin)
                        <option value="ROLE">តាមតួនាទី (Role)</option>
                    @endif
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">ជ្រើសរើសថ្នាក់ ឬ Role</label>
                <select name="target_ids[]" multiple required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" size="4">
                    @foreach ($classes as $cls)
                        <option value="{{ $cls->id }}">ថ្នាក់៖ {{ $cls->name }}</option>
                    @endforeach
                    @if ($isAdmin)
                        <option value="STUDENT">Role: សិស្សទាំងអស់</option>
                        <option value="PARENT">Role: អាណាព្យាបាលទាំងអស់</option>
                        <option value="TEACHER">Role: គ្រូបង្រៀនទាំងអស់</option>
                    @endif
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">ចំណងជើង</label>
                <input type="text" name="title" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">ខ្លឹមសារ</label>
                <textarea name="body" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="include_parents" value="1" checked class="rounded border-slate-300 text-indigo-600">
                <span>ផ្ញើទៅអាណាព្យាបាលផង (សម្រាប់ថ្នាក់រៀន)</span>
            </label>
        </x-ui.form-modal>
    </div>
</x-layouts.app>
