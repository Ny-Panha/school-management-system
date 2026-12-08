<div align="center">

# 🏫 School Management System (SMS)

**Full-Stack K-12 & High School Management Platform**
*Unified Laravel Web Portal + Sanctum REST API + Cross-Platform Flutter Mobile App*

<p>
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+" />
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13" />
  <img src="https://img.shields.io/badge/Sanctum-4.x-0EA5E9?style=for-the-badge&logo=laravel&logoColor=white" alt="Sanctum 4" />
  <img src="https://img.shields.io/badge/Tailwind_CSS-4.x-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4" />
  <img src="https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=for-the-badge&logo=alpinedotjs&logoColor=black" alt="Alpine.js 3" />
  <img src="https://img.shields.io/badge/Flutter-3.x-02569B?style=for-the-badge&logo=flutter&logoColor=white" alt="Flutter" />
  <img src="https://img.shields.io/badge/Dart-3.13+-0175C2?style=for-the-badge&logo=dart&logoColor=white" alt="Dart 3.13+" />
  <img src="https://img.shields.io/badge/MySQL-8.4-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL 8.4" />
</p>

<p>
  <a href="#-about-the-project">About</a> •
  <a href="#-system-architecture">Architecture</a> •
  <a href="#-languages--tech-stack">Tech Stack</a> •
  <a href="#-user-roles--rbac">Roles (RBAC)</a> •
  <a href="#-core-features">Features</a> •
  <a href="#-database-overview">Database</a> •
  <a href="#-api-endpoints">API</a> •
  <a href="#-getting-started">Setup</a>
</p>

</div>

---

## 📖 About the Project

**School Management System (SMS)** is an end-to-end digital school operations platform tailored for **Cambodian K-12 / High Schools** (and architected to scale to universities/institutes).

- **Khmer-First Experience (`km`)** with clean English technical labels and `Asia/Phnom_Penh` timezone display (UTC stored in DB).
- **Dual-Currency Tuition Engine** supporting `USD` (default) and `KHR` (Khmer Riel), plus `CASH`, `BANK_TRANSFER`, `KHQR`, and `CARD` payment methods.
- **Single Source of Truth**: One Laravel 13 backend serves both the **Web Portal** (Admin & Teacher) and the **REST API (`/api/v1`)** consumed by the **Flutter Mobile App** (Admin, Teacher, Student, Parent) with 100% live MySQL data.

---

## 🏗 System Architecture

```mermaid
flowchart LR
    subgraph Clients["Clients"]
        WEB["Web Portal\n(Blade + Tailwind 4 + Alpine.js)\nAdmin & Teacher"]
        MOB["Mobile / Desktop App\n(Flutter + Dart + Provider + GoRouter)\nAdmin, Teacher, Student, Parent"]
    end

    subgraph Backend["Laravel 13 Backend (backend/)"]
        AUTH["Auth & RBAC Middleware\nSession/CSRF (Web) | Sanctum Bearer (API)\nrole:ADMIN,TEACHER,STUDENT,PARENT"]
        SVC["Service Layer\nSchedule, Attendance, Grade, Tuition,\nNotification, UserSecurity Services"]
    end

    subgraph DB["Data Layer"]
        MYSQL[("MySQL 8.4 / MariaDB\n18 Core Domain Tables")]
    end

    WEB -->|"HTTP / Session + CSRF"| AUTH
    MOB -->|"JSON REST /api/v1 + Bearer Token"| AUTH
    AUTH --> SVC
    SVC -->|"Eloquent ORM + Transactions"| MYSQL
```

---

## 💻 Languages & Tech Stack

Below is the exact breakdown of every programming language, framework, and tool used to build this project and what each part does:

| Area | Language / Tech | Version | What It Builds in This Project |
| :--- | :--- | :--- | :--- |
| **Backend Core** | **PHP** + **Laravel** | PHP `^8.3`, Laravel `^13.17` | Business logic, service layer, RBAC middleware, form validation, Eloquent models, Web & REST API controllers |
| **API Auth** | **Laravel Sanctum** | `^4.0` | Token-based authentication (`/api/v1/auth/*`), token revocation on logout/password change/suspension |
| **Web Frontend** | **Blade**, **HTML5**, **Tailwind CSS**, **Alpine.js**, **JavaScript** | Tailwind `^4.0`, Alpine `^3.17`, Vite `^8.0` | Responsive Admin & Teacher Web Portal, interactive modals/filters, timetable grids, printable student transcripts |
| **Mobile App** | **Dart** + **Flutter** | Dart `^3.13.5` | Cross-platform app (Android, iOS, Web, Windows, macOS, Linux) with role-based navigation and Khmer UI |
| **Mobile State & Net** | `provider`, `go_router`, `http`, `flutter_secure_storage`, `intl` | Latest stable | State management, role-guarded routing, REST API client, encrypted token storage, currency/date formatting |
| **Database** | **SQL** (MySQL / MariaDB) | MySQL `8.4` | 18 normalized relational tables with foreign keys, unique constraints, and transactional locking (`lockForUpdate`) |
| **Testing & Lint** | **PHPUnit**, **Laravel Pint**, **Flutter Test** | PHPUnit `^12.5`, Pint `^1.27` | Feature/API tests (SQLite `:memory:`), PSR-12/Laravel code formatting, Dart static analysis & widget tests |

