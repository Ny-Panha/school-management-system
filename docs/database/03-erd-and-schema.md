# 03 — Entity Relationship Diagram (ERD) & MySQL/MariaDB Schema

- **Project:** School Management System (`school_management_system` / SMS)
- **Document Owner:** `Architect` Agent
- **Target DBMS:** **MySQL 8.0+ / MariaDB 10.6+** (`ENGINE=InnoDB`, `DEFAULT CHARSET=utf8mb4`, `COLLATE=utf8mb4_unicode_ci`) — compatible with Laragon / XAMPP on Windows
- **Normalization Level:** 3NF (Third Normal Form)
- **Status:** Draft v2.0 (Aligned to Laravel + MySQL/MariaDB)
- **Last Updated:** 2026-12-07

---

## 1. Design Conventions

- **Primary Keys:** `BIGINT UNSIGNED AUTO_INCREMENT` (Laravel standard `$table->id()` & `$table->foreignId(...)`) — លឿនបំផុតសម្រាប់ InnoDB clustered index និងងាយ migrate/seed ទាំង MySQL 8 និង MariaDB។ *(IDOR prevention ត្រូវអនុវត្តតាម Laravel Policy + row-level ownership check លើគ្រប់ route។)*
- **Timestamps:** គ្រប់ table មាន `created_at` និង `updated_at` (`DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`, `updated_at` auto-update ដោយ `ON UPDATE CURRENT_TIMESTAMP`)។
- **Soft Delete & Uniqueness Strategy:**
  - Core entity tables (`users`, `students`, `teachers`, `parents`, `academic_years`, `classes`, `subjects`, `enrollments`, `schedules`, `invoices`) ប្រើ Laravel `SoftDeletes` (`deleted_at DATETIME NULL`)។
  - ដោយសារ MySQL/MariaDB មិនគាំទ្រ `CREATE UNIQUE INDEX ... WHERE deleted_at IS NULL` ផ្ទាល់ ប្រព័ន្ធប្រើ **Generated Column (`active_flag` = `1` ពេល `deleted_at IS NULL`, `NULL` ពេល soft-deleted)** + `UNIQUE KEY` (ព្រោះ `NULL` មិនប៉ះទង្គិចគ្នាក្នុង MySQL `UNIQUE` index) **រួមផ្សំ** ជាមួយ Laravel `Rule::unique(...)->whereNull('deleted_at')` ក្នុង FormRequests ដើម្បីផ្តល់ validation message ជាភាសាខ្មែរ។
  - សម្រាប់ `attendances` (ពេល `schedule_id IS NULL` = daily roll-call), ប្រើ generated column `schedule_slot_key BIGINT UNSIGNED GENERATED ALWAYS AS (COALESCE(schedule_id, 0)) STORED` + `UNIQUE KEY uq_attendance_entry (enrollment_id, schedule_slot_key, attendance_date)` ដើម្បីទប់ស្កាត់ daily roll-call ស្ទួន។
- **Financial Immutability:** ទិន្នន័យហិរញ្ញវត្ថុ (`invoices`, `payments`) **ហាម hard-delete** — ប្រើ status (`CANCELLED`, `VOIDED`, `REFUNDED`)។
- **Enums & Precision:** Column enums ប្រើ `ENUM(...)` ក្នុង MySQL/MariaDB និង map ទៅ PHP 8.2 Backed Enums (`app/Enums/*.php`) ក្នុង Laravel។ ពិន្ទុ និងទឹកប្រាក់ប្រើ `DECIMAL` (មិនប្រើ `FLOAT`/`DOUBLE`)។
- **Data Integrity (3NF):** `attendances` និង `grades` ភ្ជាប់តាម `enrollment_id` (ជំនួសការផ្ទុក `student_id` + `class_id` ស្ទួន) ដើម្បីធានាថាសិស្សអាចមានវត្តមាន/ពិន្ទុ **តែក្នុងថ្នាក់ដែលខ្លួនបាន enroll ប៉ុណ្ណោះ**។
- **Framework Infrastructure Tables (Outside `D1`–`D15`):** Laravel Sanctum បន្ថែម `personal_access_tokens` (Mobile Bearer tokens) និង Laravel session/queue tables (`sessions`, `password_reset_tokens`, `cache`, `jobs`) ដែលមិនរាប់បញ្ចូលក្នុង 15 domain tables ទេ។
- **DFD 1-to-1 Alignment:** តារាង MVP ទាំង 15 ត្រូវគ្នាផ្ទាល់ជាមួយ `D1`–`D15` ក្នុង [02 — DFD Levels 0, 1, 2](../dfd/02-dfd-levels-0-1-2.md)។

