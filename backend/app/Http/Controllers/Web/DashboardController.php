<?php

namespace App\Http\Controllers\Web;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $currentYear = AcademicYear::query()
            ->where('is_current', true)
            ->first();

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
        ];

        return view('pages.dashboard', [
            'user' => $request->user(),
            'currentYear' => $currentYear,
            'stats' => $stats,
        ]);
    }
}
