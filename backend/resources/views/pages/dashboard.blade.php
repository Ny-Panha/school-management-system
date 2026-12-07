<x-layouts.app title="ផ្ទាំងគ្រប់គ្រង" :currentAcademicYear="$currentYear?->name" :unreadNotifications="$stats['unreadNotifications']">
    <div class="mb-6 rounded-xl border border-indigo-100 bg-indigo-50/70 p-5">
        <h2 class="text-base font-bold text-indigo-950">
            សូមស្វាគមន៍, {{ $user->full_name }}!
        </h2>
        <p class="mt-1 text-sm text-indigo-800">
            អ្នកបានចូលប្រើប្រាស់ក្នុងតួនាទី <strong>{{ $user->role->labelKm() }}</strong> ({{ $user->role->value }})
            @if ($currentYear)
                — ឆ្នាំសិក្សាបច្ចុប្បន្ន៖ <strong>{{ $currentYear->name }}</strong>
            @endif
        </p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.summary-stat-card label="សិស្សសរុប" :value="$stats['students']" tone="info" helperText="ការចុះឈ្មោះសកម្ម៖ {{ $stats['enrollments'] }} នាក់" />
        <x-ui.summary-stat-card label="គ្រូបង្រៀនសរុប" :value="$stats['teachers']" tone="success" helperText="ថ្នាក់រៀន៖ {{ $stats['classes'] }} | មុខវិជ្ជា៖ {{ $stats['subjects'] }}" />
        <x-ui.summary-stat-card label="អត្រាវត្តមានថ្ងៃនេះ" :value="$stats['attendanceRateToday'].'%'" tone="default" helperText="បានស្រង់សរុប៖ {{ $stats['todayAttendanceCount'] }} កំណត់ត្រា" />
        @if ($user->role === \App\Enums\UserRole::ADMIN)
            <x-ui.summary-stat-card label="ប្រាក់ប្រមូលបាន (USD)" :value="'$'.number_format($stats['tuitionCollectedUsd'], 2)" tone="warning" helperText="នៅជំពាក់៖ ${{ number_format($stats['tuitionOutstandingUsd'], 2) }}" />
        @else
            <x-ui.summary-stat-card label="សារជូនដំណឹងមិនទាន់អាន" :value="$stats['unreadNotifications']" tone="warning" helperText="ចុចម៉ឺនុយសារជូនដំណឹងដើម្បីមើល" />
        @endif
    </div>
</x-layouts.app>
