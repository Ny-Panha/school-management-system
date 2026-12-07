# 04 — Project Structure & Shared REST API Spec (`/api/v1`)

- **Project:** School Management System (`school_management_system` / SMS)
- **Document Owner:** `Architect` Agent
- **Base URL (Local):** `http://127.0.0.1:8000/api/v1` (Web Portal at `http://127.0.0.1:8000`)
- **Content-Type:** `application/json; charset=utf-8`
- **Status:** Draft v2.0 (Aligned to Laravel + Sanctum + MySQL/MariaDB + Flutter)
- **Last Updated:** 2026-12-07

---

## 1. Proposed Folder Structure (2 App Folders)

កាត់បន្ថយពី 3 projects មកសល់តែ **2 app folders (`backend/` និង `mobile/`)** ងាយស្រួលអភិវឌ្ឍលើ Windows (Laragon / XAMPP + Flutter)៖

```text
school_management_system/
├── .agents/                                    # Agent profiles & STATE.md (IDE/CLI sync memory)
├── docs/                                       # Single source of truth (Architect agent only)
│   ├── research/
│   │   └── 01-requirements-and-scope.md
│   ├── dfd/
│   │   └── 02-dfd-levels-0-1-2.md
│   ├── database/
│   │   └── 03-erd-and-schema.md
│   ├── api/
│   │   └── 04-project-structure-and-api-spec.md
│   └── ui/
│       └── 05-ui-component-spec.md
├── backend/                                    # Laravel 11+ (Blade Web Portal + Sanctum /api/v1 + MySQL)
│   ├── app/
│   │   ├── Enums/                              # PHP 8.2 Backed Enums (UserRole, AttendanceStatus, ...)
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   ├── Web/                        # Admin & Teacher Blade Controllers
│   │   │   │   └── Api/V1/                     # Shared REST API Controllers (/api/v1)
│   │   │   ├── Middleware/                     # EnsureUserHasRole (role:ADMIN,TEACHER), EnsureActiveUser
│   │   │   ├── Requests/                       # Laravel FormRequest validation classes
│   │   │   └── Resources/                      # Eloquent JsonResource (camelCase JSON contracts)
│   │   ├── Models/                             # 15 Core Eloquent Models + SoftDeletes + Scopes
│   │   ├── Policies/                           # Row-level ownership policies (Student/Parent/Teacher)
│   │   └── Services/                           # AttendanceService, GradingService, BillingService, ScheduleConflictService
│   ├── bootstrap/
│   │   └── app.php                             # API exception envelope + middleware aliases (role)
│   ├── config/
│   │   ├── sanctum.php
│   │   └── sms.php                             # Grading scale A-F, edit windows, currency formats
│   ├── database/
│   │   ├── migrations/                         # 15 Core Tables (MySQL/MariaDB InnoDB) + Sanctum tables
│   │   └── seeders/                            # DatabaseSeeder (Admin, Teacher, Student, Parent, 2026-2027, 12A)
│   ├── resources/
│   │   ├── css/app.css                         # Tailwind CSS + Kantumruy Pro font config
│   │   ├── js/app.js                           # Alpine.js & interactive helpers
│   │   └── views/
│   │       ├── components/                     # Reusable Blade UI Components (see 05-ui-component-spec.md)
│   │       ├── layouts/                        # app.blade.php, guest.blade.php
│   │       └── pages/                          # admin/*, teacher/*, auth/*
│   ├── routes/
│   │   ├── web.php                             # Session-authenticated Admin/Teacher Blade routes
│   │   └── api.php                             # /api/v1 REST routes (Sanctum Bearer + role middleware)
│   ├── tests/
│   │   ├── Feature/                            # Auth, RBAC, Enrollment, Attendance, Grading, Billing tests
│   │   └── Unit/                               # Grading calculation & conflict helpers
│   ├── .env.example
│   ├── composer.json
│   └── package.json                            # Vite + Tailwind CSS build scripts
├── mobile/                                     # Flutter 3+ / Dart (Student / Parent / Teacher App)
│   ├── lib/
│   │   ├── core/
│   │   │   ├── config/                         # env.dart (API baseUrl)
│   │   │   ├── network/                        # dio_client.dart + Sanctum Bearer interceptor
│   │   │   ├── router/                         # app_router.dart (GoRouter + role redirect guards)
│   │   │   ├── storage/                        # token_storage.dart (flutter_secure_storage)
│   │   │   ├── theme/                          # app_theme.dart (Kantumruy Pro, semantic colors)
│   │   │   └── constants/                      # khmer_labels.dart (enum -> Khmer map)
│   │   ├── models/                             # Dart DTOs matching /api/v1 JsonResources
│   │   ├── providers/                          # AuthProvider, SelectedChildProvider (for Parent), module providers
│   │   ├── services/                           # auth_service.dart, schedule_service.dart, ...
│   │   ├── widgets/                            # Reusable Flutter widgets (see 05-ui-component-spec.md)
│   │   └── screens/                            # auth/, home/, schedule/, attendance/, grades/, fees/, notifications/
│   ├── test/                                   # Flutter unit & widget tests
│   └── pubspec.yaml
└── .gitignore
```

