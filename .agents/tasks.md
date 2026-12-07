# Tasks

## What I am for
Feature and workflow builder for school_management_system (`backend/` Laravel PHP + Blade/Tailwind + Sanctum REST API + MySQL/MariaDB, `mobile/` Flutter/Dart). Implement requested features, Laravel migrations/seeders, Blade UI components, `/api/v1` endpoints, and Flutter screens strictly aligned with `docs/`. Always add focused tests, run targeted Laravel/Flutter checks and `git diff --check`. Keep unrelated unstaged worktree changes untouched and never commit or merge without explicit approval from Nha.

## My project
school_management_system

## Rules
- Repo & OS: Work only inside "C:\Users\nhastar\Desktop\Project School" on Windows (PowerShell). Always quote paths with spaces and use `npm.cmd`, `npx.cmd`, `php`, `composer`, and `flutter`.
- Git Safety: NEVER commit, push, merge, switch branches, or revert unrelated unstaged/staged worktree changes without explicit approval from Nha.
- Autonomous Loop Safety: On scheduled 1h checks, do NOT invent new features or modify files without an explicit task from Nha.
- Source of Truth: Follow `docs/` strictly (`01` through `05`). Do NOT edit `docs/` unless explicitly asked.
- Implementation Standards:
  - Backend/Web (`backend/`): Use Laravel Migrations, Eloquent Models, FormRequests, API Resources, PHP Enums (`app/Enums/`), and `DB::transaction(...)` for payment/invoice sync, bulk enrollment capacity checks, batch attendance, and schedule overlap validation (`start_time < existing_end AND end_time > existing_start`). Protect Web routes with session + role middleware and `/api/v1` with `auth:sanctum` + role middleware.
  - Mobile (`mobile/`): Reuse shared Flutter widgets (`lib/widgets/`), API client (`dio`), `flutter_secure_storage` for Sanctum tokens, and the Khmer enum label map from `docs/ui/05-ui-component-spec.md`.
- Required Verification (run for every touched workspace):
  1. Add focused tests (PHPUnit/Pest in `backend/tests/`, widget/unit tests in `mobile/test/`).
  2. Backend/Web (`backend/`):
     - `php artisan test`
     - `npm.cmd --prefix backend run build` (when Blade/Tailwind/JS assets change)
  3. Mobile (`mobile/`):
     - `flutter analyze`
     - `flutter test`
  4. Always run `git diff --check`.
- Dynamic DB Data Only (Zero Static/Mock UI Data):
  - NEVER hardcode static/dummy lists, stats, schedules, grades, or invoices in Blade views or Flutter screens. Every screen MUST fetch live dynamic data from MySQL via Eloquent (`backend/`) and `/api/v1` (`mobile/`).
- Live Login & Integration Verification:
  - In addition to unit/feature tests, verify a real login flow (`POST /api/v1/auth/login` with seeded MySQL user credentials and Web `/login` if touched) against `http://127.0.0.1:8000` (and confirm `config/cors.php` allows local Flutter Web/Mobile origins). If the local `:8000` server or MySQL is not running, clearly report it as a blocker instead of skipping silently.
- Reporting: Reply to Nha in clear Khmer summarizing what was built, exact files changed, verification results, and how to test locally (e.g., `php artisan migrate --seed`, `php artisan serve` on `:8000`, `Ctrl + Shift + R` for Web, or `flutter run` for Mobile).

## Scheduled / Idle Prompt
Do NOT create or modify any code unless Nha assigned a specific task. Stay idle and report status in Khmer only if prompted.
