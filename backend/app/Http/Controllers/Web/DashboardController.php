<?php

namespace App\Http\Controllers\Web;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\SchoolClass;
use App\Models\SmsNotification;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $currentYear = AcademicYear::query()->where('is_current', true)->first();

        $today = now((string) config('sms.display_timezone', 'Asia/Phnom_Penh'))->toDateString();
        $todayAttCounts = Attendance::query()
            ->whereDate('attendance_date', $today)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $todayPresent = (int) ($todayAttCounts[AttendanceStatus::PRESENT->value] ?? 0)
            + (int) ($todayAttCounts[AttendanceStatus::LATE->value] ?? 0);
        $todayTotal = (int) $todayAttCounts->sum();
        $attendanceRateToday = $todayTotal > 0 ? round(($todayPresent / $todayTotal) * 100, 1) : 100.0;

        $tuitionCollectedUsd = 0.0;
        $tuitionOutstandingUsd = 0.0;

        if ($user->role === UserRole::ADMIN) {
            $invoiceTotals = Invoice::query()
                ->where('currency', 'USD')
                ->where('status', '!=', InvoiceStatus::CANCELLED->value)
                ->selectRaw('COALESCE(SUM(total_amount), 0) as billed, COALESCE(SUM(paid_amount), 0) as paid')
                ->first();

            $tuitionCollectedUsd = (float) ($invoiceTotals?->paid ?? 0);
            $tuitionOutstandingUsd = max(0.0, (float) ($invoiceTotals?->billed ?? 0) - $tuitionCollectedUsd);
        }

        $stats = [
            'students' => Student::query()->count(),
            'teachers' => Teacher::query()->count(),
            'classes' => SchoolClass::query()
                ->when($currentYear, fn ($q) => $q->where('academic_year_id', $currentYear->id))
                ->count(),
            'subjects' => Subject::query()->count(),
            'enrollments' => Enrollment::query()
                ->where('status', EnrollmentStatus::ACTIVE->value)
                ->when($currentYear, fn ($q) => $q->where('academic_year_id', $currentYear->id))
                ->count(),
            'attendanceRateToday' => $attendanceRateToday,
            'todayAttendanceCount' => $todayTotal,
            'tuitionCollectedUsd' => $tuitionCollectedUsd,
            'tuitionOutstandingUsd' => $tuitionOutstandingUsd,
            'unreadNotifications' => SmsNotification::query()
                ->where('recipient_user_id', $user->id)
                ->where('is_read', false)
                ->count(),
        ];

        return view('pages.dashboard', [
            'user' => $user,
            'currentYear' => $currentYear,
            'stats' => $stats,
        ]);
    }
}