> **Shared Business Logic Advantage:** ដោយសារ Web Portal នៅក្នុង Laravel `backend/` ផ្ទាល់, Blade Controllers និង API Controllers អាចហៅ **Services (`AttendanceService`, `GradingService`, `BillingService`, `ScheduleConflictService`)** តែមួយរួមគ្នា មិនមាន business logic ស្ទួនឡើយ។

---

## 2. Standard JSON Response & Error Envelopes

### 2.1 Single Resource / Action Success
```json
{
  "success": true,
  "message": "ប្រតិបត្តិការជោគជ័យ",
  "data": {
    "id": 1
  }
}
```

### 2.2 Paginated List Success
Query conventions: `?page=1&limit=20&search=sokha&sortBy=createdAt&sortOrder=desc` (`limit` max `100`).
```json
{
  "success": true,
  "message": "OK",
  "data": [],
  "meta": {
    "page": 1,
    "limit": 20,
    "total": 145,
    "totalPages": 8
  }
}
```

### 2.3 Standard Error Envelope
```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "ទិន្នន័យបញ្ចូលមិនត្រឹមត្រូវ",
    "details": [
      {
        "field": "dueDate",
        "message": "ថ្ងៃផុតកំណត់ត្រូវធំជាង ឬស្មើថ្ងៃចេញវិក្កយបត្រ"
      }
    ]
  }
}
```

### 2.4 Canonical Error Codes & HTTP Statuses
| HTTP Status | Error `code` | Meaning |
| :---: | :--- | :--- |
| `400` | `VALIDATION_ERROR` | Laravel `FormRequest` validation failed (rendered as standard envelope in `bootstrap/app.php`) |
| `400` | `BUSINESS_RULE_VIOLATION` | Overpayment, invalid state transition, capacity full, locked grade |
| `401` | `UNAUTHORIZED` | Missing, expired, or revoked Sanctum Bearer token / unauthenticated session |
| `403` | `FORBIDDEN` | Valid auth, but `role:` middleware or Laravel `Policy` row-level ownership denied |
| `404` | `NOT_FOUND` | Record missing or soft-deleted (`deleted_at IS NOT NULL`) |
| `409` | `CONFLICT` | Duplicate unique field (`email`, `studentCode`, enrollment, schedule time conflict) |
| `429` | `RATE_LIMITED` | Too many login/auth requests (`throttle:login`) |
| `500` | `INTERNAL_ERROR` | Unexpected server error (never leak stack trace or SQL when `APP_DEBUG=false`) |

> **Field Naming Convention:** MySQL columns ប្រើ `snake_case` (`student_code`, `created_at`), ចំណែក JSON API payloads ប្រើ `camelCase` (`studentCode`, `createdAt`) ជាប់លាប់តាម Laravel `JsonResource` ដើម្បីឱ្យ Flutter models ស្អាត និងស្របគ្នា។

