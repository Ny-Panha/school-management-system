# 05 — Reusable UI Component Spec (Laravel Blade & Flutter)

- **Project:** School Management System (`school_management_system` / SMS)
- **Document Owner:** `Architect` Agent
- **Target Platforms:**
  - **Web Portal (`backend/resources/views/components/`):** Admin & Teacher Portal (Laravel Blade + Tailwind CSS + Alpine.js)
  - **Mobile App (`mobile/lib/widgets/`):** Student, Parent & Teacher App (Flutter / Dart 3+)
- **Primary UI Language:** ភាសាខ្មែរ (`km`) — fallback labels in English (`en`) where useful
- **Status:** Draft v2.0 (Aligned to Laravel Blade & Flutter)
- **Last Updated:** 2026-12-07

---

## 1. Shared Design Tokens & Khmer Typography Baseline

- **Font Family:** `Kantumruy Pro` (primary) → `Noto Sans Khmer` → `Inter` (Latin/numbers) → `sans-serif` (Google Fonts in Vite/Blade and bundled/GoogleFonts in Flutter `pubspec.yaml`).
- **Khmer Line Height:** `>= 1.6` សម្រាប់ body text និង `>= 1.4` សម្រាប់ heading ដើម្បីកុំឱ្យដាច់ជើងអក្សរ ឬស្រៈលើ/ក្រោម។
- **Number Formatting:** ប្រើ `tabular-nums` (`fontFeatures: [FontFeature.tabularFigures()]` ក្នុង Flutter) សម្រាប់ពិន្ទុ, ម៉ោងសិក្សា, លេខរៀង, និងចំនួនទឹកប្រាក់ (`$120.00` ឬ `480,000 ៛`)។
- **Semantic Status Colors (Shared Blade + Flutter):**
  - `success` (Emerald/Green): `ACTIVE`, `PRESENT`, `PAID`, `COMPLETED`, Pass
  - `danger` (Red/Rose): `ABSENT`, `OVERDUE`, `SUSPENDED`, `VOIDED`, Fail
  - `warning` (Amber): `LATE`, `PARTIAL`, `PENDING`, `UNPAID`
  - `info` (Blue/Sky): `EXCUSED`, `TRANSFERRED`, `DRAFT`, `REFUNDED`
  - `neutral` (Slate/Gray): `INACTIVE`, `DROPPED`, `CANCELLED`
- **Accessibility:** Touch target លើ Mobile យ៉ាងតិច `48x48dp` (`44x44px`), contrast ratio `>= 4.5:1` សម្រាប់ text, មាន keyboard focus ring លើ Web។

---

## 2. Shared Enum → Natural Khmer Label Map

ប្រើ single source of truth map នេះទាំង Laravel Blade (`app/Enums/*.php` `->labelKm()`) និង Flutter (`mobile/lib/core/constants/khmer_labels.dart`) ដោយត្រូវគ្នា 1-to-1 ជាមួយ MySQL enums ក្នុង [03 — ERD & Schema](../database/03-erd-and-schema.md)៖

