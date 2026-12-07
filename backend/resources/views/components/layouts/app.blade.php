@props([
    'title' => 'ផ្ទាំងគ្រប់គ្រង',
    'currentAcademicYear' => null,
    'unreadNotifications' => null,
])

@php
    $resolvedUnread = $unreadNotifications ?? (auth()->check()
        ? \App\Models\SmsNotification::query()->where('recipient_user_id', auth()->id())->where('is_read', false)->count()
        : 0);
    $resolvedYear = $currentAcademicYear ?? \App\Models\AcademicYear::query()->where('is_current', true)->value('name');
@endphp

<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased" x-data="{ mobileOpen: false }">
    <div class="flex min-h-screen">
        <!-- Mobile Drawer Backdrop -->
        <div
            x-show="mobileOpen"
            x-cloak
            @click="mobileOpen = false"
            class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden"
        ></div>

        <!-- Reusable Role-Aware Sidebar -->
        <x-ui.sidebar :unreadNotifications="$resolvedUnread" />

        <!-- Main Area -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="mobileOpen = true"
                        class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
                        aria-label="បើកម៉ឺនុយ"
                    >
                        ☰
                    </button>
                    <h1 class="truncate text-lg font-bold text-slate-900">{{ $title }}</h1>
                </div>

                <div class="flex items-center gap-3">
                    @isset($actions)
                        {{ $actions }}
                    @endisset

                    <a href="{{ route('notifications.index') }}" class="relative rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50" aria-label="សារជូនដំណឹង">
                        🔔
                        @if ($resolvedUnread > 0)
                            <span class="ml-1 rounded-full bg-rose-600 px-1.5 py-0.5 text-[11px] font-bold text-white tabular-nums">{{ $resolvedUnread }}</span>
                        @endif
                    </a>

                    @if ($resolvedYear)
                        <span class="hidden rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700 sm:inline-flex">
                            ឆ្នាំសិក្សា៖ {{ $resolvedYear }}
                        </span>
                    @endif
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6">
                <x-ui.flash-alert />

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