---

## 3. Authentication: Laravel Sanctum (Mobile) + Session Auth (Web Blade)

### 3.1 Mobile App (`/api/v1` — Laravel Sanctum Bearer Token)
- **Header:** `Authorization: Bearer <plainTextToken>` + `Accept: application/json`
- **Token Lifecycle:**
  - `POST /api/v1/auth/login` ផ្ទៀងផ្ទាត់ `identifier` (`email` ឬ `username`) + `password` តាម `Hash::check()`, ពិនិត្យ `users.status === 'ACTIVE'` និង `deleted_at === null`, រួចបង្កើត Sanctum token (`$user->createToken($deviceName ?? 'mobile')->plainTextToken`) ជាមួយ ability/expiration (`config/sanctum.php`, e.g. `expiration => 10080` = 7 ថ្ងៃ ឬ configurable)។
  - **Storage Rule (Flutter):** រក្សាទុក token ក្នុង **`flutter_secure_storage`** (NEVER `SharedPreferences` plain text) ហើយភ្ជាប់តាម `Dio` interceptor។
  - **Logout / Revoke:** `POST /api/v1/auth/logout` លុប token បច្ចុប្បន្ន (`$request->user()->currentAccessToken()->delete()`) ឬ `logoutAll` លុប tokens ទាំងអស់ (`$user->tokens()->delete()`)។
  - **Password Change:** `PATCH /api/v1/auth/change-password` ផ្ទៀងផ្ទាត់ `currentPassword`, update `password_hash`, និង revoke tokens ចាស់ទាំងអស់ (លើកលែង current token ឬតម្រូវឱ្យ login ឡើងវិញ)។
  - **Token Refresh / Re-issue (Optional):** `POST /api/v1/auth/refresh` (protected by `auth:sanctum`) rotate token ថ្មី និងលុប token ចាស់។

### 3.2 Web Portal (`routes/web.php` — Laravel Session + CSRF)
- Admin និង Teacher ចូលប្រើ Web Portal តាម standard Laravel **Session Cookie (`web` guard)** + `@csrf` protection លើគ្រប់ form/POST/PATCH/DELETE។
- Login form (`POST /login`) ប្រើ rate limiter ដូចគ្នា (`throttle:login`), ពិនិត្យ `status === 'ACTIVE'` និងអនុញ្ញាតតែ role `ADMIN` និង `TEACHER` សម្រាប់ Web dashboard (`STUDENT` / `PARENT` ត្រូវណែនាំទៅ Mobile App)។

### 3.3 Middleware Pipeline & Role Guards
- **API Route Pipeline:** `auth:sanctum` → `active.user` (reject `401`/`403` if suspended/deleted) → `role:ADMIN,TEACHER,...` (`EnsureUserHasRole`) → `FormRequest` validation → `Policy` / `authorize()` row-level ownership check → `Controller` → `Service` (`DB::transaction`).
- **Role Middleware Usage Example:**
  - `Route::middleware(['auth:sanctum', 'active.user', 'role:ADMIN'])`
  - `Route::middleware(['auth:sanctum', 'active.user', 'role:ADMIN,TEACHER'])`
- **Row-Level Scope (Policies):**
  - `TEACHER`: ត្រួតពិនិត្យថា class/subject ស្ថិតក្នុង `schedules.teacher_id` ឬ `classes.homeroom_teacher_id`។
  - `STUDENT`: derive `student_id` ពី `$request->user()->student->id`។
  - `PARENT`: ផ្ទៀងផ្ទាត់តាម `student_parents` (`$parent->students()->where('students.id', $studentId)->exists()`)។

---

## 4. Shared REST API Endpoints (`/api/v1`)