| Enum Group | Code | Khmer Label | Tone |
| :--- | :--- | :--- | :--- |
| `user_role` | `ADMIN` / `TEACHER` / `STUDENT` / `PARENT` | អ្នកគ្រប់គ្រង / គ្រូបង្រៀន / សិស្ស / អាណាព្យាបាល | neutral / info |
| `user_status` | `ACTIVE` / `INACTIVE` / `SUSPENDED` | សកម្ម / អសកម្ម / ផ្អាកប្រើប្រាស់ | success / neutral / danger |
| `gender_type` | `MALE` / `FEMALE` / `OTHER` | ប្រុស / ស្រី / ផ្សេងៗ | neutral |
| `relationship_type` | `FATHER` / `MOTHER` / `GUARDIAN` / `OTHER` | ឪពុក / ម្តាយ / អាណាព្យាបាល / ផ្សេងៗ | neutral |
| `enrollment_status` | `ACTIVE` / `COMPLETED` / `TRANSFERRED` / `DROPPED` | កំពុងសិក្សា / បញ្ចប់ការសិក្សា / ផ្ទេរថ្នាក់ / បោះបង់ការសិក្សា | success / info / info / neutral |
| `attendance_status` | `PRESENT` / `ABSENT` / `LATE` / `EXCUSED` | វត្តមាន / អវត្តមាន / មកយឺត / មានច្បាប់ | success / danger / warning / info |
| `term_code` | `TERM_1` / `TERM_2` / `ANNUAL` | ឆមាសទី ១ / ឆមាសទី ២ / ប្រចាំឆ្នាំ | neutral |
| `assessment_type` | `QUIZ` / `ASSIGNMENT` / `MONTHLY` / `MIDTERM` / `FINAL` | តេស្តខ្លី / កិច្ចការផ្ទះ / ប្រឡងប្រចាំខែ / ពាក់កណ្តាលឆមាស / ប្រឡងឆមាស | neutral |
| `invoice_status` | `DRAFT` / `UNPAID` / `PARTIAL` / `PAID` / `OVERDUE` / `CANCELLED` | ព្រាង / មិនទាន់បង់ / បង់ខ្លះ / បានបង់រួច / ហួសកំណត់ / បានបោះបង់ | info / warning / warning / success / danger / neutral |
| `payment_method` | `CASH` / `BANK_TRANSFER` / `KHQR` / `CARD` / `OTHER` | សាច់ប្រាក់ / ផ្ទេរតាមធនាគារ / KHQR / កាត / ផ្សេងៗ | neutral |
| `payment_status` | `COMPLETED` / `PENDING` / `VOIDED` / `REFUNDED` | ជោគជ័យ / កំពុងរង់ចាំ / បានមោឃៈ / បានសងប្រាក់វិញ | success / warning / danger / info |
| `notification_type` | `ATTENDANCE` / `GRADE` / `INVOICE` / `PAYMENT` / `SCHEDULE` / `ANNOUNCEMENT` / `SYSTEM` | វត្តមាន / ពិន្ទុ / វិក្កយបត្រ / ការបង់ប្រាក់ / កាលវិភាគ / សេចក្តីជូនដំណឹង / ប្រព័ន្ធ | warning / info / warning / success / info / info / neutral |
| `day_of_week` | `1`..`7` | ច័ន្ទ / អង្គារ / ពុធ / ព្រហស្បតិ៍ / សុក្រ / សៅរ៍ / អាទិត្យ | neutral |

---

## 3. Web Reusable Components — Laravel Blade (`backend/resources/views/components/`)

> **Pattern:** ប្រើ Anonymous Blade Components (`<x-ui.data-table>`, `<x-ui.status-badge />`, ...) ជាមួយ Tailwind CSS + Alpine.js (`x-data`, `x-show`, `@keydown.escape.window`)។

### 3.1 `LayoutShell` (`components/layouts/app-shell.blade.php`)
- **Purpose:** ស៊ុមទំព័រមេសម្រាប់ទំព័រ authenticated ទាំងអស់ រួមមាន Sidebar, Top Header (page title, academic year indicator, unread notifications bell, user profile dropdown), flash messages (`session('success')` / `session('error')`), និង main content area។
- **Key Props (`@props` & Named Slots):**
  ```php
  @props([
      'title' => 'ផ្ទាំងគ្រប់គ្រង',
      'subtitle' => null,
      'breadcrumbs' => [],          // [['label' => '...', 'url' => '...']]
      'currentAcademicYear' => null,
      'unreadNotifications' => 0,
  ])
  {{-- Named slots: $actions (header action buttons), $slot (main body) --}}
  ```
- **UI States:**
  - `loading`: Alpine `x-data="{ navigating: false }"` top thin progress bar ពេល submit form ឬ navigate។
  - `empty`: Render `$slot` ជា empty content area ធម្មតា (delegate ទៅ component ខាងក្នុង)។
  - `error`: Top dismissible alert banner បង្ហាញ `session('error')` ឬ `$errors->any()` summary (`មិនអាចផ្ទុកព័ត៌មានឆ្នាំសិក្សាបច្ចុប្បន្នបានទេ`)។
  - Responsive: Auto-collapse sidebar ជា slide-over drawer នៅ `< 1024px` (`lg`) ដោយ Alpine toggle។
