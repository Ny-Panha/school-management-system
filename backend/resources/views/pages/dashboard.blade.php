@php
    $academicYear = $summary['academicYear'] ?? null;
    $counts = $summary['counts'] ?? [];
    $unreadCount = (int) ($counts['unreadNotifications'] ?? 0);
@endphp

<x-layouts.app title="ផ្ទាំងគ្រប់គ្រង" :currentAcademicYear="$academicYear['name'] ?? null" :unreadNotifications="$unreadCount">
    {{-- Welcome Header --}}
    <div class="mb-6 flex flex-col justify-between gap-4 rounded-2xl border border-indigo-100 bg-gradient-to-r from-indigo-50 via-white to-slate-50 p-5 shadow-xs sm:flex-row sm:items-center">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-lg font-bold text-slate-900">
                    សូមស្វាគមន៍, {{ $user->full_name }}!
                </h2>
                <x-ui.status-badge :label="$user->role->labelKm()" :tone="$user->role->tone()" />
            </div>
            <p class="mt-1 text-sm text-slate-600">
                @if ($academicYear)
                    ឆ្នាំសិក្សាបច្ចុប្បន្ន៖ <strong class="text-indigo-700">{{ $academicYear['name'] }}</strong>
                    ({{ $academicYear['startDate'] }} ដល់ {{ $academicYear['endDate'] }})
                @else
                    មិនទាន់មានឆ្នាំសិក្សាសកម្មនៅឡើយទេ — សូមបង្កើតឆ្នាំសិក្សានៅក្នុងម៉ឺនុយ «ឆ្នាំសិក្សា»។
                @endif
            </p>
        </div>

        @if ($isAdmin)
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.students.index') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-indigo-700">
                    + បន្ថែមសិស្ស
                </a>
                <a href="{{ route('admin.enrollments.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                    ចុះឈ្មោះចូលថ្នាក់
                </a>
                <a href="{{ route('attendance.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                    ស្រង់វត្តមាន
                </a>
                <a href="{{ route('schedules.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                    បង្កើតកាលវិភាគ
                </a>
                <a href="{{ route('admin.tuition.index') }}" class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-800 transition hover:bg-amber-100">
                    ចេញវិក្កយបត្រ
                </a>
            </div>
        @else
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('attendance.index') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-indigo-700">
                    ស្រង់វត្តមានថ្ងៃនេះ
                </a>
                <a href="{{ route('grades.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                    បញ្ចូលពិន្ទុ
                </a>
                <a href="{{ route('assignments.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                    កិច្ចការផ្ទះ
                </a>
            </div>
        @endif
    </div>

    @if ($isAdmin)
        @php
            $att = $summary['attendanceToday'] ?? [];
            $tuition = $summary['tuition'] ?? [];
            $recentEnrollments = $summary['recentEnrollments'] ?? [];
            $recentPayments = $summary['recentPayments'] ?? [];
            $upcomingExams = $summary['upcomingExams'] ?? [];
            $todaySchedules = $summary['todaySchedules'] ?? [];
            $collectionRate = min(100, max(0, (float) ($tuition['collectionRatePercent'] ?? 0)));
        @endphp

        {{-- Admin KPI Row --}}
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.summary-stat-card
                label="សិស្សសរុប"
                :value="$counts['students'] ?? 0"
                tone="info"
                helperText="ចុះឈ្មោះសកម្ម៖ {{ $counts['enrollments'] ?? 0 }} | អាណាព្យាបាល៖ {{ $counts['parents'] ?? 0 }}"
            />
            <x-ui.summary-stat-card
                label="គ្រូបង្រៀនសរុប"
                :value="$counts['teachers'] ?? 0"
                tone="success"
                helperText="ថ្នាក់រៀន៖ {{ $counts['classes'] ?? 0 }} | មុខវិជ្ជា៖ {{ $counts['subjects'] ?? 0 }}"
            />
            <x-ui.summary-stat-card
                label="អត្រាវត្តមានថ្ងៃនេះ"
                :value="($att['total'] ?? 0) > 0 ? ($att['ratePercent'] ?? 0).'%' : '—'"
                tone="default"
                helperText="វត្តមាន {{ $att['present'] ?? 0 }} • យឺត {{ $att['late'] ?? 0 }} • អវត្តមាន {{ $att['absent'] ?? 0 }} • ច្បាប់ {{ $att['excused'] ?? 0 }}"
            />
            <x-ui.summary-stat-card
                label="ប្រាក់ប្រមូលបាន (USD)"
                :value="'$'.number_format((float) ($tuition['totalCollected'] ?? 0), 2)"
                tone="warning"
                helperText="នៅជំពាក់៖ ${{ number_format((float) ($tuition['outstandingBalance'] ?? 0), 2) }} ({{ $collectionRate }}%)"
            />
        </div>

        {{-- Tuition Progress + Attendance Breakdown --}}
        <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Tuition Collection Progress --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="mb-3 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">ស្ថានភាពប្រមូលថ្លៃសិក្សា ({{ $academicYear['name'] ?? 'ទាំងអស់' }})</h3>
                        <p class="text-xs text-slate-500">ទិន្នន័យពិតពីវិក្កយបត្រក្នុង MySQL (USD)</p>
                    </div>
                    <a href="{{ route('admin.tuition.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">
                        មើលទាំងអស់ →
                    </a>
                </div>

                <div class="mb-2 flex items-baseline justify-between text-sm">
                    <span class="font-semibold text-emerald-700 tabular-nums">
                        ប្រមូលបាន ${{ number_format((float) ($tuition['totalCollected'] ?? 0), 2) }}
                    </span>
                    <span class="text-xs text-slate-500 tabular-nums">
                        សរុប ${{ number_format((float) ($tuition['totalInvoiced'] ?? 0), 2) }} ({{ $collectionRate }}%)
                    </span>
                </div>
                <div class="mb-4 h-3 w-full overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $collectionRate }}%"></div>
                </div>

                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                    <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 text-center">
                        <div class="text-lg font-bold text-emerald-700 tabular-nums">{{ $tuition['paidCount'] ?? 0 }}</div>
                        <div class="text-xs font-medium text-emerald-800">បានបង់រួច</div>
                    </div>
                    <div class="rounded-xl border border-amber-100 bg-amber-50/70 p-3 text-center">
                        <div class="text-lg font-bold text-amber-700 tabular-nums">{{ $tuition['partialCount'] ?? 0 }}</div>
                        <div class="text-xs font-medium text-amber-800">បង់ខ្លះ</div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-center">
                        <div class="text-lg font-bold text-slate-700 tabular-nums">{{ $tuition['unpaidCount'] ?? 0 }}</div>
                        <div class="text-xs font-medium text-slate-600">មិនទាន់បង់</div>
                    </div>
                    <div class="rounded-xl border border-rose-100 bg-rose-50/70 p-3 text-center">
                        <div class="text-lg font-bold text-rose-700 tabular-nums">{{ $tuition['overdueCount'] ?? 0 }}</div>
                        <div class="text-xs font-medium text-rose-800">ហួសកំណត់</div>
                    </div>
                </div>
            </div>

            {{-- Today's Schedule & Upcoming Exams --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="mb-3 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">កាលវិភាគថ្ងៃនេះ និងការប្រឡងជិតមកដល់</h3>
                        <p class="text-xs text-slate-500">ថ្ងៃនេះ៖ {{ $att['date'] ?? now()->toDateString() }}</p>
                    </div>
                    <a href="{{ route('exam-sessions.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">
                        កាលវិភាគប្រឡង →
                    </a>
                </div>

                @if (count($todaySchedules) === 0 && count($upcomingExams) === 0)
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center text-sm text-slate-500">
                        មិនទាន់មានកាលវិភាគថ្ងៃនេះ ឬការប្រឡងជិតមកដល់នៅឡើយទេ។
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach ($todaySchedules as $sched)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50/70 px-3.5 py-2.5 text-sm">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-slate-900">{{ $sched['subjectName'] }} <span class="text-xs font-normal text-slate-500">({{ $sched['classCode'] }})</span></p>
                                    <p class="truncate text-xs text-slate-500">គ្រូ៖ {{ $sched['teacherName'] ?: '—' }} • បន្ទប់៖ {{ $sched['room'] ?: '—' }}</p>
                                </div>
                                <span class="shrink-0 rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 tabular-nums">
                                    {{ $sched['startTime'] }}–{{ $sched['endTime'] }}
                                </span>
                            </div>
                        @endforeach

                        @foreach ($upcomingExams as $exam)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-amber-100 bg-amber-50/50 px-3.5 py-2.5 text-sm">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-slate-900">{{ $exam['title'] }}</p>
                                    <p class="truncate text-xs text-slate-600">{{ $exam['classCode'] }} • {{ $exam['subjectName'] }} • បន្ទប់ {{ $exam['room'] ?: '—' }}</p>
                                </div>
                                <span class="shrink-0 rounded-lg bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-900 tabular-nums">
                                    {{ $exam['examDate'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Recent Activity Tables --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Recent Enrollments --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">ការចុះឈ្មោះចូលថ្នាក់ថ្មីៗ (៥ ចុងក្រោយ)</h3>
                    <a href="{{ route('admin.enrollments.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">
                        គ្រប់គ្រង →
                    </a>
                </div>

                @if (count($recentEnrollments) === 0)
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center text-sm text-slate-500">
                        មិនទាន់មានការចុះឈ្មោះចូលថ្នាក់នៅឡើយទេ។
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 text-xs font-semibold text-slate-500">
                                    <th class="pb-2 pr-3">សិស្ស</th>
                                    <th class="pb-2 pr-3">ថ្នាក់</th>
                                    <th class="pb-2 pr-3">ថ្ងៃចុះឈ្មោះ</th>
                                    <th class="pb-2 text-right">ស្ថានភាព</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($recentEnrollments as $enr)
                                    <tr>
                                        <td class="py-2.5 pr-3">
                                            <div class="font-medium text-slate-900">{{ $enr['studentName'] }}</div>
                                            <div class="text-xs text-slate-500">{{ $enr['studentCode'] }}</div>
                                        </td>
                                        <td class="py-2.5 pr-3 font-medium text-slate-700">{{ $enr['classCode'] }}</td>
                                        <td class="py-2.5 pr-3 text-xs text-slate-500 tabular-nums">{{ $enr['enrolledDate'] }}</td>
                                        <td class="py-2.5 text-right">
                                            <x-ui.status-badge :label="$enr['statusLabelKm']" tone="info" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Recent Payments --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">ការបង់ប្រាក់ថ្មីៗ (៥ ចុងក្រោយ)</h3>
                    <a href="{{ route('admin.tuition.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">
                        មើលវិក្កយបត្រ →
                    </a>
                </div>

                @if (count($recentPayments) === 0)
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center text-sm text-slate-500">
                        មិនទាន់មានកំណត់ត្រាបង់ប្រាក់នៅឡើយទេ។
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 text-xs font-semibold text-slate-500">
                                    <th class="pb-2 pr-3">បង្កាន់ដៃ / សិស្ស</th>
                                    <th class="pb-2 pr-3">វិធីបង់</th>
                                    <th class="pb-2 text-right">ទឹកប្រាក់</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($recentPayments as $pay)
                                    <tr>
                                        <td class="py-2.5 pr-3">
                                            <div class="font-medium text-slate-900">{{ $pay['studentName'] ?: '—' }}</div>
                                            <div class="text-xs text-slate-500 tabular-nums">{{ $pay['receiptNumber'] }} • {{ $pay['paidAt'] }}</div>
                                        </td>
                                        <td class="py-2.5 pr-3 text-xs text-slate-600">{{ $pay['methodLabelKm'] }}</td>
                                        <td class="py-2.5 text-right font-semibold text-emerald-700 tabular-nums">
                                            ${{ number_format((float) $pay['amount'], 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @else
        {{-- Teacher Dashboard --}}
        @php
            $todaySchedules = $summary['todaySchedules'] ?? [];
            $upcomingExams = $summary['upcomingExams'] ?? [];
            $recentAssignments = $summary['recentAssignments'] ?? [];
        @endphp

        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.summary-stat-card label="ថ្នាក់ទទួលបន្ទុក" :value="$counts['assignedClasses'] ?? 0" tone="info" helperText="ក្នុងឆ្នាំសិក្សាបច្ចុប្បន្ន" />
            <x-ui.summary-stat-card label="ម៉ោងបង្រៀនថ្ងៃនេះ" :value="$counts['todayClasses'] ?? 0" tone="success" helperText="កំណត់ត្រាវត្តមានថ្ងៃនេះ៖ {{ $counts['todayMarkedAttendance'] ?? 0 }}" />
            <x-ui.summary-stat-card label="កិច្ចការផ្ទះកំពុងបើក" :value="$counts['publishedAssignments'] ?? 0" tone="default" helperText="ចូលមើលក្នុងម៉ឺនុយកិច្ចការផ្ទះ" />
            <x-ui.summary-stat-card label="សារមិនទាន់អាន" :value="$unreadCount" tone="warning" helperText="ចុចម៉ឺនុយសារជូនដំណឹងដើម្បីមើល" />
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">កាលវិភាគបង្រៀនថ្ងៃនេះ</h3>
                    <a href="{{ route('schedules.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">មើលពេញមួយសប្តាហ៍ →</a>
                </div>
                @if (count($todaySchedules) === 0)
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center text-sm text-slate-500">
                        ថ្ងៃនេះអ្នកមិនមានម៉ោងបង្រៀនទេ។
                    </div>
                @else
                    <div class="space-y-2.5">
                        @foreach ($todaySchedules as $sched)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50 px-3.5 py-2.5 text-sm">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $sched['subjectName'] }} ({{ $sched['classCode'] }})</p>
                                    <p class="text-xs text-slate-500">បន្ទប់៖ {{ $sched['room'] ?: '—' }}</p>
                                </div>
                                <span class="rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 tabular-nums">
                                    {{ $sched['startTime'] }}–{{ $sched['endTime'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">កិច្ចការផ្ទះ និងការប្រឡងជិតមកដល់</h3>
                    <a href="{{ route('assignments.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">គ្រប់គ្រងកិច្ចការ →</a>
                </div>
                @if (count($recentAssignments) === 0 && count($upcomingExams) === 0)
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center text-sm text-slate-500">
                        មិនទាន់មានកិច្ចការផ្ទះ ឬការប្រឡងជិតមកដល់ទេ។
                    </div>
                @else
                    <div class="space-y-2.5">
                        @foreach ($recentAssignments as $asg)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50 px-3.5 py-2.5 text-sm">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-slate-900">{{ $asg['title'] }}</p>
                                    <p class="text-xs text-slate-500">{{ $asg['classCode'] }} • {{ $asg['subjectName'] }} • ផុតកំណត់ {{ $asg['dueAt'] ?: '—' }}</p>
                                </div>
                                <span class="shrink-0 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 tabular-nums">
                                    {{ $asg['submissionsCount'] }} បញ្ជូន
                                </span>
                            </div>
                        @endforeach

                        @foreach ($upcomingExams as $exam)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-amber-100 bg-amber-50/60 px-3.5 py-2.5 text-sm">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-slate-900">{{ $exam['title'] }}</p>
                                    <p class="text-xs text-slate-600">{{ $exam['classCode'] }} • {{ $exam['subjectName'] }}</p>
                                </div>
                                <span class="shrink-0 rounded-lg bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-900 tabular-nums">
                                    {{ $exam['examDate'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
</x-layouts.app>
