# Project State — School Management System (`school_management_system`)

- **Last Session:** IDE (Update `.agents/tasks.md` & `.agents/review.md` rules) — `2026-12-07 20:52 (+07:00)`
- **Workspace Path:** `C:\Users\nhastar\Desktop\Project School`
- **Git Branch:** `main` (`git init -b main` — uncommitted)

---

## Summary

- **Agent Rules Updated (`.agents/tasks.md` & `.agents/review.md`):** Added `Dynamic DB Data Only (Zero Static/Mock UI Data)` and `Live Login & Integration Verification` rules so all agents enforce 100% live MySQL data and verify real login against `http://127.0.0.1:8000` + `config/cors.php`.
- **Task #3 (Laravel) Completed — Remaining 5 Core Operational Modules (15/15 Tables Active Across Web Blade & `/api/v1` API):**
  1. **Schedules (`D10` `schedules`):**
     - `ScheduleService` with `DB::transaction` + `lockForUpdate()` on `classes` and strict overlap detection (`422` / `SCHEDULE_CONFLICT` across `class_id`, `teacher_id`, and `room`).
     - Reusable `resources/views/components/ui/timetable-grid.blade.php` + `pages/schedules/index.blade.php` + Web & `/api/v1/schedules` CRUD.
  2. **Attendance (`D11` `attendances`):**
     - `AttendanceService` with `getRoster`, idempotent `batchUpsert`, `updateSingle`, `studentSummary`, Teacher assignment & 7-day edit window check, and auto `NotificationType::ATTENDANCE` on `ABSENT`/`LATE`.
     - Web `pages/attendance/index.blade.php` + `/api/v1/attendances` (`index`, `roster`, `batch` + `bulk` alias, `PATCH /{attendance}`, `GET /students/{student}/attendance-summary`).
  3. **Grades & Transcript (`D12` `grades`):**
     - `GradeService` with `batchUpsert`, `updateSingle`, `publish`, `lock`, weighted `studentTranscript` calculation using `config/sms.php` grading scale, Teacher schedule assignment enforcement, published-only isolation for Student/Parent, and auto `NotificationType::GRADE`.
     - Web `pages/grades/index.blade.php` & printable `pages/grades/transcript.blade.php` + `/api/v1/grades` (`index`, `batch` + `bulk` alias, `PATCH /{grade}`, `publish`, `lock`, `GET /students/{student}/transcript`).
  4. **Tuition Invoices & Payments (`D13` `invoices`, `D14` `payments`):**
     - `TuitionService` using `DB::transaction`, `Invoice::lockForUpdate()`, and exact integer-cent math (`round($val * 100)`), bulk invoices by class, overpayment rejection, payment void/refund status sync, cancel protection, and auto `NotificationType::INVOICE` / `NotificationType::PAYMENT`.
     - Admin Web `pages/admin/tuition/{index,show}.blade.php` + `/api/v1/invoices*` & `/api/v1/payments*`.
  5. **Notifications (`D15` `notifications`):**
     - `NotificationService` with own-only inbox, `unreadCount`, `markAsRead`, `markAllAsRead`, and Admin/Teacher broadcast (`CLASS`-only for Teacher, `ROLE`/`USER`/`CLASS` for Admin).
     - Updated `sidebar.blade.php`, `layouts/app.blade.php`, `DashboardController`, and `pages/dashboard.blade.php` with live unread count, today's attendance %, and tuition stats.
  6. **Tests:** Added `tests/Feature/TimetableAndAttendanceTest.php`, `tests/Feature/GradesAndTranscriptTest.php`, and `tests/Feature/TuitionAndNotificationTest.php`.
- **`docs/` and `.agents/` agent profiles left untouched.**

---

## Verification Status

| Check | Result | Notes |
| :--- | :--- | :--- |
| `php artisan test` (inside `backend/`) | **PASS (`0`)** | **24/24 tests passed** (259 assertions in `7714ms` — SQLite `:memory:`) |
| `.\vendor\bin\pint --test` (inside `backend/`) | **PASS (`0`)** | 0 style issues |
| `npm.cmd --prefix backend run build` | **PASS (`0`)** | Vite built `app.css` (`51.82 kB`) + `app.js` (`54.35 kB`) in `227ms` |
| `git status --short` & `git diff --check` | **PASS (`0`)** | Working tree clean (`docs/` untouched, exit `0`) |

---

## Project Status

| Area | Status | Notes |
| :--- | :--- | :--- |
| `.agents/` setup | Done (v3) | `architect.md`, `tasks.md`, `review.md`, `bug.md`, `README.md`, `STATE.md` |
| Git repository (`.git`) | Initialized (`main`) | Uncommitted — ready for `Review` & commit |
| `docs/` (Architect specs) | Done (v2.0) | Untouched |
| `backend/` (Laravel + Blade + Sanctum) | **Tasks #1–#3 Complete (15/15 Tables)** | Auth/RBAC, Admin CRUD, Timetable, Attendance, Grades/Transcript, Tuition/Payments, Notifications |
| `mobile/` (Flutter/Dart) | Not started | Ready to scaffold when assigned |

---

## Active Environment

- **Running Services / Ports:** MySQL `8.4.3` running on `127.0.0.1:3306` (Laragon; `backend/.env` still needs `DB_PASSWORD` before live `php artisan migrate --seed`)
- **Planned Dev URLs:** Laravel Web + `/api/v1`: `http://127.0.0.1:8000`

---

## Next Steps

1. Run **Review** agent to audit Task #3 before committing.
2. Put `DB_PASSWORD` in `backend/.env` and run `php artisan migrate --seed` on MySQL 8.4.3, then test Web Portal screens on `http://127.0.0.1:8000`.
3. Scaffold **`mobile/` (Flutter/Dart)** connecting to `/api/v1/*`.