### 4.1 System & Auth (`1.0 Auth & RBAC`)
| Method | Endpoint | Allowed Roles | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/health` | Public | Server & MySQL/MariaDB connectivity check (`DB::select('SELECT 1')`) |
| `POST` | `/auth/login` | Public (`throttle:login`) | `{ identifier (email/username), password, deviceName? }` → returns `{ token, tokenType: "Bearer", user }` |
| `POST` | `/auth/refresh` | Any authenticated (`auth:sanctum`) | Rotate Sanctum Bearer token (delete current token & issue new one) |
| `POST` | `/auth/logout` | Any authenticated (`auth:sanctum`) | Revoke current Sanctum token (`currentAccessToken()->delete()`) |
| `GET` | `/auth/me` | Any authenticated (`auth:sanctum`) | Get current user + role profile (`student`/`teacher`/`parent`, plus linked children for `PARENT`) |
| `PATCH` | `/auth/change-password` | Any authenticated (`auth:sanctum`) | `{ currentPassword, newPassword, newPasswordConfirmation }` → updates `password_hash` & revokes old tokens |

### 4.2 Users & Profiles (`D1`–`D5`)
| Method | Endpoint | Allowed Roles | Key Query / Body & Notes |
| :--- | :--- | :--- | :--- |
| `GET` | `/users` | `ADMIN` | Filter: `role`, `status`, `search`, pagination |
| `POST` | `/users` | `ADMIN` | Create user account (optionally with nested profile in `DB::transaction`) |
| `GET` | `/users/{id}` | `ADMIN` | Get user details |
| `PATCH` | `/users/{id}` | `ADMIN` | Update `fullName`, `phone`, `status`, `role` |
| `DELETE` | `/users/{id}` | `ADMIN` | Soft-delete user (`deleted_at`, `status = INACTIVE`) + revoke Sanctum tokens |
| `GET` | `/students` | `ADMIN`, `TEACHER` (assigned) | Filter: `classId`, `academicYearId`, `gender`, `search` |
| `POST` | `/students` | `ADMIN` | Creates `users` (`STUDENT`) + `students` atomically |
| `GET` | `/students/{id}` | `ADMIN`, `TEACHER` (assigned), `STUDENT` (own), `PARENT` (linked) | Returns student profile + active enrollment summary |
| `PATCH` | `/students/{id}` | `ADMIN` | Update student profile |
| `DELETE` | `/students/{id}` | `ADMIN` | Soft-delete student |
| `GET` | `/teachers` | `ADMIN`, `TEACHER` (basic directory) | Filter: `specialization`, `search` |
| `POST` | `/teachers` | `ADMIN` | Creates `users` (`TEACHER`) + `teachers` atomically |
| `GET` | `/teachers/{id}` | `ADMIN`, `TEACHER` (own/basic) | Full details for `ADMIN`/own; omit sensitive address/personal phone otherwise |
| `PATCH` | `/teachers/{id}` | `ADMIN` | Update teacher profile |
| `DELETE` | `/teachers/{id}` | `ADMIN` | Soft-delete teacher |
| `GET` | `/parents` | `ADMIN` | Filter: `search` |
| `POST` | `/parents` | `ADMIN` | Creates `users` (`PARENT`) + `parents` atomically |
| `GET` | `/parents/{id}` | `ADMIN`, `PARENT` (own) | Includes linked students list |
| `PATCH` | `/parents/{id}` | `ADMIN`, `PARENT` (own contact only) | `PARENT` can update `phone`, `address`, `occupation` only |
| `POST` | `/students/{studentId}/parents` | `ADMIN` | Link parent: `{ parentId, relationship, isPrimary, receiveAlerts }` |
| `DELETE` | `/students/{studentId}/parents/{parentId}` | `ADMIN` | Remove parent-student link |

### 4.3 Academic Years, Classes & Subjects (`D6`–`D8`)
| Method | Endpoint | Allowed Roles | Key Query / Body & Notes |
| :--- | :--- | :--- | :--- |
| `GET` | `/academic-years` | All authenticated | List academic years (`isCurrent` sorted first) |
| `POST` | `/academic-years` | `ADMIN` | `{ name, startDate, endDate, isCurrent }` (`DB::transaction` unsets prior `isCurrent`) |
| `PATCH` | `/academic-years/{id}` | `ADMIN` | Update dates/name or toggle `isCurrent` |
| `DELETE` | `/academic-years/{id}` | `ADMIN` | Soft-delete (reject `400` if linked to active classes) |
| `GET` | `/classes` | All authenticated (scoped) | Filter: `academicYearId`, `gradeLevel`, `homeroomTeacherId`, `search` |
| `POST` | `/classes` | `ADMIN` | `{ academicYearId, homeroomTeacherId?, code, name, gradeLevel, section?, room?, capacity }` |
| `GET` | `/classes/{id}` | All authenticated (scoped) | Includes homeroom teacher + active enrolled count (`withCount`) |
| `PATCH` | `/classes/{id}` | `ADMIN` | Update class details |
| `DELETE` | `/classes/{id}` | `ADMIN` | Soft-delete (reject `400` if active enrollments exist) |
| `GET` | `/subjects` | All authenticated | Filter: `search` |
| `POST` | `/subjects` | `ADMIN` | `{ code, name, khmerName?, credits, maxScore, passScore, description? }` |
| `PATCH` | `/subjects/{id}` | `ADMIN` | Update subject |
| `DELETE` | `/subjects/{id}` | `ADMIN` | Soft-delete subject |

### 4.4 Enrollments (`D9`)
| Method | Endpoint | Allowed Roles | Key Query / Body & Notes |
| :--- | :--- | :--- | :--- |
| `GET` | `/enrollments` | `ADMIN`, `TEACHER` (assigned), `STUDENT` (own), `PARENT` (linked) | Filter: `academicYearId`, `classId`, `studentId`, `status` |
| `POST` | `/enrollments` | `ADMIN` | Single enroll: `{ studentId, classId, academicYearId, rollNumber?, enrolledAt? }` (checks capacity!) |
| `POST` | `/enrollments/bulk` | `ADMIN` | Batch enroll: `{ classId, academicYearId, studentIds: [] }` (transactional capacity check) |
| `PATCH` | `/enrollments/{id}` | `ADMIN` | Update `status` (`ACTIVE`/`COMPLETED`/`TRANSFERRED`/`DROPPED`), `rollNumber`, or transfer `classId` |
| `DELETE` | `/enrollments/{id}` | `ADMIN` | Soft-delete enrollment |

### 4.5 Schedules / Timetable (`D10`)
| Method | Endpoint | Allowed Roles | Key Query / Body & Notes |
| :--- | :--- | :--- | :--- |
| `GET` | `/schedules` | All authenticated (scoped) | Filter: `classId`, `teacherId`, `academicYearId`, `dayOfWeek` (`1..7`), `studentId` (Parent/Student) |
| `POST` | `/schedules` | `ADMIN` | `{ classId, subjectId, teacherId, dayOfWeek, startTime, endTime, room? }` → validates **time-range overlap** (`start_time < existing_end AND end_time > existing_start`) for class, teacher, and room (`409 CONFLICT`) |
| `PATCH` | `/schedules/{id}` | `ADMIN` | Update slot + re-run overlap checks |
| `DELETE` | `/schedules/{id}` | `ADMIN` | Soft-delete schedule slot |

### 4.6 Attendance (`D11`)
| Method | Endpoint | Allowed Roles | Key Query / Body & Notes |
| :--- | :--- | :--- | :--- |
| `GET` | `/attendances` | `ADMIN`, `TEACHER` (assigned), `STUDENT` (own), `PARENT` (linked) | Filter: `classId`, `scheduleId`, `studentId`, `enrollmentId`, `dateFrom`, `dateTo`, `status` |
| `GET` | `/attendances/roster` | `ADMIN`, `TEACHER` (assigned) | Query: `classId`, `date` (`YYYY-MM-DD`), `scheduleId?` → returns enrolled students + existing marked status |
| `POST` | `/attendances/bulk` | `ADMIN`, `TEACHER` (assigned) | Upsert roll-call in `DB::transaction`; auto-triggers `ATTENDANCE` notifications to linked parents on `ABSENT`/`LATE` |
| `PATCH` | `/attendances/{id}` | `ADMIN`, `TEACHER` (assigned, within 7-day edit window) | Update single entry `{ status, note? }` |
| `GET` | `/students/{studentId}/attendance-summary` | `ADMIN`, `TEACHER` (assigned), `STUDENT` (own), `PARENT` (linked) | Query: `academicYearId`, `dateFrom?`, `dateTo?` → counts (`present`, `absent`, `late`, `excused`, `ratePercent`) |

**Sample Request — `POST /api/v1/attendances/bulk`:**
```json
{
  "classId": 10,
  "scheduleId": 24,
  "attendanceDate": "2026-12-07",
  "records": [
    { "enrollmentId": 101, "status": "PRESENT", "note": null },
    { "enrollmentId": 102, "status": "ABSENT", "note": "ឈឺ (ឪពុកម្តាយទាក់ទងមក)" },
    { "enrollmentId": 103, "status": "LATE", "note": "យឺត 15 នាទី" }
  ]
}
```

### 4.7 Grades & Transcripts (`D12`)
| Method | Endpoint | Allowed Roles | Key Query / Body & Notes |
| :--- | :--- | :--- | :--- |
| `GET` | `/grades` | `ADMIN`, `TEACHER` (assigned), `STUDENT` (own, published only), `PARENT` (linked, published only) | Filter: `classId`, `subjectId`, `studentId`, `enrollmentId`, `termCode`, `assessmentType` |
| `POST` | `/grades/bulk` | `ADMIN`, `TEACHER` (assigned subject/class) | Bulk upsert scores; auto-computes `letterGrade` & `gpaPoint`; rejects `400` if `isLocked = true` |
| `PATCH` | `/grades/{id}` | `ADMIN`, `TEACHER` (assigned, unlocked only) | Update score/weight/remark |
| `POST` | `/grades/publish` | `ADMIN`, `TEACHER` (assigned) | `{ classId, subjectId, termCode, assessmentType?, isPublished: true }` → sends `GRADE` alerts when published |
| `POST` | `/grades/lock` | `ADMIN` | `{ classId, subjectId?, termCode, isLocked: true }` → prevents further teacher edits |
| `GET` | `/students/{studentId}/transcript` | `ADMIN`, `TEACHER` (assigned), `STUDENT` (own), `PARENT` (linked) | Query: `academicYearId`, `termCode?` → subject breakdown, weighted average, GPA, pass/fail status |

### 4.8 Tuition Invoices & Payments (`D13`–`D14`)
| Method | Endpoint | Allowed Roles | Key Query / Body & Notes |
| :--- | :--- | :--- | :--- |
| `GET` | `/invoices` | `ADMIN`, `STUDENT` (own), `PARENT` (linked) | Filter: `studentId`, `academicYearId`, `status`, `dueBefore`, `search` |
| `POST` | `/invoices` | `ADMIN` | `{ studentId, academicYearId, enrollmentId?, title, description?, subtotal, discount?, currency, issueDate, dueDate, status? }` → auto-generates `invoiceNumber` (e.g. `INV-2026-0001`) + sends `INVOICE` notification |
| `GET` | `/invoices/{id}` | `ADMIN`, `STUDENT` (own), `PARENT` (linked) | Returns invoice + nested `payments[]` + computed `remainingAmount` |
| `PATCH` | `/invoices/{id}` | `ADMIN` | Edit allowed only while `paidAmount === 0` and not `CANCELLED` |
| `POST` | `/invoices/{id}/cancel` | `ADMIN` | Cancel invoice (reject `400` if completed payments exist; must void payments first) |
| `GET` | `/payments` | `ADMIN`, `STUDENT` (own), `PARENT` (linked) | Filter: `invoiceId`, `studentId`, `method`, `status`, `dateFrom`, `dateTo` |
| `POST` | `/payments` | `ADMIN` | `{ invoiceId, amount, method, referenceNo?, paidAt?, note? }` → `DB::transaction` + `lockForUpdate()`: verify `amount <= remainingAmount`, insert `COMPLETED` payment with `receiptNumber` (`RCP-2026-0001`), recalculate `invoices.paidAmount` & `status`, notify student/parents |
| `POST` | `/payments/{id}/void` | `ADMIN` | `{ status: "VOIDED" | "REFUNDED", voidReason }` → `DB::transaction`: update payment + recalculate parent invoice `paidAmount` & `status` |

### 4.9 Notifications & Reports (`D15` & Aggregations)
| Method | Endpoint | Allowed Roles | Key Query / Body & Notes |
| :--- | :--- | :--- | :--- |
| `GET` | `/notifications` | All authenticated (own) | Filter: `isRead`, `type`, pagination + returns `unreadCount` |
| `POST` | `/notifications` | `ADMIN` (any/role/class), `TEACHER` (assigned class students/parents) | Manual broadcast: `{ targetType: "USER" | "CLASS" | "ROLE", targetIds[], includeParents?, type, title, body }` |
| `PATCH` | `/notifications/{id}/read` | All authenticated (own) | Sets `isRead = true`, `readAt = NOW()` |
| `PATCH` | `/notifications/read-all` | All authenticated (own) | Marks all unread notifications for current user as read |
| `GET` | `/reports/dashboard` | All authenticated (role-tailored) | KPIs: `ADMIN` (total students/teachers/classes, today's attendance %, tuition collected vs outstanding), `TEACHER` (assigned classes & today's slots), `STUDENT`/`PARENT` (summary) |
| `GET` | `/reports/attendance` | `ADMIN`, `TEACHER` (assigned) | Filter: `academicYearId`, `classId`, `dateFrom`, `dateTo` |
| `GET` | `/reports/grades` | `ADMIN`, `TEACHER` (assigned) | Filter: `academicYearId`, `classId`, `subjectId`, `termCode` (averages, pass rate, distribution) |
| `GET` | `/reports/finance` | `ADMIN` only | Filter: `academicYearId`, `currency`, `dateFrom`, `dateTo` (billed, collected, partial, overdue totals) |

---

## 5. Key API Validation & Security Invariants (For `Tasks` & `Review`)
1. **No Mass Assignment:** គ្រប់ endpoint ត្រូវ validate តាម Laravel `FormRequest` និងប្រើ `$request->validated()` + `$fillable` explicit fields ជានិច្ច (ហាម `$request->all()` ផ្ទាល់)។
2. **Row-Level Ownership Mandatory:** `STUDENT` និង `PARENT` endpoint ទាំងអស់ ត្រូវ derive ownership ពី `$request->user()` (Sanctum) និង Laravel `Policy` មិនមែនជឿលើ `studentId` parameter ដោយគ្មានការផ្ទៀងផ្ទាត់ `student_parents` ឡើយ។
3. **Currency Match on Payment:** `payments.currency` ត្រូវតែស្មើ `invoices.currency` ជានិច្ច (MVP មិនធ្វើ auto FX conversion ទេ)។
4. **Concurrency Safety on Payment:** ប្រើ `DB::transaction(...)` ជាមួយ `Invoice::whereKey($invoiceId)->lockForUpdate()->firstOrFail()` ដើម្បីការពារ double-click payment លើស `total_amount`។
5. **Unpublished Grades Hidden:** `GET /grades` និង `GET /students/{id}/transcript` ត្រូវ filter `is_published = 1` ជានិច្ចសម្រាប់ `STUDENT` និង `PARENT`។
6. **Avoid N+1 Queries:** ប្រើ Eloquent eager loading (`->with([...])` និង `->withCount([...])`) លើគ្រប់ list endpoint និង Blade view។