---

## 2. Mermaid ERD — 15 Core (MVP) Tables (`D1`–`D15`)

```mermaid
erDiagram
    users {
        bigint id PK
        varchar username UK
        varchar email UK
        varchar password_hash
        varchar full_name
        varchar phone
        enum role
        enum status
        varchar remember_token
        datetime last_login_at
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }

    students {
        bigint id PK
        bigint user_id FK,UK
        varchar student_code UK
        varchar first_name
        varchar last_name
        varchar khmer_name
        enum gender
        date date_of_birth
        date admission_date
        text address
        varchar emergency_phone
        text avatar_url
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }

    teachers {
        bigint id PK
        bigint user_id FK,UK
        varchar teacher_code UK
        varchar first_name
        varchar last_name
        varchar khmer_name
        enum gender
        varchar specialization
        date hire_date
        text address
        text avatar_url
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }

    parents {
        bigint id PK
        bigint user_id FK,UK
        varchar first_name
        varchar last_name
        varchar khmer_name
        varchar occupation
        varchar phone
        text address
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }

    student_parents {
        bigint id PK
        bigint student_id FK
        bigint parent_id FK
        enum relationship
        tinyint is_primary
        tinyint receive_alerts
        datetime created_at
        datetime updated_at
    }

    academic_years {
        bigint id PK
        varchar name UK
        date start_date
        date end_date
        tinyint is_current
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }

    classes {
        bigint id PK
        bigint academic_year_id FK
        bigint homeroom_teacher_id FK
        varchar code
        varchar name
        varchar grade_level
        varchar section
        varchar room
        int capacity
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }

    subjects {
        bigint id PK
        varchar code UK
        varchar name
        varchar khmer_name
        decimal credits
        decimal max_score
        decimal pass_score
        text description
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }

    enrollments {
        bigint id PK
        bigint student_id FK
        bigint class_id FK
        bigint academic_year_id FK
        varchar roll_number
        enum status
        date enrolled_at
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }

    schedules {
        bigint id PK
        bigint class_id FK
        bigint subject_id FK
        bigint teacher_id FK
        tinyint day_of_week
        time start_time
        time end_time
        varchar room
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }

    attendances {
        bigint id PK
        bigint enrollment_id FK
        bigint schedule_id FK
        bigint marked_by FK
        date attendance_date
        enum status
        text note
        datetime created_at
        datetime updated_at
    }

    grades {
        bigint id PK
        bigint enrollment_id FK
        bigint subject_id FK
        bigint recorded_by FK
        enum term_code
        enum assessment_type
        varchar assessment_label
        decimal score
        decimal max_score
        decimal weight
        varchar letter_grade
        decimal gpa_point
        tinyint is_published
        tinyint is_locked
        text remark
        datetime created_at
        datetime updated_at
    }

    invoices {
        bigint id PK
        varchar invoice_number UK
        bigint student_id FK
        bigint academic_year_id FK
        bigint enrollment_id FK
        bigint created_by FK
        varchar title
        text description
        decimal subtotal
        decimal discount
        decimal total_amount
        decimal paid_amount
        enum currency
        enum status
        date issue_date
        date due_date
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }

    payments {
        bigint id PK
        varchar receipt_number UK
        bigint invoice_id FK
        bigint received_by FK
        decimal amount
        enum currency
        enum method
        enum status
        varchar reference_no
        datetime paid_at
        text void_reason
        datetime voided_at
        text note
        datetime created_at
        datetime updated_at
    }

    notifications {
        bigint id PK
        bigint recipient_user_id FK
        bigint sender_user_id FK
        enum type
        varchar title
        text body
        varchar reference_type
        bigint reference_id
        tinyint is_read
        datetime read_at
        datetime created_at
        datetime updated_at
    }

    users ||--o| students : "has student profile"
    users ||--o| teachers : "has teacher profile"
    users ||--o| parents : "has parent profile"
    users ||--o{ attendances : "marks"
    users ||--o{ invoices : "creates"
    users |o--o{ payments : "receives"
    users ||--o{ notifications : "receives"
    users |o--o{ notifications : "sends"

    students ||--o{ student_parents : "linked via"
    parents ||--o{ student_parents : "links to"

    academic_years ||--o{ classes : "contains"
    teachers |o--o{ classes : "homeroom of"

    students ||--o{ enrollments : "enrolls in"
    classes ||--o{ enrollments : "has"
    academic_years ||--o{ enrollments : "scoped to"

    classes ||--o{ schedules : "scheduled for"
    subjects ||--o{ schedules : "taught in"
    teachers ||--o{ schedules : "teaches"

    enrollments ||--o{ attendances : "tracks"
    schedules |o--o{ attendances : "for slot"

    enrollments ||--o{ grades : "earns"
    subjects ||--o{ grades : "graded in"
    teachers ||--o{ grades : "records"

    students ||--o{ invoices : "billed to"
    academic_years ||--o{ invoices : "for year"
    enrollments |o--o{ invoices : "references"
    invoices ||--o{ payments : "paid by"
```