- **Khmer UI Labels:**
  - Academic year chip: `ឆ្នាំសិក្សា៖ 2026-2027`
  - Notification bell aria-label: `សារជូនដំណឹង`
  - User menu items: `ប្រវត្តិរូបខ្ញុំ`, `ប្តូរពាក្យសម្ងាត់`, `ចាកចេញ`

---

### 3.2 `Sidebar` (`components/ui/sidebar.blade.php`)
- **Purpose:** ម៉ឺនុយរុករកខាងឆ្វេង ដែល auto-filter តាម role (`ADMIN` vs `TEACHER`) តាម `auth()->user()->role`, បង្ហាញ active route state (`request()->routeIs(...)`), និង collapse/expand toggle (persisted in Alpine / `localStorage`)។
- **Key Props (`@props`):**
  ```php
  @props([
      'userRole',                   // 'ADMIN' | 'TEACHER'
      'unreadNotifications' => 0,
  ])
  ```
- **UI States:**
  - `loading`: N/A (server-rendered ភ្លាមដោយ Laravel Blade)។
  - `empty`: បង្ហាញ `គ្មានម៉ឺនុយដែលអាចចូលប្រើបាន` បើ role មិនត្រូវ។
  - `error`: Fallback បង្ហាញតែ link `ទំព័រដើម` និងប៊ូតុង `ចាកចេញ`។
- **Khmer UI Labels (Menu Tree):**
  - `ផ្ទាំងគ្រប់គ្រង` (Dashboard)
  - `សិស្ស` (Students) | `គ្រូបង្រៀន` (Teachers — Admin) | `អាណាព្យាបាល` (Parents — Admin)
  - `ឆ្នាំសិក្សា` (Academic Years — Admin) | `ថ្នាក់រៀន` (Classes) | `មុខវិជ្ជា` (Subjects — Admin)
  - `ការចុះឈ្មោះចូលរៀន` (Enrollments)
  - `កាលវិភាគសិក្សា` (Timetable) | `វត្តមាន` (Attendance) | `ពិន្ទុ និងប្រតិបត្តិពិន្ទុ` (Grades)
  - `វិក្កយបត្រ និងការបង់ប្រាក់` (Tuition & Payments — Admin only)
  - `សារជូនដំណឹង` (Notifications) | `របាយការណ៍` (Reports) | `អ្នកប្រើប្រាស់` (Users — Admin only)

---

### 3.3 `DataTable` (`components/ui/data-table.blade.php`)
- **Purpose:** តារាងទិន្នន័យស្តង់ដារដែលគាំទ្រ search form, filter dropdown slots, column sort links, Laravel `LengthAwarePaginator` pagination (`->links()`), និង row action buttons។
- **Key Props (`@props` & Slots):**
  ```php
  @props([
      'paginator' => null,          // Illuminate\Pagination\LengthAwarePaginator
      'searchName' => 'search',
      'searchValue' => request('search', ''),
      'searchPlaceholder' => 'ស្វែងរក...',
      'actionUrl' => url()->current(),
      'hasFilters' => false,
      'emptyTitle' => 'មិនមានទិន្នន័យទេ',
      'emptyDescription' => 'មិនមានលទ្ធផលត្រូវនឹងការស្វែងរករបស់អ្នក',
  ])
  {{-- Named slots: $filters, $head, $body, $emptyAction --}}
  ```
- **UI States:**
  - `loading`: Alpine submit overlay / skeleton rows ពេល filtering/paginating តាម AJAX/fetch ឬ disabled submit state។
  - `empty`: Centered icon + `$emptyTitle` / `$emptyDescription` + ប៊ូតុង `សម្អាតតម្រង` (បើ `$hasFilters` true) ឬ `$emptyAction`។
  - `error`: Alert box + message + ប៊ូតុង `សាកល្បងម្តងទៀត` (`window.location.reload()`)។
