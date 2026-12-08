<?php

use App\Http\Controllers\Web\Admin\AcademicYearController;
use App\Http\Controllers\Web\Admin\EnrollmentController;
use App\Http\Controllers\Web\Admin\ParentController;
use App\Http\Controllers\Web\Admin\SchoolClassController;
use App\Http\Controllers\Web\Admin\StudentController;
use App\Http\Controllers\Web\Admin\SubjectController;
use App\Http\Controllers\Web\Admin\TeacherController;
use App\Http\Controllers\Web\Admin\TuitionController;
use App\Http\Controllers\Web\Admin\UserController as AdminUserController;
use App\Http\Controllers\Web\AssignmentController;
use App\Http\Controllers\Web\AttendanceController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ExamSessionController;
use App\Http\Controllers\Web\GradeController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\ScheduleController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::guard('web')->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active.user', 'role:ADMIN,TEACHER'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/account/password', [AuthController::class, 'showChangePassword'])->name('account.password.edit');
    Route::post('/account/password', [AuthController::class, 'changePassword'])->name('account.password.update');

    // Schedules (Admin & Teacher view)
    Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');

    // Attendance (Admin & Teacher batch marking + history)
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance/batch', [AttendanceController::class, 'batch'])->name('attendance.batch');
    Route::patch('/attendance/{attendance}', [AttendanceController::class, 'update'])->name('attendance.update');

    // Grades & Printable Transcript
    Route::get('/grades', [GradeController::class, 'index'])->name('grades.index');
    Route::post('/grades/batch', [GradeController::class, 'batch'])->name('grades.batch');
    Route::post('/grades/publish', [GradeController::class, 'publish'])->name('grades.publish');
    Route::get('/students/{student}/transcript', [GradeController::class, 'transcript'])->name('students.transcript');

    // Notifications Inbox & Broadcast
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/broadcast', [NotificationController::class, 'broadcast'])->name('notifications.broadcast');

    // Phase 2: Exam Sessions & Assignments (Admin & Teacher)
    Route::get('/exam-sessions', [ExamSessionController::class, 'index'])->name('exam-sessions.index');
    Route::post('/exam-sessions', [ExamSessionController::class, 'store'])->name('exam-sessions.store');
    Route::patch('/exam-sessions/{examSession}', [ExamSessionController::class, 'update'])->name('exam-sessions.update');
    Route::delete('/exam-sessions/{examSession}', [ExamSessionController::class, 'destroy'])->name('exam-sessions.destroy');

    Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
    Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
    Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');
    Route::post('/assignments/{assignment}/publish', [AssignmentController::class, 'publish'])->name('assignments.publish');
    Route::post('/assignments/{assignment}/close', [AssignmentController::class, 'close'])->name('assignments.close');
    Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
    Route::post('/submissions/{submission}/grade', [AssignmentController::class, 'grade'])->name('submissions.grade');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'active.user', 'role:ADMIN'])
    ->group(function (): void {
        Route::get('academic-years', [AcademicYearController::class, 'index'])->name('academic-years.index');
        Route::post('academic-years', [AcademicYearController::class, 'store'])->name('academic-years.store');
        Route::patch('academic-years/{academicYear}', [AcademicYearController::class, 'update'])->name('academic-years.update');
        Route::post('academic-years/{academicYear}/set-current', [AcademicYearController::class, 'setCurrent'])->name('academic-years.set-current');
        Route::delete('academic-years/{academicYear}', [AcademicYearController::class, 'destroy'])->name('academic-years.destroy');

        Route::get('classes', [SchoolClassController::class, 'index'])->name('classes.index');
        Route::post('classes', [SchoolClassController::class, 'store'])->name('classes.store');
        Route::patch('classes/{schoolClass}', [SchoolClassController::class, 'update'])->name('classes.update');
        Route::delete('classes/{schoolClass}', [SchoolClassController::class, 'destroy'])->name('classes.destroy');

        Route::get('subjects', [SubjectController::class, 'index'])->name('subjects.index');
        Route::post('subjects', [SubjectController::class, 'store'])->name('subjects.store');
        Route::patch('subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
        Route::delete('subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');

        Route::get('students', [StudentController::class, 'index'])->name('students.index');
        Route::post('students', [StudentController::class, 'store'])->name('students.store');
        Route::patch('students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::delete('students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
        Route::post('students/{student}/parents', [StudentController::class, 'linkParent'])->name('students.parents.link');
        Route::delete('students/{student}/parents/{parent}', [StudentController::class, 'unlinkParent'])->name('students.parents.unlink');

        Route::get('teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::post('teachers', [TeacherController::class, 'store'])->name('teachers.store');
        Route::patch('teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
        Route::delete('teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');

        Route::get('parents', [ParentController::class, 'index'])->name('parents.index');
        Route::post('parents', [ParentController::class, 'store'])->name('parents.store');
        Route::patch('parents/{parent}', [ParentController::class, 'update'])->name('parents.update');
        Route::delete('parents/{parent}', [ParentController::class, 'destroy'])->name('parents.destroy');

        Route::get('enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');
        Route::post('enrollments', [EnrollmentController::class, 'store'])->name('enrollments.store');
        Route::post('enrollments/bulk', [EnrollmentController::class, 'bulkStore'])->name('enrollments.bulk');
        Route::patch('enrollments/{enrollment}', [EnrollmentController::class, 'update'])->name('enrollments.update');
        Route::delete('enrollments/{enrollment}', [EnrollmentController::class, 'destroy'])->name('enrollments.destroy');

        // Admin-only Schedule CRUD & Grade Lock
        Route::post('schedules', [ScheduleController::class, 'store'])->name('schedules.store');
        Route::patch('schedules/{schedule}', [ScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');
        Route::post('grades/lock', [GradeController::class, 'lock'])->name('grades.lock');

        // Admin User Security & Account Controls
        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('users/{user}/reset-password', [AdminUserController::class, 'resetPassword'])->name('users.reset-password');
        Route::patch('users/{user}/status', [AdminUserController::class, 'updateStatus'])->name('users.status');

        // Tuition Invoices & Payments (Admin only)
        Route::get('tuition', [TuitionController::class, 'index'])->name('tuition.index');
        Route::post('tuition/invoices', [TuitionController::class, 'storeInvoice'])->name('tuition.invoices.store');
        Route::post('tuition/invoices/bulk', [TuitionController::class, 'bulkInvoices'])->name('tuition.invoices.bulk');
        Route::get('tuition/invoices/{invoice}', [TuitionController::class, 'show'])->name('tuition.show');
        Route::post('tuition/invoices/{invoice}/cancel', [TuitionController::class, 'cancelInvoice'])->name('tuition.invoices.cancel');
        Route::post('tuition/payments', [TuitionController::class, 'storePayment'])->name('tuition.payments.store');
        Route::post('tuition/payments/{payment}/void', [TuitionController::class, 'voidPayment'])->name('tuition.payments.void');
    });
