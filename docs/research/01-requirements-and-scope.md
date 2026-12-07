# 01 — Requirements, Scope, RBAC & Tech Stack

- **Project:** School Management System (`school_management_system` / SMS)
- **Document Owner:** `Architect` Agent
- **Status:** Draft v1.0 — Ready for Review
- **Last Updated:** 2026-12-07
- **Related Docs:**
  - [02 — DFD Levels 0, 1, 2](../dfd/02-dfd-levels-0-1-2.md)
  - [03 — ERD & MySQL/MariaDB Schema](../database/03-erd-and-schema.md)
  - [04 — Project Structure & API Spec](../api/04-project-structure-and-api-spec.md)
  - [05 — UI Component Spec](../ui/05-ui-component-spec.md)

---

## 1. Executive Summary & Target School Model

### 1.1 Purpose
ប្រព័ន្ធ **School Management System (SMS)** ត្រូវបានរចនាឡើងដើម្បីគ្រប់គ្រងប្រតិបត្តិការសាលារៀនទាំងមូលលើ **Single Laravel Backend (`backend/` — Web Portal + Sanctum REST API) + MySQL/MariaDB Database** ដែលភ្ជាប់ទៅ **Web Portal (Blade + Tailwind + Alpine.js សម្រាប់ Admin / Teacher)** និង **Mobile App (Flutter/Dart សម្រាប់ Student / Parent / Teacher)**។

### 1.2 Target School Model
- **Default Model (Phase 1 — MVP):** **K-12 / High School** (ថ្នាក់មត្តេយ្យ ដល់ វិទ្យាល័យ នៅកម្ពុជា)
  - ឆ្នាំសិក្សា (`academic_years`) មាន 2 ឆមាស (`TERM_1`, `TERM_2`) និងលទ្ធផលប្រចាំឆ្នាំ (`ANNUAL`)។
  - សិស្សចុះឈ្មោះចូល **ថ្នាក់រៀន** (`classes`, ឧ. `10A`, `11B`, `12A`) ដោយមានគ្រូបន្ទុកថ្នាក់ (`homeroom_teacher_id`)។
  - ការដាក់ពិន្ទុគាំទ្រប្រចាំខែ (`MONTHLY`), ពាក់កណ្តាលឆមាស (`MIDTERM`), ឆមាស (`FINAL`), កិច្ចការផ្ទះ (`ASSIGNMENT`) និងតេស្តខ្លី (`QUIZ`)។
  - រូបិយប័ណ្ណគាំទ្រ `USD` (default) និង `KHR` (Khmer Riel) ព្រមទាំងវិធីបង់ប្រាក់ `CASH`, `BANK_TRANSFER`, `KHQR`, `CARD`។
  - ភាសា UI គោល៖ **ភាសាខ្មែរ (km)** ជាចម្បង និងអាចបន្ថែម English (`en`) label បាន។
  - Timezone default៖ `Asia/Phnom_Penh` (រក្សាទុកក្នុង DB ជា `DATETIME`/`TIMESTAMP` UTC ក្នុង Laravel `APP_TIMEZONE=UTC` និងបង្ហាញជា `Asia/Phnom_Penh` លើ UI)។
- **Scalability Path to University / Institute (Phase 2):**
  - `subjects.credits` ត្រូវបានរៀបចំរួចជាស្រេចក្នុង Phase 1 (default `1.0` សម្រាប់ K-12, បង្កើនជា credit hours សម្រាប់សាកលវិទ្យាល័យ)។
  - `enrollments` គាំទ្រសិស្សម្នាក់ចុះឈ្មោះច្រើន `classes` (section/course group) ក្នុងឆ្នាំសិក្សាតែមួយដោយមិនប្តូរ core table។
  - Phase 2 បន្ថែម table `terms` (semester/trimester), `class_subjects` (instructor + section mapping), និង `exams` (weighted GPA rules)។

---

## 2. User Roles & Security Boundaries