- **Khmer UI Labels:**
  - Search default: `ស្វែងរក...`
  - Empty default: `មិនមានទិន្នន័យទេ` / `មិនមានលទ្ធផលត្រូវនឹងការស្វែងរករបស់អ្នក`
  - Error default: `មិនអាចផ្ទុកទិន្នន័យបានទេ` | Retry: `សាកល្បងម្តងទៀត`
  - Pagination: `បង្ហាញ {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} នៃ {{ $paginator->total() }} ជួរ` | `មុន` | `បន្ទាប់`
  - Clear filters: `សម្អាតតម្រង`

---

### 3.4 `FormModal` (`components/ui/form-modal.blade.php`)
- **Purpose:** Alpine.js modal dialog សម្រាប់ Create / Edit forms (ជាមួយ `@csrf`, `@method('PATCH')`, loading submit guard, `Esc` key close, និង validation error display ពី Laravel `$errors`)។
- **Key Props (`@props`):**
  ```php
  @props([
      'name',                       // Alpine modal event key, e.g. 'create-student'
      'title',
      'description' => null,
      'size' => 'md',               // 'sm' | 'md' | 'lg' | 'xl'
      'action',
      'method' => 'POST',           // 'POST' | 'PATCH' | 'PUT'
      'submitLabel' => 'រក្សាទុក',
      'cancelLabel' => 'បោះបង់',
  ])
  ```
- **UI States:**
  - `loading`: Alpine `submitting = true` → spinner លើ submit button (`កំពុងរក្សាទុក...`), disable buttons និង block backdrop close ដើម្បីការពារ double-submit។
  - `empty`: N/A (container ផ្ទុក form inputs)។
  - `error`: Auto-reopen modal ពេល validation fail (`old()` + `$errors->any()`) ជាមួយ red banner ខាងលើ form body និង inline `@error('...')` ក្រោម input នីមួយៗ។
- **Khmer UI Labels:**
  - Default submit: `រក្សាទុក` (create: `បង្កើតថ្មី`, edit: `រក្សាទុកការកែប្រែ`)
  - Submitting: `កំពុងរក្សាទុក...`
  - Cancel: `បោះបង់`

---

### 3.5 `StatusBadge` (`components/ui/status-badge.blade.php`)
- **Purpose:** Badge តូចសម្រាប់បង្ហាញ status enums (`attendance`, `invoice`, `payment`, `enrollment`, `user_status`, `role`, `notification_type`) ដោយទាញ label និង tone ផ្ទាល់ពី PHP Backed Enum `->labelKm()` & `->tone()`។
- **Key Props (`@props`):**
  ```php
  @props([
      'label' => '—',
      'tone' => 'neutral',          // 'success' | 'danger' | 'warning' | 'info' | 'neutral'
      'size' => 'sm',               // 'sm' | 'md'
      'showDot' => true,
  ])
  ```
- **UI States:**
  - `loading`: Optional `animate-pulse` pill placeholder ពេល Alpine dynamic fetch។
  - `empty`: Fallback `—` (`neutral`) បើ `$label` ជា `null`/empty។
  - `error`: Fallback raw code ជា `neutral` badge បើទទួល enum ថ្មីមិនស្គាល់ (មិន crash view)។
- **Khmer UI Labels:** យកផ្ទាល់ពី Section 2 (`វត្តមាន`, `អវត្តមាន`, `មកយឺត`, `មានច្បាប់`, `បានបង់រួច`, `បង់ខ្លះ`, `មិនទាន់បង់`, `ហួសកំណត់` ។ល។)។

---

### 3.6 `TimetableGrid` (`components/ui/timetable-grid.blade.php`)
- **Purpose:** តារាងកាលវិភាគប្រចាំសប្តាហ៍ (ច័ន្ទ – សៅរ៍/អាទិត្យ × ម៉ោងសិក្សា) សម្រាប់បង្ហាញ schedule slots តាមថ្នាក់ ឬតាមគ្រូ; គាំទ្រ click លើ slot ដើម្បី edit (Admin modal) ឬទៅកាន់ roll-call attendance (Teacher)។
- **Key Props (`@props`):**
  ```php
  @props([
      'slots',                      // Collection of Schedule models/DTOs
      'includeSunday' => false,
      'editable' => false,
      'highlightDay' => now('Asia/Phnom_Penh')->dayOfWeekIso,
  ])
  ```
