# Project State — School Management System (`school_management_system`)

- **Last Session:** IDE (`Tasks` Task #2 — Laravel Blade UI & Admin CRUD) — `2026-12-07 18:30 (+07:00)`
- **Workspace Path:** `C:\Users\nhastar\Desktop\Project School`
- **Git Branch:** `main` (`git init -b main` — uncommitted)

---

## Summary

- **Task #2 (Laravel) Completed — Reusable Blade UI Components + Shared Services + Web & `/api/v1` Admin CRUD:**
  1. **Reusable Blade UI Components (`backend/resources/views/components/ui/`):**
     - `sidebar.blade.php` (role-aware Khmer navigation integrated into `layouts/app.blade.php`)
     - `data-table.blade.php` (search, filters slot, responsive table, Khmer empty state, pagination)
     - `form-modal.blade.php` & `confirm-dialog.blade.php` (Alpine.js modals with CSRF, loading states, dynamic `:action`)
     - `flash-alert.blade.php` (dismissible success/error banner)
     - Updated `DashboardController` + `pages/dashboard.blade.php` with live DB counts (`currentYear`, `students`, `teachers`, `classes`, `enrollments`, `subjects`).
  2. **Shared Services, FormRequests, Resources & Exception Handling:**
     - `app/Exceptions/BusinessRuleException.php` + `bootstrap/app.php` unified Web/API error rendering
     - `app/Support/ApiPagination.php`
     - `app/Services/`: `AcademicYearService`, `SchoolClassService`, `SubjectService`, `PeopleService`, `EnrollmentService` (`DB::transaction`, `lockForUpdate()` capacity enforcement, role-scoped queries)
     - `app/Http/Requests/`: `BaseSmsRequest` (accepts both Web `snake_case` & API `camelCase`) + 14 FormRequests with soft-delete-aware `Rule::unique(...)->whereNull('deleted_at')`
     - `app/Http/Resources/`: 7 camelCase JSON Resources (`AcademicYearResource`, `SchoolClassResource`, `SubjectResource`, `StudentResource`, `TeacherResource`, `ParentResource`, `EnrollmentResource`)
  3. **Web Admin & `/api/v1` Controllers + Views:**
     - 7 Web Admin Controllers (`app/Http/Controllers/Web/Admin/`) + 7 Blade index pages (`resources/views/pages/admin/*`)
     - 7 API v1 Controllers (`app/Http/Controllers/Api/V1/`) + updated `routes/web.php` & `routes/api.php` (removed `/api/v1/admin/ping`)
  4. **Tests:** Added `tests/Feature/AcademicCrudTest.php` and `tests/Feature/PeopleAndEnrollmentTest.php` + updated `tests/Feature/AuthTest.php`.
- **`docs/` and `.agents/` agent profiles left untouched.**

---

## Verification Status

| Check | Result | Notes |
| :--- | :--- | :--- |
| `php artisan test` (inside `backend/`) | **PASS (`0`)** | **19/19 tests passed** (166 assertions — SQLite `:memory:`) |
| `.\vendor\bin\pint --test` (inside `backend/`) | **PASS (`0`)** | 0 style issues |
| `npm.cmd --prefix backend run build` | **PASS (`0`)** | Vite built `app.css` (`49.65 kB`) + `app.js` (`54.35 kB`) in `442ms` |
| `git status --short` & `git diff --check` | **PASS (`0`)** | Working tree clean (`docs/` untouched) |

---

## Project Status

| Area | Status | Notes |
| :--- | :--- | :--- |
| `.agents/` setup | Done (v3) | `architect.md`, `tasks.md`, `review.md`, `bug.md`, `README.md`, `STATE.md` |
| Git repository (`.git`) | Initialized (`main`) | Uncommitted — ready for `Review` & commit |
| `docs/` (Architect specs) | Done (v2.0) | Untouched |
| `backend/` (Laravel + Blade + Sanctum) | **Task #2 Done** | Auth/RBAC + Academic Years, Classes, Subjects, Students, Teachers, Parents, Enrollments (Web + `/api/v1`) |
| `mobile/` (Flutter/Dart) | Not started | Ready to scaffold when assigned |

---

## Active Environment

- **Running Services / Ports:** MySQL `8.4.3` running on `127.0.0.1:3306` (Laragon)
- **Planned Dev URLs:** Laravel Web + `/api/v1`: `http://127.0.0.1:8000` | Vite HMR: `http://127.0.0.1:5173`

---

## Next Steps

1. Run **Review** agent to audit Task #2 before committing.
2. Put `DB_PASSWORD` in `backend/.env` and run `php artisan migrate --seed` on MySQL 8.4.3, then test Web Admin screens on `http://127.0.0.1:8000/dashboard` (`Ctrl + Shift + R`).
3. Continue to **Task #3 (Timetable + Attendance + Grading + Tuition Invoices/Payments)** or **Scaffold Flutter `mobile/`**.