| Role Code | Khmer Name | Primary Platform | Core Responsibilities | Data Isolation Rule (Row-Level Scope) |
| :--- | :--- | :--- | :--- | :--- |
| `ADMIN` | អ្នកគ្រប់គ្រង / នាយកសាលា | **Web** (primary) | គ្រប់គ្រងគណនី, ឆ្នាំសិក្សា, ថ្នាក់, មុខវិជ្ជា, ការចុះឈ្មោះ, កាលវិភាគ, វិក្កយបត្រ/ការបង់ប្រាក់, សារជូនដំណឹង, របាយការណ៍ | មើល និងគ្រប់គ្រងទិន្នន័យសាលាទាំងមូល |
| `TEACHER` | គ្រូបង្រៀន | **Web** + **Mobile** | មើលកាលវិភាគបង្រៀន, ស្រង់វត្តមាន, បញ្ចូល/កែពិន្ទុ, មើលបញ្ជីសិស្សក្នុងថ្នាក់ខ្លួន, ផ្ញើសារជូនដំណឹងទៅថ្នាក់ខ្លួន | តែថ្នាក់/មុខវិជ្ជាដែលខ្លួនជាគ្រូបង្រៀន (`schedules.teacher_id`) ឬគ្រូបន្ទុកថ្នាក់ (`classes.homeroom_teacher_id`) ប៉ុណ្ណោះ |
| `STUDENT` | សិស្ស | **Mobile** (primary) | មើលកាលវិភាគ, វត្តមានខ្លួនឯង, ពិន្ទុ/ប្រតិបត្តិពិន្ទុ, វិក្កយបត្រថ្លៃសិក្សា (read-only), សារជូនដំណឹង | តែទិន្នន័យផ្ទាល់ខ្លួន (`student.user_id = current_user.id`) ប៉ុណ្ណោះ |
| `PARENT` | អាណាព្យាបាល | **Mobile** (primary) | តាមដានកាលវិភាគ, វត្តមាន, ពិន្ទុ, វិក្កយបត្រ និងប្រវត្តិបង់ប្រាក់របស់កូនៗដែលបានភ្ជាប់ | តែសិស្សដែលភ្ជាប់តាម `student_parents` (`parent.user_id = current_user.id`) ប៉ុណ្ណោះ |

---

## 3. Role-Permission Matrix (RBAC — CRUD per Module)

**Legend:** `C` = Create, `R` = Read, `U` = Update, `D` = Soft Delete / Cancel, `—` = No Access, `(own)` = ផ្ទាល់ខ្លួន, `(assigned)` = ថ្នាក់/មុខវិជ្ជាដែលទទួលបន្ទុក, `(linked)` = កូនៗក្នុង `student_parents`។