---

## 👥 User Roles & RBAC

Strict **Row-Level Data Isolation** is enforced across every Web route and API endpoint:

| Role | Khmer Name | Platforms | Permissions & Data Scope |
| :--- | :--- | :--- | :--- |
| **`ADMIN`** | អ្នកគ្រប់គ្រង / នាយកសាលា | Web + Mobile | Full school access: user accounts, academic years, classes, subjects, students/teachers/parents, enrollments, schedules, attendance, grades (publish/lock), tuition invoices/payments, notifications, real-time dashboard |
| **`TEACHER`** | គ្រូបង្រៀន | Web + Mobile | **Assigned classes & subjects only** (`schedules.teacher_id` / `classes.homeroom_teacher_id`): view timetable, mark daily attendance (7-day edit window), enter/publish grades, manage exam sessions & assignments, grade submissions, broadcast to own classes |
| **`STUDENT`** | សិស្ស | Mobile | **Own records only**: view weekly timetable, attendance summary, published grades & transcript, view/submit assignments, view tuition invoices (read-only), read personal notifications, change password |
| **`PARENT`** | អាណាព្យាបាល | Mobile | **Linked children only** (`student_parents`): child switcher, view children's timetable, attendance, published grades, assignments (read-only), tuition & payment history, edit own contact profile, receive instant absence/grade/invoice alerts |

---

## ✨ Core Features

### 1. 🔐 Authentication, Security & Profiles
- Dual auth: **Session + CSRF** for Web Portal and **Sanctum Bearer Token** for Mobile API.
- **Change Password** across all roles (automatically revokes all other active Sanctum tokens).
- **Admin User Controls**: search accounts, reset user passwords, and suspend/activate accounts (blocks self-suspension and immediately revokes suspended user tokens).
- **Rich Mobile Profiles**: Student profile displays current class, room, roll number, and homeroom teacher contact; Parents can update their own contact details live.

### 2. 🏛 Academic Setup & People Management
- **Academic Years**: manage school years with strict single-current-year (`is_current`) enforcement.
- **Classes & Subjects**: manage grade levels, sections, rooms, capacities, homeroom teachers, subject credits, and pass/max scores.
- **Students, Teachers & Parents**: full CRUD with unique student/teacher codes and many-to-many **Student–Parent linking/unlinking**.
- **Enrollments**: single student enrollment and **bulk class enrollment** with duplicate prevention.

### 3. 📅 Weekly Timetable & Conflict Engine
- Recurring weekly class schedules visualized on a reusable timetable grid (Web & Mobile).
- Transactional overlap detection (`DB::transaction` + `lockForUpdate()`) that prevents double-booking across **class**, **teacher**, and **room** (`422 SCHEDULE_CONFLICT`).

### 4. ✅ Attendance Tracking & Instant Alerts
- Roster-based **batch roll-call** (`PRESENT`, `ABSENT`, `LATE`, `EXCUSED`) for Admin and Teachers.
- Enforces Teacher assignment checks and a **7-day edit window** for teachers (Admin can override).
- Student attendance percentage summaries and **automatic Parent notifications** whenever a student is marked `ABSENT` or `LATE`.

### 5. 📊 Grades, GPA & Printable Transcripts
- Batch score entry per class, subject, term (`TERM_1`, `TERM_2`, `ANNUAL`), and assessment type (`MONTHLY`, `MIDTERM`, `FINAL`, `ASSIGNMENT`, `QUIZ`).
- Automatic percentage, letter grade, and weighted GPA calculation using `config/sms.php`.
- **Publish & Lock workflow**: Students/Parents only see published grades; locked grades cannot be altered by teachers.
- **Printable Transcript** page on Web and full transcript view on Mobile.

### 6. 💰 Tuition Invoices & Payments
- Single and **bulk class invoicing** with subtotal, discount, due date, and `USD` / `KHR` currency support.
- Record partial or full payments (`CASH`, `BANK_TRANSFER`, `KHQR`, `CARD`) with exact integer-cent math and `Invoice::lockForUpdate()` to prevent race conditions or overpayments.
- **Audit-safe finance**: no hard deletes — supports invoice cancellation and payment void/refund with automatic status recalculation (`UNPAID` → `PARTIAL` → `PAID` / `OVERDUE` / `CANCELLED`).

