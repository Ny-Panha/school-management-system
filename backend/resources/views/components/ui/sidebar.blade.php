@props([
    'unreadNotifications' => 0,
])

@php
    $authUser = auth()->user();
    $role = $authUser?->role;
    $isAdmin = $authUser?->hasRole(\App\Enums\UserRole::ADMIN) ?? false;

    $navLinkClass = fn (bool $active): string => $active
        ? 'flex items-center justify-between gap-2.5 rounded-lg bg-indigo-50 px-3 py-2 font-semibold text-indigo-700'
        : 'flex items-center justify-between gap-2.5 rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100';
@endphp

<aside
    :class="mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:static lg:inset-auto"
>
    <div class="flex h-16 items-center justify-between border-b border-slate-200 px-5">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 font-bold text-indigo-700">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-sm text-white">SMS</span>
            <span class="text-sm leading-snug">ប្រព័ន្ធគ្រប់គ្រងសាលា</span>
        </a>
        <button
            type="button"
            @click="mobileOpen = false"
            class="rounded p-1 text-slate-500 hover:bg-slate-100 lg:hidden"
            aria-label="បិទម៉ឺនុយ"
        >
            ✕
        </button>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm">
        <a href="{{ route('dashboard') }}" class="{{ $navLinkClass(request()->routeIs('dashboard')) }}">
            <span>ផ្ទាំងគ្រប់គ្រង</span>
        </a>

        @if ($isAdmin)
            <div class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-400">
                ការរៀបចំការសិក្សា
            </div>
            <a href="{{ route('admin.academic-years.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.academic-years.*')) }}">
                <span>ឆ្នាំសិក្សា</span>
            </a>
            <a href="{{ route('admin.classes.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.classes.*')) }}">
                <span>ថ្នាក់រៀន</span>
            </a>
            <a href="{{ route('admin.subjects.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.subjects.*')) }}">
                <span>មុខវិជ្ជា</span>
            </a>

            <div class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-400">
                សិស្ស និងបុគ្គលិក
            </div>
            <a href="{{ route('admin.students.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.students.*')) }}">
                <span>សិស្ស</span>
            </a>
            <a href="{{ route('admin.teachers.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.teachers.*')) }}">
                <span>គ្រូបង្រៀន</span>
            </a>
            <a href="{{ route('admin.parents.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.parents.*')) }}">
                <span>អាណាព្យាបាល</span>
            </a>
            <a href="{{ route('admin.enrollments.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.enrollments.*')) }}">
                <span>ការចុះឈ្មោះចូលថ្នាក់</span>
            </a>
            <a href="{{ route('admin.users.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.users.*')) }}">
                <span>គណនីអ្នកប្រើប្រាស់</span>
            </a>
        @endif

        <div class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-400">
            ប្រតិបត្តិការសាលា
        </div>
        <a href="{{ route('schedules.index') }}" class="{{ $navLinkClass(request()->routeIs('schedules.*')) }}">
            <span>កាលវិភាគ</span>
        </a>
        <a href="{{ route('attendance.index') }}" class="{{ $navLinkClass(request()->routeIs('attendance.*')) }}">
            <span>វត្តមាន</span>
        </a>
        <a href="{{ route('grades.index') }}" class="{{ $navLinkClass(request()->routeIs('grades.*') || request()->routeIs('students.transcript')) }}">
            <span>ពិន្ទុ និងព្រឹត្តិបត្រ</span>
        </a>
        <a href="{{ route('exam-sessions.index') }}" class="{{ $navLinkClass(request()->routeIs('exam-sessions.*')) }}">
            <span>កាលវិភាគប្រឡង</span>
        </a>
        <a href="{{ route('assignments.index') }}" class="{{ $navLinkClass(request()->routeIs('assignments.*')) }}">
            <span>កិច្ចការផ្ទះ</span>
        </a>
        @if ($isAdmin)
            <a href="{{ route('admin.tuition.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.tuition.*')) }}">
                <span>ថ្លៃសិក្សា និងការបង់ប្រាក់</span>
            </a>
        @endif
        <a href="{{ route('notifications.index') }}" class="{{ $navLinkClass(request()->routeIs('notifications.*')) }}">
            <span>សារជូនដំណឹង</span>
            @if ($unreadNotifications > 0)
                <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-700 tabular-nums">{{ $unreadNotifications }}</span>
            @endif
        </a>
    </nav>

    <div class="border-t border-slate-200 p-4">
        <div class="mb-3 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-slate-800">{{ $authUser?->full_name }}</p>
                <p class="truncate text-xs text-slate-500">{{ $authUser?->email }}</p>
            </div>
            @if ($role)
                <x-ui.status-badge :label="$role->labelKm()" :tone="$role->tone()" />
            @endif
        </div>
        <a
            href="{{ route('account.password.edit') }}"
            class="mb-2 block w-full rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-center text-sm font-medium text-indigo-700 transition hover:bg-indigo-100"
        >
            ប្តូរពាក្យសម្ងាត់
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
            >
                ចាកចេញ
            </button>
        </form>
    </div>
</aside>