| # | Module / Resource | `ADMIN` | `TEACHER` | `STUDENT` | `PARENT` | Critical Authorization Rule |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | **Auth & Own Profile** (`users`) | C, R, U, D | R, U (own) | R, U (own) | R, U (own) | មានតែ `ADMIN` ប៉ុណ្ណោះអាចបង្កើតគណនី, ប្តូរ `role`, ឬ suspend user |
| 2 | **Students** (`students`) | C, R, U, D | R (assigned) | R (own) | R (linked) | `TEACHER` មិនអាចកែប្រវត្តិរូបសិស្ស ឬមើលសិស្សក្រៅថ្នាក់ខ្លួនបានទេ |
| 3 | **Teachers** (`teachers`) | C, R, U, D | R (own + directory) | R (own teachers basic) | R (linked teachers basic) | លាក់ព័ត៌មានរសើប (phone/email ផ្ទាល់ខ្លួន, address) ពី `STUDENT`/`PARENT` |
| 4 | **Parents & Links** (`parents`, `student_parents`) | C, R, U, D | R (assigned students' parents) | R (own parents basic) | R, U (own contact) | មានតែ `ADMIN` អាចភ្ជាប់/ផ្តាច់ `student_parents` |
| 5 | **Academic Years** (`academic_years`) | C, R, U, D | R | R | R | មានឆ្នាំសិក្សាតែ 1 គត់ដែល `is_current = true` ក្នុងពេលតែមួយ |
| 6 | **Classes** (`classes`) | C, R, U, D | R (assigned) | R (enrolled) | R (linked enrolled) | មិនអាចលុប class ដែលមាន active enrollments |
| 7 | **Subjects** (`subjects`) | C, R, U, D | R | R | R | ប្រើជា master catalog រួម |
| 8 | **Enrollments** (`enrollments`) | C, R, U, D | R (assigned classes) | R (own) | R (linked) | មិនអាច enroll សិស្សដដែលចូល class+year ដដែលលើស 1 ដង |
| 9 | **Schedules / Timetable** (`schedules`) | C, R, U, D | R (assigned) | R (enrolled class) | R (linked enrolled) | ត្រូវ check time-slot conflict សម្រាប់ class, teacher, និង room |
| 10 | **Attendance** (`attendances`) | C, R, U, D | C, R, U (assigned) | R (own) | R (linked) | `TEACHER` កែបានតែវត្តមានថ្នាក់ខ្លួន (ក្នុងរយៈពេលកំណត់ ឧ. 7 ថ្ងៃ; លើសនេះត្រូវ `ADMIN`) |
| 11 | **Grades & Transcripts** (`grades`) | C, R, U, D | C, R, U (assigned subject/class) | R (own published) | R (linked published) | `TEACHER` មិនអាចកែពិន្ទុមុខវិជ្ជាគ្រូផ្សេង ឬពិន្ទុដែល `is_locked = true` |
| 12 | **Tuition Invoices** (`invoices`) | C, R, U, D (cancel) | — | R (own) | R (linked) | ហាម hard-delete invoice; ប្រើ `status = CANCELLED` ជំនួស |
| 13 | **Payments** (`payments`) | C, R, U (void/refund) | — | R (own) | R (linked) | ហាម hard-delete payment; void/refund ត្រូវ recalculating `invoices.paid_amount` និង `status` |
| 14 | **Notifications** (`notifications`) | C (all/group/user), R, U (read) | C (assigned class/parents), R (own), U (read own) | R (own), U (read own) | R (own), U (read own) | User អាច mark read តែ `recipient_user_id = current_user.id` |
| 15 | **Dashboard & Reports** | R (school-wide) | R (assigned classes) | R (own summary) | R (linked summary) | Financial report អនុញ្ញាតតែ `ADMIN` |

---

## 4. Feature Split: Phase 1 (MVP) vs Phase 2 (Extended)

### 4.1 Phase 1 — MVP (Core School Operations)
- **Auth & RBAC:** Login (email/username + password), Laravel Session + CSRF (សម្រាប់ Web Blade) និង Laravel Sanctum Bearer Personal Access Token (សម្រាប់ Mobile `/api/v1`), token revocation ពេល logout/change password, role middleware (`role:ADMIN,TEACHER,...`), user management CRUD (Admin).
- **Profiles & Parent Linking:** Student/Teacher/Parent profiles, unique student/teacher codes, link multiple parents to a student (and 1 parent to multiple children).
- **Academic Setup & Enrollment:** Academic years (set current), classes (grade level, section, room, capacity, homeroom teacher), subjects (code, credits, max/pass score), single & batch student enrollment.
- **Timetable & Attendance:** Weekly recurring class schedule with conflict validation, daily/period bulk roll-call (`PRESENT`, `ABSENT`, `LATE`, `EXCUSED`), attendance history & percentage summary, auto-notify Parent on `ABSENT` / `LATE`.
- **Exam & Grading:** Enter/update scores per class + subject + term + assessment type, automatic percentage / letter grade / GPA / average calculation, publish/lock grades, printable/JSON transcript summary, auto-notify Student & Parent when published.
- **Tuition Invoices & Payments:** Create invoices (subtotal, discount, due date, USD/KHR), record partial or full payments (`CASH`, `BANK_TRANSFER`, `KHQR` manual reference, `CARD`), auto-update invoice `paid_amount` & `status` (`UNPAID` → `PARTIAL` → `PAID`, `OVERDUE`), void/refund handling, receipt summary.
- **Notifications & Basic Reports:** In-app notifications inbox + unread count badge + mark as read / mark all read; summary stats for attendance rate, class average, tuition collection (`paid` vs `outstanding`).

### 4.2 Phase 2 — Extended (Scale & Automation)
- **Multi-Term & Credit Engine:** `terms` table (Semester/Trimester dates), `class_subjects` assignment (supports University course sections).
- **Formal Exam & Assessment Blueprint:** `exams` table (exam timetable, room seating, weight templates per grade level).
- **Automated Bulk Fee Billing:** `fee_structures` table for one-click invoice generation per grade level/term.
- **School-Wide Announcements & Push Alerts:** `announcements` board + `device_tokens` for Firebase Cloud Messaging (FCM) / Flutter local & push alerts + Telegram Bot alerts.
- **Online KHQR Payment Webhook:** Automatic Bakong/bank KHQR QR generation and payment callback verification.
- **Audit Logging & Multi-Device Sessions:** `audit_logs` table (JSON diff for grade/payment/role changes) + Sanctum multi-device token management UI.
- **PDF/Excel Export & ID Cards:** Printable Khmer transcripts, receipts, attendance sheets (`.xlsx`/`.pdf`), student QR ID cards.
- **Homework / LMS & Library / Bus:** Deferred beyond Phase 2 unless explicitly requested.

---

## 5. Platform Screen Mapping (Web vs Mobile)

| Module / Screen | Web (`Admin`) | Web (`Teacher`) | Mobile (`Teacher`) | Mobile (`Student`) | Mobile (`Parent`) | Phase |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| Login & Change Password | Yes | Yes | Yes | Yes | Yes | Phase 1 |
| Dashboard Overview | School KPIs | Assigned Classes KPIs | Today's Classes | Today Summary | Children Switcher + Summary | Phase 1 |
| User & Role Management | Yes | No | No | No | No | Phase 1 |
| Student / Teacher / Parent Directory | Full CRUD | Read Assigned | Read Assigned | Profile Only | Own + Linked Children | Phase 1 |
| Academic Years / Classes / Subjects | Full CRUD | Read Assigned | No | No | No | Phase 1 |
| Student Enrollment (Assign to Class) | Full CRUD | Read Only | No | No | No | Phase 1 |
| Weekly Timetable Grid / List | Full CRUD | View Own | View Today/Week | View Today/Week | View Child's Schedule | Phase 1 |
| Bulk Attendance Marking | Yes | Yes (Assigned) | Yes (Quick Roll-Call) | No | No | Phase 1 |
| Attendance History & Rate | Full + Filter | Assigned Classes | Assigned Classes | Own History | Child's History | Phase 1 |
| Gradebook Entry Table | Yes + Lock | Yes (Assigned) | View Only (MVP) | No | No | Phase 1 |
| Transcript / Grade Summary | View + Print | View Assigned | No | Own Grades | Child's Grades | Phase 1 |
| Tuition Invoices Management | Full CRUD | No | No | View Own | View Child's | Phase 1 |
| Record / Void Payment & Receipt | Full CRUD | No | No | View Receipt | View Receipt | Phase 1 |
| Notifications Inbox & Composer | Send + Read | Send to Class + Read | Read + Quick Alert | Read Own | Read Own | Phase 1 |
| Reports (Attendance / Grades / Finance) | All Reports | Class Reports | No | No | No | Phase 1 |
| Fee Structures & Bulk Invoice Wizard | Yes | No | No | No | No | Phase 2 |
| Audit Logs & Active Sessions | Yes | No | No | No | No | Phase 2 |
| Push Notification Settings (FCM/Expo) | No | No | Yes | Yes | Yes | Phase 2 |
| Online KHQR Auto-Pay Flow | View Status | No | No | View QR | Pay via KHQR | Phase 2 |

---

## 6. Tech Stack Comparison & Recommendation

រើស stack ដែល **ស្រួលអភិវឌ្ឍលើ Windows (Laragon / XAMPP), កាត់បន្ថយពី 3 projects មកសល់តែ 2 folders (`backend/` និង `mobile/`), និងមាន performance ខ្ពស់**។

### 6.1 Backend & Web Portal (`backend/`)
| Option | Pros | Cons | Verdict |
| :--- | :--- | :--- | :--- |
| **PHP 8.2+ / Laravel 11+ (Blade + Tailwind CSS + Alpine.js + Sanctum)** | Web Portal + `/api/v1` នៅក្នុង Laravel project តែ 1, migrations/seeders/validation/Eloquent built-in, រត់ស្រួលបំផុតលើ Windows (Laragon/XAMPP), សមស្របខ្លាំងសម្រាប់ Admin/Teacher dashboard & printable receipts | ត្រូវរៀបចំ API Resource (`camelCase`) ឱ្យស្អាតសម្រាប់ Flutter | **Recommended (MVP)** |
| Node.js + Express + React SPA | Share TypeScript ជាមួយ React Native | ត្រូវ maintain 2–3 separate projects និង build pipelines | Alternative |

### 6.2 Database & ORM
| Option | Pros | Cons | Verdict |
| :--- | :--- | :--- | :--- |
| **MySQL 8 / MariaDB + Eloquent ORM** | មកស្រាប់ក្នុង Laragon / XAMPP លើ Windows (port `3306`), `utf8mb4_unicode_ci` គាំទ្រអក្សរខ្មែរពេញលេញ, Laravel Migrations (`php artisan migrate`), `DB::transaction` ACID strong (InnoDB) | Partial unique index លើ soft-delete ត្រូវប្រើ generated columns + Laravel `Rule::unique(...)->whereNull('deleted_at')` | **Recommended** |
| PostgreSQL 16 + Eloquent | Partial indexes (`WHERE deleted_at IS NULL`) ផ្ទាល់ | ត្រូវដំឡើង/គ្រប់គ្រង service ដាច់ពី Laragon/XAMPP | Alternative |

### 6.3 Web UI Layer (Inside `backend/`)
| Option | Pros | Cons | Verdict |
| :--- | :--- | :--- | :--- |
| **Laravel Blade + Tailwind CSS + Alpine.js + Vite** | គ្មាន CORS/SPA token hassle សម្រាប់ Web Admin/Teacher (ប្រើ Session + CSRF), build លឿន, component reuse តាម `<x-... />` | Interactivity ស្មុគស្មាញខ្លាំងតិចជាង React SPA | **Recommended** |
| React / Vue SPA (Inertia or separate) | Rich client state | បន្ថែម JS complexity ដែលមិនចាំបាច់សម្រាប់ school CRUD/tables | Not needed for MVP |

- Supporting Web assets: Tailwind CSS v3/v4, Alpine.js, Lucide/Heroicons SVG, Vite (`npm.cmd --prefix backend run build`), Khmer font **`Kantumruy Pro`** ឬ **`Noto Sans Khmer`**។

### 6.4 Mobile App (`mobile/` — Student / Parent / Teacher)
| Option | Pros | Cons | Verdict |
| :--- | :--- | :--- | :--- |
| **Flutter (Dart 3+)** | UI smooth 60/120fps, built-in Material 3 / Cupertino widgets, Khmer font rendering ស្អាតលើ Android & iOS, `GoRouter` + `Dio` + `flutter_secure_storage` + `Provider`/`Riverpod` | ភាសា Dart ខុសពី PHP (ត្រូវរក្សា Dart models sync តាម `/api/v1` Spec) | **Recommended** |
| React Native (Expo) | ប្រើ JS/TS | Metro bundler + native upgrades ធ្ងន់ជាង Flutter ពេលប្រើជាមួយ Laravel backend | Alternative |

### 6.5 Final Recommended Stack Summary
- **Local Environment (Windows):** Laragon ឬ XAMPP (PHP 8.2+, Composer, MySQL 8 / MariaDB, Node.js សម្រាប់ Vite/Tailwind) + Flutter SDK
- **Backend + Web Portal (`backend/`):** Laravel 11+ (Blade + Tailwind CSS + Alpine.js សម្រាប់ Admin/Teacher Web, Laravel Sanctum Bearer tokens សម្រាប់ Mobile `/api/v1`, Eloquent ORM + FormRequests + API Resources)
- **Database:** MySQL 8 / MariaDB (`InnoDB`, `utf8mb4_unicode_ci`, port `3306`)
- **Mobile App (`mobile/`):** Flutter (Dart 3+, `go_router`, `dio`, `flutter_secure_storage`, `provider` ឬ `flutter_riverpod`)
- **Testing & Quality:** PHPUnit / Pest (`php artisan test` ក្នុង `backend/`), `flutter analyze` & `flutter test` (`mobile/`), Vite build check (`npm.cmd --prefix backend run build`)
- **Local Dev Ports (Proposed):**
  - MySQL / MariaDB: `3306`
  - Laravel Web + `/api/v1`: `http://127.0.0.1:8000` (`php artisan serve`)
  - Vite Dev Server (Blade/Tailwind HMR): `http://127.0.0.1:5173` (`npm.cmd --prefix backend run dev`)

---

## 7. Non-Functional Requirements (MVP Baseline)
- **Security:** Hash passwords ដោយ Laravel `Hash::make()` (`bcrypt`, cost >= 12), Laravel Sanctum Bearer personal access tokens (Mobile ក្នុង `flutter_secure_storage`) + Session cookies + `@csrf` (Web Blade), revoke tokens ពេល logout / change password, strict `role:` middleware + Policy row-level ownership checks, Eloquent parameterized bindings, rate limit លើ `/api/v1/auth/login` (`throttle:login`)។
- **Data Integrity:** ប្រើ `DB::transaction(...)` (ជាមួយ `lockForUpdate()` លើ invoices) សម្រាប់ payment creation/void (sync `invoices.paid_amount` & `status`), bulk enrollment capacity check, និង batch attendance submission។
- **Localization:** Support `utf8mb4_unicode_ci` Khmer text across MySQL/MariaDB, Laravel API JSON, Blade, និង Flutter (line-height >= `1.6` សម្រាប់អក្សរខ្មែរ កុំឱ្យដាច់ជើង/ស្រៈ)។
- **Auditability:** រក្សា `created_at`, `updated_at` គ្រប់ table; ប្រើ Laravel `SoftDeletes` (`deleted_at`) សម្រាប់ core entities និង status transition (`CANCELLED`, `VOIDED`, `REFUNDED`) សម្រាប់ financial records។
