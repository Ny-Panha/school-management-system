<?php

use App\Http\Controllers\Api\V1\AcademicYearController;
use App\Http\Controllers\Api\V1\AdminDashboardController;
use App\Http\Controllers\Api\V1\AssignmentController;
use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\EnrollmentController;
use App\Http\Controllers\Api\V1\ExamSessionController;
use App\Http\Controllers\Api\V1\GradeController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ParentController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ScheduleController;
use App\Http\Controllers\Api\V1\SchoolClassController;
use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Controllers\Api\V1\SubjectController;
use App\Http\Controllers\Api\V1\TeacherController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class);

    Route::prefix('auth')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:login');

        Route::middleware(['auth:sanctum', 'active.user'])->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/change-password', [AuthController::class, 'changePassword']);
        });
    });

    Route::middleware(['auth:sanctum', 'active.user'])->group(function (): void {
        // Admin Real-Time Dashboard Summary (MySQL live aggregates)
        Route::get('/admin/dashboard', AdminDashboardController::class)
            ->middleware('role:ADMIN');

        // Admin User Security & Account Controls
        Route::middleware('role:ADMIN')->group(function (): void {
            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword']);
            Route::patch('/users/{user}/status', [UserController::class, 'updateStatus']);
        });

        // Academic Years (read for all authenticated, write for ADMIN)
        Route::get('/academic-years', [AcademicYearController::class, 'index']);
        Route::middleware('role:ADMIN')->group(function (): void {
            Route::post('/academic-years', [AcademicYearController::class, 'store']);
            Route::patch('/academic-years/{academicYear}', [AcademicYearController::class, 'update']);
            Route::post('/academic-years/{academicYear}/set-current', [AcademicYearController::class, 'setCurrent']);
            Route::delete('/academic-years/{academicYear}', [AcademicYearController::class, 'destroy']);
        });

        // Classes (scoped read for all authenticated, write for ADMIN)
        Route::get('/classes', [SchoolClassController::class, 'index']);
        Route::get('/classes/{schoolClass}', [SchoolClassController::class, 'show']);
        Route::middleware('role:ADMIN')->group(function (): void {
            Route::post('/classes', [SchoolClassController::class, 'store']);
            Route::patch('/classes/{schoolClass}', [SchoolClassController::class, 'update']);
            Route::delete('/classes/{schoolClass}', [SchoolClassController::class, 'destroy']);
        });

        // Subjects (read for all authenticated, write for ADMIN)
        Route::get('/subjects', [SubjectController::class, 'index']);
        Route::middleware('role:ADMIN')->group(function (): void {
            Route::post('/subjects', [SubjectController::class, 'store']);
            Route::patch('/subjects/{subject}', [SubjectController::class, 'update']);
            Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy']);
        });

        // Students
        Route::get('/students', [StudentController::class, 'index'])->middleware('role:ADMIN,TEACHER');
        Route::get('/students/{student}', [StudentController::class, 'show']);
        Route::middleware('role:ADMIN')->group(function (): void {
            Route::post('/students', [StudentController::class, 'store']);
            Route::patch('/students/{student}', [StudentController::class, 'update']);
            Route::delete('/students/{student}', [StudentController::class, 'destroy']);
            Route::post('/students/{student}/parents', [StudentController::class, 'linkParent']);
            Route::delete('/students/{student}/parents/{parent}', [StudentController::class, 'unlinkParent']);
        });

        // Teachers
        Route::get('/teachers', [TeacherController::class, 'index'])->middleware('role:ADMIN,TEACHER');
        Route::get('/teachers/{teacher}', [TeacherController::class, 'show'])->middleware('role:ADMIN,TEACHER');
        Route::middleware('role:ADMIN')->group(function (): void {
            Route::post('/teachers', [TeacherController::class, 'store']);
            Route::patch('/teachers/{teacher}', [TeacherController::class, 'update']);
            Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy']);
        });

        // Parents
        Route::get('/parents', [ParentController::class, 'index'])->middleware('role:ADMIN');
        Route::get('/parents/{parent}', [ParentController::class, 'show'])->middleware('role:ADMIN,PARENT');
        Route::patch('/parents/{parent}', [ParentController::class, 'update'])->middleware('role:ADMIN,PARENT');
        Route::middleware('role:ADMIN')->group(function (): void {
            Route::post('/parents', [ParentController::class, 'store']);
            Route::delete('/parents/{parent}', [ParentController::class, 'destroy']);
        });

        // Enrollments (scoped read for all authenticated, write for ADMIN)
        Route::get('/enrollments', [EnrollmentController::class, 'index']);
        Route::middleware('role:ADMIN')->group(function (): void {
            Route::post('/enrollments', [EnrollmentController::class, 'store']);
            Route::post('/enrollments/bulk', [EnrollmentController::class, 'bulkStore']);
            Route::patch('/enrollments/{enrollment}', [EnrollmentController::class, 'update']);
            Route::delete('/enrollments/{enrollment}', [EnrollmentController::class, 'destroy']);
        });

        // Schedules (scoped read for all authenticated, write for ADMIN)
        Route::get('/schedules', [ScheduleController::class, 'index']);
        Route::middleware('role:ADMIN')->group(function (): void {
            Route::post('/schedules', [ScheduleController::class, 'store']);
            Route::patch('/schedules/{schedule}', [ScheduleController::class, 'update']);
            Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy']);
        });

        // Attendance (scoped read & summary for all authenticated, marking for ADMIN & TEACHER)
        Route::get('/attendances', [AttendanceController::class, 'index']);
        Route::get('/students/{student}/attendance-summary', [AttendanceController::class, 'studentSummary']);
        Route::middleware('role:ADMIN,TEACHER')->group(function (): void {
            Route::get('/attendances/roster', [AttendanceController::class, 'roster']);
            Route::post('/attendances/batch', [AttendanceController::class, 'batch']);
            Route::post('/attendances/bulk', [AttendanceController::class, 'batch']);
            Route::patch('/attendances/{attendance}', [AttendanceController::class, 'update']);
        });

        // Grades & Transcript (scoped published read for Student/Parent, grading for ADMIN & TEACHER, lock for ADMIN)
        Route::get('/grades', [GradeController::class, 'index']);
        Route::get('/students/{student}/transcript', [GradeController::class, 'transcript']);
        Route::middleware('role:ADMIN,TEACHER')->group(function (): void {
            Route::post('/grades/batch', [GradeController::class, 'batch']);
            Route::post('/grades/bulk', [GradeController::class, 'batch']);
            Route::patch('/grades/{grade}', [GradeController::class, 'update']);
            Route::post('/grades/publish', [GradeController::class, 'publish']);
        });
        Route::middleware('role:ADMIN')->group(function (): void {
            Route::post('/grades/lock', [GradeController::class, 'lock']);
        });

        // Tuition Invoices & Payments (scoped read for Student/Parent/Admin, write for ADMIN)
        Route::get('/invoices', [InvoiceController::class, 'index']);
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show']);
        Route::get('/payments', [PaymentController::class, 'index']);
        Route::middleware('role:ADMIN')->group(function (): void {
            Route::post('/invoices', [InvoiceController::class, 'store']);
            Route::post('/invoices/bulk', [InvoiceController::class, 'bulkStore']);
            Route::post('/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel']);
            Route::post('/payments', [PaymentController::class, 'store']);
            Route::post('/payments/{payment}/void', [PaymentController::class, 'void']);
        });

        // Notifications (own inbox for all authenticated, broadcast for ADMIN & TEACHER)
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
        Route::middleware('role:ADMIN,TEACHER')->group(function (): void {
            Route::post('/notifications', [NotificationController::class, 'broadcast']);
        });

        // Phase 2: Exam Sessions
        Route::get('/exam-sessions', [ExamSessionController::class, 'index']);
        Route::middleware('role:ADMIN,TEACHER')->group(function (): void {
            Route::post('/exam-sessions', [ExamSessionController::class, 'store']);
            Route::patch('/exam-sessions/{examSession}', [ExamSessionController::class, 'update']);
            Route::delete('/exam-sessions/{examSession}', [ExamSessionController::class, 'destroy']);
        });

        // Phase 2: Assignments & Submissions
        Route::get('/assignments', [AssignmentController::class, 'index']);
        Route::get('/assignments/{assignment}', [AssignmentController::class, 'show']);
        Route::middleware('role:STUDENT')->group(function (): void {
            Route::post('/assignments/{assignment}/submit', [AssignmentController::class, 'submit']);
        });
        Route::middleware('role:ADMIN,TEACHER')->group(function (): void {
            Route::post('/assignments', [AssignmentController::class, 'store']);
            Route::patch('/assignments/{assignment}', [AssignmentController::class, 'update']);
            Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy']);
            Route::post('/assignments/{assignment}/publish', [AssignmentController::class, 'publish']);
            Route::post('/assignments/{assignment}/close', [AssignmentController::class, 'close']);
            Route::get('/assignments/{assignment}/submissions', [AssignmentController::class, 'submissions']);
            Route::post('/submissions/{submission}/grade', [AssignmentController::class, 'grade']);
        });
    });
});