---

## 3. MySQL 8 / MariaDB DDL Draft — 15 Core (MVP) Tables

> **Note:** Script ខាងក្រោមត្រូវបានរចនាសម្រាប់ **MySQL 8.0+ / MariaDB 10.6+** (`utf8mb4_unicode_ci`, `InnoDB`) និងជាមូលដ្ឋានសម្រាប់បង្កើត Laravel Migrations (`backend/database/migrations/`)។

```sql
-- ============================================================================
-- School Management System (SMS) — Core MVP Schema (15 Tables: D1 - D15)
-- Target DBMS: MySQL 8.0+ / MariaDB 10.6+ (InnoDB + utf8mb4_unicode_ci)
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- ----------------------------------------------------------------------------
-- D1: users — គណនីអ្នកប្រើប្រាស់ Authentication & Role-Based Access Control
-- ----------------------------------------------------------------------------
CREATE TABLE users (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username        VARCHAR(60)  NOT NULL,
    email           VARCHAR(160) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    full_name       VARCHAR(160) NOT NULL,
    phone           VARCHAR(30)  NULL,
    role            ENUM('ADMIN', 'TEACHER', 'STUDENT', 'PARENT') NOT NULL,
    status          ENUM('ACTIVE', 'INACTIVE', 'SUSPENDED') NOT NULL DEFAULT 'ACTIVE',
    remember_token  VARCHAR(100) NULL,
    last_login_at   DATETIME     NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME     NULL,
    active_flag     TINYINT(1)   GENERATED ALWAYS AS (CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username_active (username, active_flag),
    UNIQUE KEY uq_users_email_active (email, active_flag),
    INDEX idx_users_role_status (role, status, deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='D1: System accounts, credentials, RBAC role, and Laravel session remember token.';

-- ----------------------------------------------------------------------------
-- D2: students — ប្រវត្តិរូបសិស្ស
-- ----------------------------------------------------------------------------
CREATE TABLE students (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id          BIGINT UNSIGNED NOT NULL,
    student_code     VARCHAR(40)  NOT NULL,
    first_name       VARCHAR(80)  NOT NULL,
    last_name        VARCHAR(80)  NOT NULL,
    khmer_name       VARCHAR(160) NULL,
    gender           ENUM('MALE', 'FEMALE', 'OTHER') NOT NULL,
    date_of_birth    DATE         NOT NULL,
    admission_date   DATE         NOT NULL,
    address          TEXT         NULL,
    emergency_phone  VARCHAR(30)  NULL,
    avatar_url       TEXT         NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at       DATETIME     NULL,
    active_flag      TINYINT(1)   GENERATED ALWAYS AS (CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_students_user (user_id),
    UNIQUE KEY uq_students_code_active (student_code, active_flag),
    INDEX idx_students_name (last_name, first_name, deleted_at),
    CONSTRAINT fk_students_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='D2: Student master profiles linked 1-to-1 with a STUDENT user account.';

-- ----------------------------------------------------------------------------
-- D3: teachers — ប្រវត្តិរូបគ្រូបង្រៀន
-- ----------------------------------------------------------------------------
CREATE TABLE teachers (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id          BIGINT UNSIGNED NOT NULL,
    teacher_code     VARCHAR(40)  NOT NULL,
    first_name       VARCHAR(80)  NOT NULL,
    last_name        VARCHAR(80)  NOT NULL,
    khmer_name       VARCHAR(160) NULL,
    gender           ENUM('MALE', 'FEMALE', 'OTHER') NOT NULL,
    specialization   VARCHAR(120) NULL,
    hire_date        DATE         NOT NULL,
    address          TEXT         NULL,
    avatar_url       TEXT         NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at       DATETIME     NULL,
    active_flag      TINYINT(1)   GENERATED ALWAYS AS (CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_teachers_user (user_id),
    UNIQUE KEY uq_teachers_code_active (teacher_code, active_flag),
    INDEX idx_teachers_name (last_name, first_name, deleted_at),
    CONSTRAINT fk_teachers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='D3: Teacher master profiles linked 1-to-1 with a TEACHER user account.';

-- ----------------------------------------------------------------------------
-- D4: parents — ប្រវត្តិរូបអាណាព្យាបាល
-- ----------------------------------------------------------------------------
CREATE TABLE parents (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id          BIGINT UNSIGNED NOT NULL,
    first_name       VARCHAR(80)  NOT NULL,
    last_name        VARCHAR(80)  NOT NULL,
    khmer_name       VARCHAR(160) NULL,
    occupation       VARCHAR(120) NULL,
    phone            VARCHAR(30)  NOT NULL,
    address          TEXT         NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at       DATETIME     NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_parents_user (user_id),
    INDEX idx_parents_phone (phone, deleted_at),
    CONSTRAINT fk_parents_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='D4: Parent/guardian profiles linked 1-to-1 with a PARENT user account.';

-- ----------------------------------------------------------------------------
-- D5: student_parents — ទំនាក់ទំនង Many-to-Many រវាង សិស្ស និង អាណាព្យាបាល
-- ----------------------------------------------------------------------------
CREATE TABLE student_parents (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id       BIGINT UNSIGNED NOT NULL,
    parent_id        BIGINT UNSIGNED NOT NULL,
    relationship     ENUM('FATHER', 'MOTHER', 'GUARDIAN', 'OTHER') NOT NULL DEFAULT 'GUARDIAN',
    is_primary       TINYINT(1)      NOT NULL DEFAULT 0,
    receive_alerts   TINYINT(1)      NOT NULL DEFAULT 1,
    created_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_student_parent (student_id, parent_id),
    INDEX idx_student_parents_parent (parent_id),
    CONSTRAINT fk_sp_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_sp_parent  FOREIGN KEY (parent_id)  REFERENCES parents(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='D5: Maps parents/guardians to students for row-level access and alert routing.';

-- ----------------------------------------------------------------------------
-- D6: academic_years — ឆ្នាំសិក្សា (ឧ. 2026-2027)
-- ----------------------------------------------------------------------------
CREATE TABLE academic_years (
    id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name                 VARCHAR(60) NOT NULL,
    start_date           DATE        NOT NULL,
    end_date             DATE        NOT NULL,
    is_current           TINYINT(1)  NOT NULL DEFAULT 0,
    created_at           DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at           DATETIME    NULL,
    active_flag          TINYINT(1)  GENERATED ALWAYS AS (CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END) STORED,
    current_active_flag  TINYINT(1)  GENERATED ALWAYS AS (CASE WHEN is_current = 1 AND deleted_at IS NULL THEN 1 ELSE NULL END) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_academic_years_name_active (name, active_flag),
    UNIQUE KEY uq_academic_years_single_current (current_active_flag),
    CONSTRAINT chk_academic_year_dates CHECK (end_date > start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='D6: Academic year periods; only one active row can have is_current = 1.';

-- ----------------------------------------------------------------------------
-- D7: classes — ថ្នាក់រៀន / ក្រុមសិក្សា
-- ----------------------------------------------------------------------------
CREATE TABLE classes (
    id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    academic_year_id     BIGINT UNSIGNED NOT NULL,
    homeroom_teacher_id  BIGINT UNSIGNED NULL,
    code                 VARCHAR(40)  NOT NULL,
    name                 VARCHAR(120) NOT NULL,
    grade_level          VARCHAR(40)  NOT NULL,
    section              VARCHAR(20)  NULL,
    room                 VARCHAR(40)  NULL,
    capacity             INT UNSIGNED NOT NULL DEFAULT 40,
    created_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at           DATETIME     NULL,
    active_flag          TINYINT(1)   GENERATED ALWAYS AS (CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_classes_year_code (academic_year_id, code, active_flag),
    INDEX idx_classes_homeroom (homeroom_teacher_id, deleted_at),
    CONSTRAINT chk_class_capacity CHECK (capacity > 0),
    CONSTRAINT fk_classes_year     FOREIGN KEY (academic_year_id)    REFERENCES academic_years(id) ON DELETE RESTRICT,
    CONSTRAINT fk_classes_homeroom FOREIGN KEY (homeroom_teacher_id) REFERENCES teachers(id)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='D7: School classes/sections scoped to an academic year with optional homeroom teacher.';

-- ----------------------------------------------------------------------------
-- D8: subjects — មុខវិជ្ជាសិក្សា
-- ----------------------------------------------------------------------------
CREATE TABLE subjects (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code             VARCHAR(40)  NOT NULL,
    name             VARCHAR(120) NOT NULL,
    khmer_name       VARCHAR(160) NULL,
    credits          DECIMAL(4,1) NOT NULL DEFAULT 1.0,
    max_score        DECIMAL(6,2) NOT NULL DEFAULT 100.00,
    pass_score       DECIMAL(6,2) NOT NULL DEFAULT 50.00,
    description      TEXT         NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at       DATETIME     NULL,
    active_flag      TINYINT(1)   GENERATED ALWAYS AS (CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_subjects_code_active (code, active_flag),
    CONSTRAINT chk_subject_scores CHECK (
        credits >= 0 AND max_score > 0 AND pass_score >= 0 AND pass_score <= max_score
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='D8: Shared subject catalog (credits supports both K-12 weighting and University scaling).';

-- ----------------------------------------------------------------------------
-- D9: enrollments — ការចុះឈ្មោះសិស្សចូលថ្នាក់
-- ----------------------------------------------------------------------------
CREATE TABLE enrollments (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id        BIGINT UNSIGNED NOT NULL,
    class_id          BIGINT UNSIGNED NOT NULL,
    academic_year_id  BIGINT UNSIGNED NOT NULL,
    roll_number       VARCHAR(20) NULL,
    status            ENUM('ACTIVE', 'COMPLETED', 'TRANSFERRED', 'DROPPED') NOT NULL DEFAULT 'ACTIVE',
    enrolled_at       DATE        NOT NULL,
    created_at        DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at        DATETIME    NULL,
    active_flag       TINYINT(1)  GENERATED ALWAYS AS (CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_enrollments_student_class_year (student_id, class_id, academic_year_id, active_flag),
    INDEX idx_enrollments_class_status (class_id, status, deleted_at),
    INDEX idx_enrollments_student_year (student_id, academic_year_id, deleted_at),
    CONSTRAINT fk_enrollments_student FOREIGN KEY (student_id)       REFERENCES students(id)       ON DELETE RESTRICT,
    CONSTRAINT fk_enrollments_class   FOREIGN KEY (class_id)         REFERENCES classes(id)        ON DELETE RESTRICT,
    CONSTRAINT fk_enrollments_year    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='D9: Connects students to classes per academic year; anchor for attendance and grades.';

-- ----------------------------------------------------------------------------
-- D10: schedules — កាលវិភាគសិក្សាប្រចាំសប្តាហ៍ (Timetable)
-- ----------------------------------------------------------------------------
CREATE TABLE schedules (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    class_id         BIGINT UNSIGNED NOT NULL,
    subject_id       BIGINT UNSIGNED NOT NULL,
    teacher_id       BIGINT UNSIGNED NOT NULL,
    day_of_week      TINYINT UNSIGNED NOT NULL COMMENT '1 = Monday .. 7 = Sunday (ISO-8601)',
    start_time       TIME        NOT NULL,
    end_time         TIME        NOT NULL,
    room             VARCHAR(40) NULL,
    created_at       DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at       DATETIME    NULL,
    active_flag      TINYINT(1)  GENERATED ALWAYS AS (CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_schedules_class_exact_slot (class_id, day_of_week, start_time, end_time, active_flag),
    INDEX idx_schedules_teacher_day (teacher_id, day_of_week, start_time, deleted_at),
    INDEX idx_schedules_room_day    (room, day_of_week, start_time, deleted_at),
    CONSTRAINT chk_schedule_day   CHECK (day_of_week BETWEEN 1 AND 7),
    CONSTRAINT chk_schedule_times CHECK (end_time > start_time),
    CONSTRAINT fk_schedules_class   FOREIGN KEY (class_id)   REFERENCES classes(id)  ON DELETE RESTRICT,
    CONSTRAINT fk_schedules_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT,
    CONSTRAINT fk_schedules_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='D10: Weekly timetable slots. Service must also validate partial time-range overlap.';

-- ----------------------------------------------------------------------------
-- D11: attendances — កំណត់ត្រាវត្តមានសិស្ស
-- ----------------------------------------------------------------------------
CREATE TABLE attendances (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    enrollment_id      BIGINT UNSIGNED NOT NULL,
    schedule_id        BIGINT UNSIGNED NULL,
    marked_by          BIGINT UNSIGNED NOT NULL,
    attendance_date    DATE            NOT NULL,
    status             ENUM('PRESENT', 'ABSENT', 'LATE', 'EXCUSED') NOT NULL,
    note               TEXT            NULL,
    created_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- Ensures uniqueness even when schedule_id IS NULL (daily roll-call)
    schedule_slot_key  BIGINT UNSIGNED GENERATED ALWAYS AS (COALESCE(schedule_id, 0)) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_attendance_entry (enrollment_id, schedule_slot_key, attendance_date),
    INDEX idx_attendances_date_status   (attendance_date, status),
    INDEX idx_attendances_schedule_date (schedule_id, attendance_date),
    CONSTRAINT fk_attendances_enrollment FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE RESTRICT,
    CONSTRAINT fk_attendances_schedule   FOREIGN KEY (schedule_id)   REFERENCES schedules(id)   ON DELETE SET NULL,
    CONSTRAINT fk_attendances_marker     FOREIGN KEY (marked_by)     REFERENCES users(id)       ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='D11: Daily (schedule_id NULL) or per-period (schedule_id set) attendance records.';

-- ----------------------------------------------------------------------------
-- D12: grades — ពិន្ទុប្រឡង និងការវាយតម្លៃ
-- ----------------------------------------------------------------------------
CREATE TABLE grades (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    enrollment_id     BIGINT UNSIGNED NOT NULL,
    subject_id        BIGINT UNSIGNED NOT NULL,
    recorded_by       BIGINT UNSIGNED NOT NULL,
    term_code         ENUM('TERM_1', 'TERM_2', 'ANNUAL') NOT NULL,
    assessment_type   ENUM('QUIZ', 'ASSIGNMENT', 'MONTHLY', 'MIDTERM', 'FINAL') NOT NULL,
    assessment_label  VARCHAR(80)  NOT NULL DEFAULT '',
    score             DECIMAL(6,2) NOT NULL,
    max_score         DECIMAL(6,2) NOT NULL DEFAULT 100.00,
    weight            DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    letter_grade      VARCHAR(5)   NULL,
    gpa_point         DECIMAL(3,2) NULL,
    is_published      TINYINT(1)   NOT NULL DEFAULT 0,
    is_locked         TINYINT(1)   NOT NULL DEFAULT 0,
    remark            TEXT         NULL,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_grade_entry (enrollment_id, subject_id, term_code, assessment_type, assessment_label),
    INDEX idx_grades_enrollment_term (enrollment_id, term_code),
    INDEX idx_grades_subject_term    (subject_id, term_code, is_published),
    CONSTRAINT chk_grade_score  CHECK (score >= 0 AND max_score > 0 AND score <= max_score),
    CONSTRAINT chk_grade_weight CHECK (weight > 0 AND weight <= 100),
    CONSTRAINT chk_grade_gpa    CHECK (gpa_point IS NULL OR (gpa_point >= 0 AND gpa_point <= 4.00)),
    CONSTRAINT fk_grades_enrollment FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE RESTRICT,
    CONSTRAINT fk_grades_subject    FOREIGN KEY (subject_id)    REFERENCES subjects(id)    ON DELETE RESTRICT,
    CONSTRAINT fk_grades_recorder   FOREIGN KEY (recorded_by)   REFERENCES teachers(id)    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='D12: Assessment scores per enrolled student and subject; supports multiple monthly/quiz labels.';

-- ----------------------------------------------------------------------------
-- D13: invoices — វិក្កយបត្រថ្លៃសិក្សា
-- ----------------------------------------------------------------------------
CREATE TABLE invoices (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    invoice_number    VARCHAR(40)   NOT NULL,
    student_id        BIGINT UNSIGNED NOT NULL,
    academic_year_id  BIGINT UNSIGNED NOT NULL,
    enrollment_id     BIGINT UNSIGNED NULL,
    created_by        BIGINT UNSIGNED NOT NULL,
    title             VARCHAR(160)  NOT NULL,
    description       TEXT          NULL,
    subtotal          DECIMAL(12,2) NOT NULL,
    discount          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_amount      DECIMAL(12,2) NOT NULL,
    paid_amount       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    currency          ENUM('USD', 'KHR') NOT NULL DEFAULT 'USD',
    status            ENUM('DRAFT', 'UNPAID', 'PARTIAL', 'PAID', 'OVERDUE', 'CANCELLED') NOT NULL DEFAULT 'UNPAID',
    issue_date        DATE          NOT NULL,
    due_date          DATE          NOT NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at        DATETIME      NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_invoices_number (invoice_number),
    INDEX idx_invoices_student_status (student_id, status, deleted_at),
    INDEX idx_invoices_due_status     (due_date, status, deleted_at),
    CONSTRAINT chk_invoice_amounts CHECK (
        subtotal >= 0
        AND discount >= 0
        AND discount <= subtotal
        AND total_amount = subtotal - discount
        AND paid_amount >= 0
        AND paid_amount <= total_amount
    ),
    CONSTRAINT chk_invoice_dates CHECK (due_date >= issue_date),
    CONSTRAINT fk_invoices_student    FOREIGN KEY (student_id)       REFERENCES students(id)       ON DELETE RESTRICT,
    CONSTRAINT fk_invoices_year       FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE RESTRICT,
    CONSTRAINT fk_invoices_enrollment FOREIGN KEY (enrollment_id)    REFERENCES enrollments(id)    ON DELETE SET NULL,
    CONSTRAINT fk_invoices_creator    FOREIGN KEY (created_by)       REFERENCES users(id)          ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='D13: Tuition invoices; never hard-delete. Recalculate paid_amount & status inside DB::transaction.';

-- ----------------------------------------------------------------------------
-- D14: payments — ប្រវត្តិការបង់ប្រាក់
-- ----------------------------------------------------------------------------
CREATE TABLE payments (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    receipt_number   VARCHAR(40)   NOT NULL,
    invoice_id       BIGINT UNSIGNED NOT NULL,
    received_by      BIGINT UNSIGNED NULL,
    amount           DECIMAL(12,2) NOT NULL,
    currency         ENUM('USD', 'KHR') NOT NULL DEFAULT 'USD',
    method           ENUM('CASH', 'BANK_TRANSFER', 'KHQR', 'CARD', 'OTHER') NOT NULL,
    status           ENUM('COMPLETED', 'PENDING', 'VOIDED', 'REFUNDED') NOT NULL DEFAULT 'COMPLETED',
    reference_no     VARCHAR(100)  NULL,
    paid_at          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    void_reason      TEXT          NULL,
    voided_at        DATETIME      NULL,
    note             TEXT          NULL,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payments_receipt (receipt_number),
    INDEX idx_payments_invoice_status (invoice_id, status),
    INDEX idx_payments_paid_at        (paid_at DESC),
    CONSTRAINT chk_payment_amount CHECK (amount > 0),
    CONSTRAINT chk_payment_void   CHECK (
        (status IN ('VOIDED', 'REFUNDED') AND voided_at IS NOT NULL)
        OR (status IN ('COMPLETED', 'PENDING'))
    ),
    CONSTRAINT fk_payments_invoice  FOREIGN KEY (invoice_id)  REFERENCES invoices(id) ON DELETE RESTRICT,
    CONSTRAINT fk_payments_receiver FOREIGN KEY (received_by) REFERENCES users(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='D14: Immutable payment ledger for tuition invoices; use VOIDED/REFUNDED instead of DELETE.';

-- ----------------------------------------------------------------------------
-- D15: notifications — សារជូនដំណឹងក្នុងប្រព័ន្ធ (In-App Inbox)
-- ----------------------------------------------------------------------------
CREATE TABLE notifications (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    recipient_user_id  BIGINT UNSIGNED NOT NULL,
    sender_user_id     BIGINT UNSIGNED NULL,
    type               ENUM('ATTENDANCE', 'GRADE', 'INVOICE', 'PAYMENT', 'SCHEDULE', 'ANNOUNCEMENT', 'SYSTEM') NOT NULL,
    title              VARCHAR(180)    NOT NULL,
    body               TEXT            NOT NULL,
    reference_type     VARCHAR(40)     NULL COMMENT 'e.g., ATTENDANCE, GRADE, INVOICE, PAYMENT',
    reference_id       BIGINT UNSIGNED NULL,
    is_read            TINYINT(1)      NOT NULL DEFAULT 0,
    read_at            DATETIME        NULL,
    created_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_notifications_recipient_unread (recipient_user_id, is_read, created_at DESC),
    CONSTRAINT chk_notification_read CHECK (
        (is_read = 0 AND read_at IS NULL)
        OR (is_read = 1 AND read_at IS NOT NULL)
    ),
    CONSTRAINT fk_notifications_recipient FOREIGN KEY (recipient_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_sender    FOREIGN KEY (sender_user_id)    REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='D15: Per-recipient in-app notifications triggered by events or manual broadcasts.';
```

