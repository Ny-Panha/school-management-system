<x-layouts.app title="ផ្ទាំងគ្រប់គ្រង" :currentAcademicYear="$currentYear?->name">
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

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-ui.summary-stat-card label="ឆ្នាំសិក្សាបច្ចុប្បន្ន" :value="$currentYear?->name ?? 'មិនទាន់កំណត់'" tone="default" helperText="ឆ្នាំសិក្សាសកម្ម" />
        <x-ui.summary-stat-card label="សិស្សសរុប" :value="$stats['students']" tone="info" helperText="ប្រវត្តិរូបសិស្សក្នុងប្រព័ន្ធ" />
        <x-ui.summary-stat-card label="គ្រូបង្រៀនសរុប" :value="$stats['teachers']" tone="success" helperText="គ្រូបង្រៀនសកម្ម" />
        <x-ui.summary-stat-card label="ថ្នាក់រៀនសកម្ម" :value="$stats['classes']" tone="default" helperText="ក្នុងឆ្នាំសិក្សាបច្ចុប្បន្ន" />
        <x-ui.summary-stat-card label="ការចុះឈ្មោះសកម្ម" :value="$stats['enrollments']" tone="warning" helperText="សិស្សកំពុងសិក្សា (មុខវិជ្ជា៖ {{ $stats['subjects'] }})" />
    </div>
</x-layouts.app>