- **UI States:**
  - `loading`: Optional Alpine skeleton state ពេល filter class/teacher។
  - `empty`: Grid placeholder ឬ banner `មិនទាន់មានកាលវិភាគសិក្សាសម្រាប់ថ្នាក់នេះទេ` + ប៊ូតុង `បន្ថែមម៉ោងសិក្សា` (បើ `$editable = true`)។
  - `error`: Error alert card + `សាកល្បងម្តងទៀត`។
  - Horizontal scroll smooth លើអេក្រង់តូច (sticky column ម៉ោង)។
- **Khmer UI Labels:**
  - Day headers: `ច័ន្ទ`, `អង្គារ`, `ពុធ`, `ព្រហស្បតិ៍`, `សុក្រ`, `សៅរ៍`, `អាទិត្យ`
  - Header time col: `ម៉ោងសិក្សា`
  - Room prefix: `បន្ទប់`
  - Empty cell tooltip (Admin): `ចុចដើម្បីបន្ថែមម៉ោង`
  - Teacher action tooltip: `ចុចដើម្បីស្រង់វត្តមាន`

---

### 3.7 `SummaryStatCard` (`components/ui/summary-stat-card.blade.php`)
- **Purpose:** KPI card លើ Dashboard និងទំព័រ Reports (ឧ. សិស្សសរុប, អត្រាវត្តមានថ្ងៃនេះ, ថ្លៃសិក្សាប្រមូលបាន, វិក្កយបត្រហួសកំណត់)។
- **Key Props (`@props`):**
  ```php
  @props([
      'label',
      'value' => '0',
      'helperText' => null,
      'trendValue' => null,         // e.g. '+4.2%'
      'trendDirection' => 'flat',   // 'up' | 'down' | 'flat'
      'tone' => 'default',          // 'default' | 'success' | 'warning' | 'danger' | 'info'
      'href' => null,
  ])
  {{-- Named slot: $icon --}}
  ```
- **UI States:**
  - `loading`: Optional `animate-pulse` skeleton block។
  - `empty`: បង្ហាញ `0` ឬ `—` ជាមួយ `$helperText` (`គ្មានទិន្នន័យ`)។
  - `error`: បង្ហាញ `—` + icon warning តូច (`មិនអាចផ្ទុកបាន`)។
- **Khmer UI Labels (Examples):**
  - `សិស្សសរុប`, `គ្រូបង្រៀនសរុប`, `ថ្នាក់រៀនសកម្ម`
  - `អត្រាវត្តមានថ្ងៃនេះ`, `ប្រាក់ប្រមូលបានខែនេះ`, `បំណុលមិនទាន់បង់`, `វិក្កយបត្រហួសកំណត់`

---

### 3.8 `ConfirmDialog` (`components/ui/confirm-dialog.blade.php`)
- **Purpose:** Alpine.js modal បញ្ជាក់មុនអនុវត្តសកម្មភាពសំខាន់/គ្រោះថ្នាក់ (soft-delete user/student, cancel invoice, void/refund payment, lock grades)។ គាំទ្រ optional required reason textarea សម្រាប់ void/refund payment!
- **Key Props (`@props`):**
  ```php
  @props([
      'name',
      'title' => 'បញ្ជាក់សកម្មភាព',
      'message',
      'variant' => 'danger',        // 'danger' | 'warning' | 'primary'
      'confirmLabel' => 'យល់ព្រម',
      'cancelLabel' => 'បោះបង់',
      'action',
      'method' => 'POST',           // 'POST' | 'DELETE' | 'PATCH'
      'requireReason' => false,
      'reasonField' => 'void_reason',
      'reasonLabel' => 'មូលហេតុ',
  ])
  ```