---

## 4. Reference Grading Scale (Default — Configurable in `config/sms.php`)

| Score % Range | Letter Grade | GPA Point | Khmer Label | Status |
| :---: | :---: | :---: | :--- | :---: |
| `90.00 – 100.00` | `A` | `4.00` | ល្អប្រសើរ | Pass |
| `80.00 – 89.99` | `B` | `3.50` | ល្អណាស់ | Pass |
| `70.00 – 79.99` | `C` | `3.00` | ល្អ | Pass |
| `60.00 – 69.99` | `D` | `2.50` | ល្អបង្គួរ | Pass |
| `50.00 – 59.99` | `E` | `2.00` | មធ្យម | Pass |
| `0.00 – 49.99` | `F` | `0.00` | ខ្សោយ / ធ្លាក់ | Fail |

> *(ចំណាំ៖ នេះជាគំរូ Cambodia K-12 MoEYS 6-tier `A–F`។ អាចប្តូរ `+/-` scale ឬ threshold តាមគោលការណ៍សាលាជាក់ស្តែងក្នុង `backend/config/sms.php`។)*

---

## 5. Phase 2 — 7 Extended Tables (Planned Roadmap)

តារាងទាំង 7 ខាងក្រោម **មិនទាន់បង្កើតក្នុង MVP ទេ** — រក្សាទុកសម្រាប់ Phase 2 ដោយមិនបំបែក schema ដើម៖