### 7. 📝 Exam Sessions, Assignments & Submissions
- Create and schedule **Exam Sessions** per class and subject.
- Full **Assignment lifecycle**: create, publish, close, accept Student submissions, and allow Teachers/Admins to grade submissions with feedback.

### 8. 🔔 Notifications & Broadcasts
- Personal inbox with live unread counter badge, mark-as-read, and mark-all-read.
- Targeted broadcast system: `ADMIN` can notify by `USER`, `ROLE`, or `CLASS`; `TEACHER` can broadcast to their assigned `CLASS`.

---

## 🖥 Web Portal & Mobile Screens

<details>
<summary><strong>🌐 Web Portal — 21 Blade Views (<code>backend/resources/views/pages/</code>)</strong></summary>

| Module | Blade Views |
| :--- | :--- |
| **Auth & Account** | `auth/login.blade.php`, `account/password.blade.php`, `dashboard.blade.php` |
| **Admin Master Data** | `admin/users/index.blade.php`, `admin/academic-years/index.blade.php`, `admin/classes/index.blade.php`, `admin/subjects/index.blade.php` |
| **People & Enrollment** | `admin/students/index.blade.php`, `admin/teachers/index.blade.php`, `admin/parents/index.blade.php`, `admin/enrollments/index.blade.php` |
| **Academic Operations** | `schedules/index.blade.php`, `attendance/index.blade.php`, `grades/index.blade.php`, `grades/transcript.blade.php` |
| **Exams & Assignments** | `exam-sessions/index.blade.php`, `assignments/index.blade.php`, `assignments/show.blade.php` |
| **Tuition & Comms** | `admin/tuition/index.blade.php`, `admin/tuition/show.blade.php`, `notifications/index.blade.php` |

</details>

<details>
<summary><strong>📱 Mobile App — 16 Flutter Screens (<code>mobile/lib/screens/</code>)</strong></summary>

| Role / Area | Flutter Screens |
| :--- | :--- |
| **Shared & Shell** | `login_screen.dart`, `role_shell_screen.dart`, `notifications_profile_screen.dart`, `timetable_screen.dart` |
| **Admin Mobile** | `admin_dashboard_screen.dart`, `admin_manage_hub_screen.dart`, `admin_schedules_exams_screen.dart`, `admin_tuition_screen.dart`, `admin_guard_screen.dart` |
| **Teacher Mobile** | `teacher_attendance_screen.dart`, `grades_screen.dart` |
| **Student & Parent** | `student_today_screen.dart`, `student_academics_screen.dart`, `parent_overview_screen.dart`, `attendance_screen.dart`, `tuition_screen.dart` |

</details>

---

## 🗄 Database Overview

The database consists of **18 core domain tables** (plus Laravel system tables `cache`, `jobs`, `personal_access_tokens`):

| Domain | Tables |
| :--- | :--- |
| **Identity & Access** | `users` |
| **People & Family Links** | `students`, `teachers`, `parents`, `student_parents` |
| **Academic Structure** | `academic_years`, `classes`, `subjects`, `enrollments` |
| **Daily Operations** | `schedules`, `attendances`, `grades` |
| **Exams & Homework** | `exam_sessions`, `assignments`, `submissions` |
| **Finance (Tuition)** | `invoices`, `payments` |
| **Communication** | `notifications` |

---

## 🔌 API Endpoints

All mobile and external clients communicate through **`/api/v1`** (secured by `auth:sanctum`, `active.user`, and `role:*` middleware):

<details>
<summary><strong>View <code>/api/v1</code> Route Groups</strong></summary>

| Group | Endpoints |
| :--- | :--- |
| **Health & Auth** | `GET /health`, `POST /auth/login`, `POST /auth/logout`, `GET /auth/me`, `POST /auth/change-password` |
| **Admin Dashboard & Users** | `GET /admin/dashboard`, `GET /users`, `POST /users/{user}/reset-password`, `PATCH /users/{user}/status` |
| **Academic Setup** | `/academic-years` (`+set-current`), `/classes`, `/subjects`, `/enrollments` (`+bulk`) |
| **People** | `/students` (`+parents link/unlink`), `/teachers`, `/parents` |
| **Timetable & Attendance** | `/schedules`, `/attendances`, `/attendances/roster`, `POST /attendances/batch`, `GET /students/{student}/attendance-summary` |
| **Grades & Transcript** | `/grades`, `POST /grades/batch`, `POST /grades/publish`, `POST /grades/lock`, `GET /students/{student}/transcript` |
| **Tuition & Payments** | `/invoices`, `POST /invoices/bulk`, `POST /invoices/{invoice}/cancel`, `/payments`, `POST /payments/{payment}/void` |
| **Exams & Assignments** | `/exam-sessions`, `/assignments` (`+publish`, `+close`, `+submit`, `+submissions`), `POST /submissions/{submission}/grade` |
| **Notifications** | `GET /notifications`, `POST /notifications` (broadcast), `PATCH /notifications/{id}/read`, `POST /notifications/read-all` |