- **UI States:**
  - `loading`: Alpine `processing = true` → disable buttons + spinner (`កំពុងដំណើរការ...`)។
  - `empty`: បើ `$requireReason = true` ហើយ `reason.trim() === ''` → disable submit button + hint `សូមបញ្ចូលមូលហេតុ`។
  - `error`: Inline alert ខាងក្រោម message (display `$errors->first()` if server rejects)។
- **Khmer UI Labels:**
  - Default title: `បញ្ជាក់សកម្មភាព`
  - Delete: `បញ្ជាក់ការលុប` | Cancel Invoice: `បោះបង់វិក្កយបត្រ` | Void Payment: `មោឃៈការបង់ប្រាក់` | Lock Grades: `ចាក់សោពិន្ទុ`
  - Reason placeholder: `បញ្ជាក់មូលហេតុ...`
  - Cancel: `បោះបង់` | Confirm: `យល់ព្រម`

---

## 4. Mobile Reusable Widgets — Flutter (`mobile/lib/widgets/`)

> **Parent UX Note:** នៅលើ AppBar របស់ role `PARENT` គួរមាន `ChildSwitcher` pill (`កំពុងមើល៖ សុខ ដារ៉ា ▾`) ដែលអានពី `SelectedChildProvider` ពេលមានកូនច្រើនជាង 1 នាក់ក្នុង `student_parents` ដើម្បីប្តូរ context ទិន្នន័យគ្រប់ tab ភ្លាមៗ។

### 4.1 `BottomTabNav` (`widgets/bottom_tab_nav.dart`)
- **Purpose:** `NavigationBar` (Material 3) សម្រាប់ `ShellRoute` របស់ `GoRouter` ដែលបង្ហាញ tabs តាម role (`STUDENT` / `PARENT` vs `TEACHER`) និង unread badge លើ Notifications tab។
- **Key Props (`Constructor`):**
  ```dart
  class BottomTabNav extends StatelessWidget {
    final UserRole role;
    final int currentIndex;
    final int unreadNotifications;
    final ValueChanged<int> onTap;
  }
  ```
- **Role Tabs & Khmer Labels:**
  - **`STUDENT` & `PARENT` (5 tabs):** `ទំព័រដើម` (Home), `កាលវិភាគ` (Schedule), `វត្តមាន` (Attendance), `ពិន្ទុ` (Grades), `ថ្លៃសិក្សា` (Fees) — *(Notifications bell icon នៅ AppBar + unread badge + Profile drawer/button; កុំឱ្យលើស 5 tabs)*។
  - **`TEACHER` (4 tabs):** `ទំព័រដើម` (Home), `កាលវិភាគ` (Schedule), `ស្រង់វត្តមាន` (Roll-Call), `សារ` (Alerts)។
- **UI States:** `loading` (safe-area placeholder ពេល `AuthProvider` hydrating token ពី `flutter_secure_storage`), `active`/`inactive` icon + label tint, badge caps នៅ `99+`។

---

### 4.2 `ScheduleCard` (`widgets/schedule_card.dart`)
- **Purpose:** កាតបង្ហាញម៉ោងសិក្សា 1 slot ក្នុងទំព័រ Today / Weekly Schedule (សង្កត់ធ្ងន់ម៉ោង, មុខវិជ្ជា, បន្ទប់, គ្រូ ឬ ថ្នាក់) និងបង្ហាញ indicator បើកំពុងរៀនឥឡូវ (`កំពុងសិក្សា`)។
- **Key Props (`Constructor`):**
  ```dart
  class ScheduleCard extends StatelessWidget {
    final String startTime;
    final String endTime;
    final String subjectName;
    final String subtitle;        // teacherName (Student/Parent) or className (Teacher)
    final String? room;
    final bool isOngoing;
    final String? actionLabel;    // e.g. "ស្រង់វត្តមាន" for Teacher
    final VoidCallback? onTap;
  }
  ```
- **UI States:**
  - `loading`: Shimmer/placeholder card (`height: 84`).
  - `empty`: បង្ហាញ `EmptyState` (`ថ្ងៃនេះមិនមានម៉ោងសិក្សាទេ`)។
  - `error`: បង្ហាញ `ErrorState` + `RefreshIndicator` pull-to-refresh។
  - `ongoing`: Left accent bar + pill badge (`ឥឡូវនេះ`)។