| # | Table Name | Purpose (Khmer / English) | Key Foreign Keys & Additions |
| :---: | :--- | :--- | :--- |
| 1 | `terms` | កំណត់ឆមាស/ត្រីមាសលម្អិត (start/end dates, active flag, grade lock date) ជំនួស enum `term_code` សម្រាប់ University scaling | `academic_year_id -> academic_years(id)` |
| 2 | `class_subjects` | ចាត់តាំងគ្រូ និងមុខវិជ្ជាតាមថ្នាក់ដាច់ពី timetable slots (គាំទ្រ co-teachers និង custom credit/weight តាមថ្នាក់) | `class_id -> classes(id)`, `subject_id -> subjects(id)`, `teacher_id -> teachers(id)` |
| 3 | `exams` | កាលវិភាគប្រឡងផ្លូវការ (exam name, date, time, room, max_score, weight template) ភ្ជាប់ទៅ `grades.exam_id` | `academic_year_id -> academic_years(id)`, `term_id -> terms(id)`, `subject_id -> subjects(id)` |
| 4 | `fee_structures` | តារាងតម្លៃសិក្សាតាមកម្រិតថ្នាក់/ឆ្នាំសិក្សា ដើម្បី auto-generate វិក្កយបត្រជាក្រុម (bulk billing) | `academic_year_id -> academic_years(id)`, `grade_level`, `amount`, `currency`, `billing_cycle` |
| 5 | `announcements` | ផ្ទាំងសេចក្តីជូនដំណឹងទូទាំងសាលា ឬតាមថ្នាក់ (pinned, attachment URL, target roles, expiry date) | `author_user_id -> users(id)`, `target_class_id -> classes(id)` |
| 6 | `device_tokens` | រក្សា FCM / APNs device tokens របស់ Flutter Mobile app និង Telegram chat ID សម្រាប់ push notifications ពិត | `user_id -> users(id)`, `platform`, `token`, `is_active` |
| 7 | `audit_logs` | កំណត់ត្រាសកម្មភាពរសើប (grade edit, payment void, role change, login anomaly) ជាមួយ `old_data` / `new_data` (`JSON`) | `actor_user_id -> users(id)`, `entity_type`, `entity_id`, `action`, `ip_address` |