</details>

---

## 📂 Project Structure

```text
Project School/
├── backend/                     # Laravel 13 Web Portal + Sanctum REST API
│   ├── app/
│   │   ├── Http/Controllers/    # Web/ (Blade) & Api/V1/ (REST JSON) controllers
│   │   ├── Models/              # Eloquent models for all 18 domain tables
│   │   └── Services/            # Schedule, Attendance, Grade, Tuition, Notification, UserSecurity
│   ├── config/                  # cors.php, sms.php (grading scale & school settings), sanctum.php
│   ├── database/migrations/     # Complete relational schema migrations
│   ├── resources/views/         # Blade layouts, UI components, and 21 pages
│   ├── routes/                  # web.php & api.php
│   └── tests/Feature/           # PHPUnit API & feature test suites
├── mobile/                      # Flutter / Dart Cross-Platform App
│   ├── lib/
│   │   ├── core/                # config.dart, api_client.dart, router.dart, app_theme.dart, khmer_enums.dart
│   │   ├── models/              # Strongly-typed Dart models
│   │   ├── providers/           # AuthProvider & state providers
│   │   ├── screens/             # 16 role-based screens
│   │   ├── services/            # SmsApiService (REST API integration)
│   │   └── widgets/             # Reusable UI components
│   └── test/                    # Flutter unit & widget tests
├── docs/                        # Architecture specifications (Requirements, DFD, ERD, API, UI)
└── .agents/                     # Agent workflows & shared project state
```

---

## 🚀 Getting Started

### Prerequisites

- **PHP 8.3+**, **Composer**, **Node.js & npm**
- **MySQL 8.x** or **MariaDB** (e.g. via Laragon)
- **Flutter SDK** (Dart `^3.13.5`)

### 1️⃣ Backend Setup (`backend/`)

```bash
cd backend
composer install
copy .env.example .env
php artisan key:generate
```

Update database credentials in `backend/.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=school_management_system
DB_USERNAME=root
DB_PASSWORD=your_password
```

Migrate the database, compile frontend assets, and start the dev server:

```bash
php artisan migrate
npm install
npm run build
php artisan serve
```

| Service | Local URL |
| :--- | :--- |
| **Web Portal (Admin / Teacher)** | `http://127.0.0.1:8000` |
| **REST API Base URL** | `http://127.0.0.1:8000/api/v1` |
| **API Health Check** | `http://127.0.0.1:8000/api/v1/health` |

### 2️⃣ Mobile App Setup (`mobile/`)

```bash
cd mobile
flutter pub get
flutter run
```

**Default API Target (`mobile/lib/core/config.dart`):**
- **Android Emulator:** `http://10.0.2.2:8000/api/v1`
- **Web / Windows / Desktop:** `http://127.0.0.1:8000/api/v1`

To test on a **physical phone** over local Wi-Fi, override `API_BASE_URL`:

```bash
flutter run --dart-define=API_BASE_URL=http://<YOUR_PC_LAN_IP>:8000/api/v1
```

---

## 🧪 Testing & Code Quality

### Backend (`backend/`)

```bash
php artisan test              # Run PHPUnit feature & API test suite
.\vendor\bin\pint --test      # Check Laravel code style
```

### Mobile (`mobile/`)

```bash
flutter analyze               # Static analysis (Dart lints)
flutter test                  # Run Flutter unit & widget tests
```

---

## 📚 Architecture & Documentation

Full engineering documentation is maintained in [`docs/`](docs/):

| # | Document | Description |
| :--- | :--- | :--- |
| 01 | [Requirements, Scope, RBAC & Tech Stack](docs/research/01-requirements-and-scope.md) | Target school model, RBAC matrix, Phase 1 & Phase 2 scope |
| 02 | [Data Flow Diagrams (Levels 0, 1, 2)](docs/dfd/02-dfd-levels-0-1-2.md) | Context diagram and process-level data flows |
| 03 | [ERD & MySQL/MariaDB Schema](docs/database/03-erd-and-schema.md) | Entity relationships, constraints, and table definitions |
| 04 | [Project Structure & API Spec](docs/api/04-project-structure-and-api-spec.md) | Folder conventions and REST `/api/v1` contract |
| 05 | [UI Component Spec](docs/ui/05-ui-component-spec.md) | Web & Mobile design tokens, screens, and UX rules |