- **Khmer UI Labels:** `បន្ទប់៖`, `គ្រូ៖`, `ថ្នាក់៖`, `កំពុងសិក្សា`, `ស្រង់វត្តមាន`

---

### 4.3 `AttendanceToggleRow` (`widgets/attendance_toggle_row.dart`)
- **Purpose:** ជួរឈ្មោះសិស្សសម្រាប់ឱ្យ `TEACHER` ចុចស្រង់វត្តមានលឿនលើទូរស័ព្ទ (one-tap segmented pill buttons: `មក` / `អវត្ត.` / `យឺត` / `ច្បាប់` និង optional note bottom-sheet)។
- **Key Props (`Constructor`):**
  ```dart
  class AttendanceToggleRow extends StatelessWidget {
    final String? rollNumber;
    final String studentName;
    final String studentCode;
    final String? avatarUrl;
    final AttendanceStatus? status;
    final String? note;
    final bool disabled;
    final bool hasError;
    final ValueChanged<AttendanceStatus> onChangeStatus;
    final VoidCallback onPressNote;
  }
  ```
- **UI States:**
  - `loading`: Row skeleton (avatar circle + name line + 4 pill blocks)។
  - `unmarked` (`status == null`): 4 pills outline neutral + subtle label (`មិនទាន់ស្រង់`)។
  - `disabled`: Dimmed read-only controls ពេលកំពុង submit batch ឬហួស 7-day edit window។
  - `error`: Red left border (`hasError == true`) បើ row នេះ fail validation ពី server។
- **Khmer UI Labels:**
  - Segmented options: `មក` (`PRESENT`), `អវត្ត.` (`ABSENT`), `យឺត` (`LATE`), `ច្បាប់` (`EXCUSED`)
  - Note button: `កំណត់ចំណាំ` (បង្ហាញ icon dot បើមាន note)
  - Bulk screen helper header: `ដាក់វត្តមានទាំងអស់` (`Mark all present`), `រក្សាទុកវត្តមាន` (`Save`)

---

### 4.4 `GradeSummaryCard` (`widgets/grade_summary_card.dart`)
- **Purpose:** កាតសង្ខេបពិន្ទុតាមមុខវិជ្ជា ឬប្រតិបត្តិពិន្ទុប្រចាំឆមាស (score/maxScore, `LinearProgressIndicator`, letter grade `A–F`, GPA point, Khmer remark, pass/fail badge)។
- **Key Props (`Constructor`):**
  ```dart
  class GradeSummaryCard extends StatelessWidget {
    final String subjectName;
    final String assessmentLabel; // e.g. "ប្រឡងឆមាសទី ១"
    final double score;
    final double maxScore;
    final String? letterGrade;
    final double? gpaPoint;
    final bool passed;
    final String? remark;
    final VoidCallback? onTap;
  }
  ```
- **UI States:**
  - `loading`: Card skeleton + bar placeholder។
  - `empty`: បង្ហាញ `EmptyState` (`មិនទាន់មានពិន្ទុដែលបានផ្សព្វផ្សាយទេ`)។
  - `error`: `ErrorState` + retry button។
- **Khmer UI Labels:**
  - `ពិន្ទុ`, `និទ្ទេស`, `មធ្យមភាគ (GPA)`, `ជាប់` / `ធ្លាក់`, `មតិគ្រូ៖`
  - Locked/unpublished disclaimer (Teacher view): `មិនទាន់ផ្សព្វផ្សាយ`, `បានចាក់សោ`

---

### 4.5 `InvoiceCard` (`widgets/invoice_card.dart`)
- **Purpose:** កាតវិក្កយបត្រថ្លៃសិក្សាសម្រាប់ `STUDENT` និង `PARENT` មើលចំនួនសរុប, ចំនួនបានបង់, នៅជំពាក់ (`remainingAmount`), ថ្ងៃផុតកំណត់, និងស្ថានភាព (`UNPAID` / `PARTIAL` / `PAID` / `OVERDUE`)។
- **Key Props (`Constructor`):**
  ```dart
  class InvoiceCard extends StatelessWidget {
    final String invoiceNumber;
    final String title;
    final double totalAmount;
    final double paidAmount;
    final CurrencyCode currency;
    final InvoiceStatus status;
    final DateTime dueDate;
    final VoidCallback onTap;
  }
  ```
- **UI States:**
  - `loading`: Skeleton card (`height: 120`)។
  - `empty`: `EmptyState` (`មិនមានវិក្កយបត្រថ្លៃសិក្សាទេ`)។
  - `error`: `ErrorState` + retry។
  - `overdue`: Red due-date text + warning icon + `ហួសកំណត់` badge។
- **Khmer UI Labels:**
  - `លេខវិក្កយបត្រ៖`, `សរុប៖`, `បានបង់៖`, `នៅខ្វះ៖`, `ថ្ងៃផុតកំណត់៖`, `មើលលម្អិត និងបង្កាន់ដៃ`

---

### 4.6 `NotificationItem` (`widgets/notification_item.dart`)
- **Purpose:** ធាតុសារជូនដំណឹង 1 ជួរក្នុង Inbox (icon តាម `NotificationType`, unread dot, title, body preview 2 lines, relative timestamp, tap to mark-as-read & navigate ទៅ reference screen)។
- **Key Props (`Constructor`):**
  ```dart
  class NotificationItem extends StatelessWidget {
    final int id;
    final NotificationType type;
    final String title;
    final String body;
    final DateTime createdAt;
    final bool isRead;
    final ValueChanged<int> onTap;
  }
  ```
- **UI States:**
  - `loading`: List item skeleton (icon circle + 2 text lines)។
  - `unread`: Subtle tinted background + bold title + blue unread dot។
  - `read`: Standard surface background + muted text។
  - `empty`: `EmptyState` (`មិនមានសារជូនដំណឹងថ្មីទេ`)។
  - `error`: `SnackBar` (`មិនអាចសម្គាល់ថាបានអានបានទេ`) ប្រសិនបើ `PATCH /read` fail (rollback optimistic update)។
- **Khmer UI Labels:**
  - Screen action: `សម្គាល់ថាបានអានទាំងអស់`
  - Filter tabs: `ទាំងអស់`, `មិនទាន់អាន`
  - Type tags: `វត្តមាន`, `ពិន្ទុ`, `វិក្កយបត្រ`, `ការបង់ប្រាក់`, `កាលវិភាគ`, `សេចក្តីជូនដំណឹង`, `ប្រព័ន្ធ`

---

### 4.7 Shared Feedback States (`widgets/feedback_states.dart`)
- **Purpose:** Widgets ស្តង់ដារតែមួយ (`LoadingState`, `EmptyState`, `ErrorState`) សម្រាប់គ្រប់ Flutter screen ដើម្បីជៀសវាង blank screen ឬ raw Dart/Dio exception។
- **Key Props (`Constructors`):**
  ```dart
  enum LoadingVariant { spinner, skeletonList, skeletonCards }

  class LoadingState extends StatelessWidget {
    final LoadingVariant variant;
    final int count;
    final String? message;
  }

  class EmptyState extends StatelessWidget {
    final IconData icon;
    final String title;
    final String? description;
    final String? actionLabel;
    final VoidCallback? onAction;
  }

  class ErrorState extends StatelessWidget {
    final String? title;
    final String? message;
    final String? retryLabel;
    final VoidCallback? onRetry;
  }
  ```
- **Default Khmer UI Labels:**
  - `LoadingState`: `កំពុងផ្ទុកទិន្នន័យ...`
  - `EmptyState`: `មិនមានទិន្នន័យទេ`
  - `ErrorState` title: `មានបញ្ហាក្នុងការផ្ទុកទិន្នន័យ` | message: `សូមពិនិត្យការតភ្ជាប់អ៊ីនធឺណិត ហើយសាកល្បងម្តងទៀត` | retry: `សាកល្បងម្តងទៀត`
  - Network offline banner: `គ្មានការតភ្ជាប់អ៊ីនធឺណិត`
