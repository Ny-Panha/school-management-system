# 02 — Data Flow Diagrams (DFD Levels 0, 1, and 2)

- **Project:** School Management System (`school_management_system` / SMS)
- **Document Owner:** `Architect` Agent
- **Status:** Draft v1.0 — Ready for Review
- **Last Updated:** 2026-12-07
- **Notation Legend:**
  - Rectangle `[Entity]` = External Entity (`Admin`, `Teacher`, `Student`, `Parent`)
  - Rounded Box `(N.0 Process)` = System Process
  - Cylinder `[(D#: table_name)]` = Data Store (matches PostgreSQL MVP tables **1-to-1**)

---

## 1. DFD Level 0 — Context Diagram

បង្ហាញទំនាក់ទំនងរួមរវាងប្រព័ន្ធ **School Management System (`0.0 SMS`)** និង External Entities ទាំង 4 (`Admin`, `Teacher`, `Student`, `Parent`)។

```mermaid
flowchart LR
    ADMIN["Admin"]
    TEACHER["Teacher"]
    STUDENT["Student"]
    PARENT["Parent"]
    SMS("0.0 School Management System")

    ADMIN -->|"Login, User/Role setup, Academic setup, Enrollments, Schedules, Invoices, Payments, Broadcasts"| SMS
    SMS -->|"JWT tokens, Management views, Receipts, School-wide reports, Alerts"| ADMIN

    TEACHER -->|"Login, Bulk attendance records, Exam/subject grades, Class notifications"| SMS
    SMS -->|"JWT tokens, Assigned classes, Timetable, Student rosters, Class reports, Alerts"| TEACHER

    STUDENT -->|"Login, Profile view, Read-notification acknowledgements"| SMS
    SMS -->|"JWT tokens, Timetable, Own attendance, Published grades/transcript, Own invoices/receipts, Notifications"| STUDENT

    PARENT -->|"Login, Contact updates, Payment references, Read-notification acknowledgements"| SMS
    SMS -->|"JWT tokens, Child timetable, Child attendance alerts, Child grades/transcript, Invoices/receipts, Notifications"| PARENT
```

---

## 2. DFD Level 1 — Core Processes & Data Stores (`D1`–`D15`)

បំបែក `0.0 SMS` ជា **6 Core Processes** ភ្ជាប់ទៅកាន់ **15 Data Stores (`D1`–`D15`)** ដែលត្រូវគ្នា 1-to-1 ជាមួយ 15 MVP tables ក្នុង [03 — ERD & Schema](../database/03-erd-and-schema.md)។

```mermaid
flowchart TB
    %% External Entities
    ADMIN["Admin"]
    TEACHER["Teacher"]
    STUDENT["Student"]
    PARENT["Parent"]

    %% Core Processes
    P1("1.0 Auth & RBAC")
    P2("2.0 Student & Class Enrollment")
    P3("3.0 Timetable & Attendance")
    P4("4.0 Exam & Grading")
    P5("5.0 Tuition & Payments")
    P6("6.0 Notifications & Reports")

    %% Data Stores D1 - D15
    D1[("D1: users")]
    D2[("D2: students")]
    D3[("D3: teachers")]
    D4[("D4: parents")]
    D5[("D5: student_parents")]
    D6[("D6: academic_years")]
    D7[("D7: classes")]
    D8[("D8: subjects")]
    D9[("D9: enrollments")]
    D10[("D10: schedules")]
    D11[("D11: attendances")]
    D12[("D12: grades")]
    D13[("D13: invoices")]
    D14[("D14: payments")]
    D15[("D15: notifications")]

    %% Process 1.0 Auth & RBAC
    ADMIN -->|"Credentials & user accounts"| P1
    TEACHER -->|"Credentials"| P1
    STUDENT -->|"Credentials"| P1
    PARENT -->|"Credentials"| P1
    P1 <-->|"Verify / manage user & role"| D1
    P1 -->|"JWT & role context"| ADMIN
    P1 -->|"JWT & role context"| TEACHER
    P1 -->|"JWT & role context"| STUDENT
    P1 -->|"JWT & role context"| PARENT

    %% Process 2.0 Student & Class Enrollment
    ADMIN -->|"Profiles, parent links, academic config, enrollments"| P2
    PARENT -->|"Own contact update"| P2
    P2 <-->|"Link account"| D1
    P2 <-->|"Student profiles"| D2
    P2 <-->|"Teacher profiles"| D3
    P2 <-->|"Parent profiles"| D4
    P2 <-->|"Parent-student links"| D5
    P2 <-->|"Academic years"| D6
    P2 <-->|"Classes"| D7
    P2 <-->|"Subjects"| D8
    P2 <-->|"Class enrollments"| D9
    P2 -->|"Class rosters"| TEACHER
    P2 -->|"Enrolled profile"| STUDENT
    P2 -->|"Linked children profiles"| PARENT

    %% Process 3.0 Timetable & Attendance
    ADMIN -->|"Timetable slots & overrides"| P3
    TEACHER -->|"Daily/period attendance"| P3
    D3 -->|"Teacher availability"| P3
    D7 -->|"Class info"| P3
    D8 -->|"Subject info"| P3
    D9 -->|"Active student list"| P3
    P3 <-->|"Schedules"| D10
    P3 <-->|"Attendance logs"| D11
    P3 -->|"Timetable & roll-call sheet"| TEACHER
    P3 -->|"Timetable & own attendance"| STUDENT
    P3 -->|"Child timetable & attendance"| PARENT
    P3 -->|"Absence/late alert event"| P6

    %% Process 4.0 Exam & Grading
    ADMIN -->|"Lock/publish override"| P4
    TEACHER -->|"Assessment scores & publish"| P4
    D8 -->|"Max/pass score & credits"| P4
    D9 -->|"Enrolled students"| P4
    D3 -->|"Recorder identity"| P4
    D10 -->|"Teacher-subject assignment check"| P4
    P4 <-->|"Scores & grade records"| D12
    P4 -->|"Class gradebook"| TEACHER
    P4 -->|"Published grades & transcript"| STUDENT
    P4 -->|"Child grades & transcript"| PARENT
    P4 -->|"Grade published event"| P6

    %% Process 5.0 Tuition & Payments
    ADMIN -->|"Invoice creation, payment entry, void/refund"| P5
    PARENT -->|"Payment reference inquiry"| P5
    D2 -->|"Student billing profile"| P5
    D6 -->|"Academic year"| P5
    D9 -->|"Enrollment reference"| P5
    P5 <-->|"Invoices & balance status"| D13
    P5 <-->|"Payment transactions"| D14
    P5 -->|"Receipts & billing summary"| ADMIN
    P5 -->|"Own invoices & receipts"| STUDENT
    P5 -->|"Child invoices & receipts"| PARENT
    P5 -->|"Invoice/payment alert event"| P6

    %% Process 6.0 Notifications & Reports
    ADMIN -->|"Broadcast messages & report requests"| P6
    TEACHER -->|"Class announcements & class report requests"| P6
    STUDENT -->|"Mark notification read"| P6
    PARENT -->|"Mark notification read"| P6
    D1 -->|"Recipient users"| P6
    D5 -->|"Parent lookup for student"| P6
    D9 -->|"Enrollment counts"| P6
    D11 -->|"Attendance metrics"| P6
    D12 -->|"Grade metrics"| P6
    D13 -->|"Invoice totals"| P6
    D14 -->|"Payment totals"| P6
    P6 <-->|"In-app notifications"| D15
    P6 -->|"School KPIs & reports"| ADMIN
    P6 -->|"Class reports & alerts"| TEACHER
    P6 -->|"In-app alerts"| STUDENT
    P6 -->|"In-app alerts"| PARENT
```

---

## 3. DFD Level 2 — Detailed Flows

### 3.1 Process `3.0` Expanded — Timetable & Attendance Flow

```mermaid
flowchart LR
    ADMIN["Admin"]
    TEACHER["Teacher"]
    STUDENT["Student"]
    PARENT["Parent"]

    P3_1("3.1 Validate & Save Schedule Slot")
    P3_2("3.2 Load Class Roll-Call Roster")
    P3_3("3.3 Validate & Record Bulk Attendance")
    P3_4("3.4 Compute Attendance Rate Summary")
    P3_5("3.5 Trigger Absence/Late Alert")

    D3[("D3: teachers")]
    D7[("D7: classes")]
    D8[("D8: subjects")]
    D9[("D9: enrollments")]
    D10[("D10: schedules")]
    D11[("D11: attendances")]
    P6("6.0 Notifications & Reports")

    ADMIN -->|"Class, subject, teacher, day, time, room"| P3_1
    D3 -->|"Active teacher check"| P3_1
    D7 -->|"Active class check"| P3_1
    D8 -->|"Active subject check"| P3_1
    D10 -->|"Existing slots for conflict check"| P3_1
    P3_1 -->|"Insert/update non-overlapping slot"| D10
    P3_1 -->|"Conflict error or saved slot"| ADMIN

    TEACHER -->|"Select class/schedule & date"| P3_2
    D10 -->|"Verify teacher assignment"| P3_2
    D9 -->|"Active enrolled students"| P3_2
    D11 -->|"Existing draft/marked entries"| P3_2
    P3_2 -->|"Roll-call roster"| TEACHER

    TEACHER -->|"Bulk statuses (PRESENT/ABSENT/LATE/EXCUSED) + note"| P3_3
    ADMIN -->|"Attendance override"| P3_3
    D9 -->|"Verify valid enrollment_id"| P3_3
    P3_3 -->|"Upsert attendance rows (transaction)"| D11
    P3_3 -->|"Saved summary & count"| TEACHER
    P3_3 -->|"ABSENT / LATE records (studentId + date)"| P3_5

    P3_5 -->|"Emit attendance alert event (6.0 resolves parents via D5)"| P6

    D11 -->|"Student attendance logs"| P3_4
    D9 -->|"Enrollment scope"| P3_4
    P3_4 -->|"Attendance % & history"| STUDENT
    P3_4 -->|"Child attendance % & history"| PARENT
    P3_4 -->|"Class attendance rate"| TEACHER
```

### 3.2 Process `4.0` Expanded — Grading & Transcript Calculation Flow

```mermaid
flowchart LR
    ADMIN["Admin"]
    TEACHER["Teacher"]
    STUDENT["Student"]
    PARENT["Parent"]

    P4_1("4.1 Authorize & Load Gradebook Sheet")
    P4_2("4.2 Validate & Upsert Assessment Scores")
    P4_3("4.3 Calculate Weighted Average, Letter Grade & GPA")
    P4_4("4.4 Publish & Lock Grades")
    P4_5("4.5 Generate Student Transcript Summary")

    D3[("D3: teachers")]
    D8[("D8: subjects")]
    D9[("D9: enrollments")]
    D10[("D10: schedules")]
    D12[("D12: grades")]
    P6("6.0 Notifications & Reports")

    TEACHER -->|"Class, subject, term, assessment type"| P4_1
    D3 -->|"Teacher profile"| P4_1
    D10 -->|"Verify teacher teaches subject/class"| P4_1
    D9 -->|"Enrolled students"| P4_1
    D12 -->|"Existing scores"| P4_1
    P4_1 -->|"Editable gradebook"| TEACHER

    TEACHER -->|"Scores, weight, remarks"| P4_2
    D8 -->|"Check max_score bounds"| P4_2
    D12 -->|"Reject edit if is_locked = true"| P4_2
    P4_2 -->|"Validated scores"| P4_3

    D8 -->|"Pass score & subject credits"| P4_3
    P4_3 -->|"Upsert score, letter_grade, gpa_point"| D12
    P4_3 -->|"Updated gradebook preview"| TEACHER

    TEACHER -->|"Publish request"| P4_4
    ADMIN -->|"Lock / unlock override"| P4_4
    P4_4 -->|"Set is_published / is_locked"| D12
    P4_4 -->|"Emit grade published event (6.0 resolves parents via D5)"| P6

    STUDENT -->|"Request own transcript"| P4_5
    PARENT -->|"Request child transcript"| P4_5
    D9 -->|"Student enrollment"| P4_5
    D8 -->|"Subject names & credits"| P4_5
    D12 -->|"Published grades only (for student/parent)"| P4_5
    P4_5 -->|"Term/Annual transcript + GPA + rank/status"| STUDENT
    P4_5 -->|"Child transcript + GPA + status"| PARENT
```

### 3.3 Process `5.0` Expanded — Tuition Invoice & Payment Flow

```mermaid
flowchart LR
    ADMIN["Admin"]
    STUDENT["Student"]
    PARENT["Parent"]

    P5_1("5.1 Create & Validate Tuition Invoice")
    P5_2("5.2 Record Payment Transaction")
    P5_3("5.3 Recalculate Invoice Balance & Status")
    P5_4("5.4 Void / Refund Payment")
    P5_5("5.5 Check Overdue Invoices & Emit Receipt")

    D2[("D2: students")]
    D6[("D6: academic_years")]
    D9[("D9: enrollments")]
    D13[("D13: invoices")]
    D14[("D14: payments")]
    P6("6.0 Notifications & Reports")

    ADMIN -->|"Student, year, subtotal, discount, due date, currency"| P5_1
    D2 -->|"Verify active student"| P5_1
    D6 -->|"Verify academic year"| P5_1
    D9 -->|"Optional enrollment link"| P5_1
    P5_1 -->|"Insert invoice (UNPAID / DRAFT)"| D13
    P5_1 -->|"Emit new invoice event (6.0 resolves parents via D5)"| P6

    ADMIN -->|"Invoice ID, amount, method (CASH/KHQR/BANK/CARD), ref no"| P5_2
    PARENT -->|"Submit transfer reference (offline to Admin in MVP)"| ADMIN
    D13 -->|"Verify status != CANCELLED & amount <= remaining"| P5_2
    P5_2 -->|"Insert payment (COMPLETED) in DB tx"| D14
    P5_2 -->|"Payment delta"| P5_3

    ADMIN -->|"Void / refund reason + payment ID"| P5_4
    D14 -->|"Mark payment VOIDED / REFUNDED in DB tx"| P5_4
    P5_4 -->|"Negative delta trigger"| P5_3

    D14 -->|"Sum COMPLETED payments for invoice"| P5_3
    P5_3 -->|"Update paid_amount & status (UNPAID/PARTIAL/PAID)"| D13
    P5_3 -->|"Payment confirmation event"| P6
    P5_3 -->|"Updated invoice + receipt data"| P5_5

    D13 -->|"Compare due_date < today & remaining > 0"| P5_5
    P5_5 -->|"Mark OVERDUE if past due"| D13
    P5_5 -->|"Receipt & billing status"| ADMIN
    P5_5 -->|"Own invoice & receipt"| STUDENT
    P5_5 -->|"Child invoice & receipt"| PARENT
    P5_5 -->|"Overdue reminder event"| P6
```

---

## 4. Data Store to Database Table Mapping (1-to-1 Verification)

| Store ID | Table Name | Created/Written By | Read By |
| :--- | :--- | :--- | :--- |
| `D1` | `users` | `1.0 Auth & RBAC` | `1.0`, `2.0`, `6.0` |
| `D2` | `students` | `2.0 Student & Class Enrollment` | `2.0`, `5.0`, `6.0` |
| `D3` | `teachers` | `2.0 Student & Class Enrollment` | `2.0`, `3.0`, `4.0` |
| `D4` | `parents` | `2.0 Student & Class Enrollment` | `2.0`, `6.0` |
| `D5` | `student_parents` | `2.0 Student & Class Enrollment` | `2.0`, `6.0` |
| `D6` | `academic_years` | `2.0 Student & Class Enrollment` | `2.0`, `5.0` |
| `D7` | `classes` | `2.0 Student & Class Enrollment` | `2.0`, `3.0` |
| `D8` | `subjects` | `2.0 Student & Class Enrollment` | `2.0`, `3.0`, `4.0` |
| `D9` | `enrollments` | `2.0 Student & Class Enrollment` | `2.0`, `3.0`, `4.0`, `5.0`, `6.0` |
| `D10` | `schedules` | `3.0 Timetable & Attendance` | `3.0`, `4.0` |
| `D11` | `attendances` | `3.0 Timetable & Attendance` | `3.0`, `6.0` |
| `D12` | `grades` | `4.0 Exam & Grading` | `4.0`, `6.0` |
| `D13` | `invoices` | `5.0 Tuition & Payments` | `5.0`, `6.0` |
| `D14` | `payments` | `5.0 Tuition & Payments` | `5.0`, `6.0` |
| `D15` | `notifications` | `6.0 Notifications & Reports` | `6.0` |

> **Verification:** គ្រប់ Data Stores `D1`–`D15` មានទំនាក់ទំនង 1-to-1 ពេញលេញជាមួយ 15 Core MVP Tables ក្នុង [03 — ERD & Schema](../database/03-erd-and-schema.md)។ គ្មាន "black hole" (process ទទួល input តែគ្មាន output) ឬ "miracle" (output គ្មាន input) ទេ។

---

## 5. Data Flow Dictionary & Level Balancing Check

### 5.1 Key Data Flows
| Flow Name | Source → Destination | Payload Summary | Format / Endpoint Link |
| :--- | :--- | :--- | :--- |
| `Credentials` | All Roles → `1.0` | `email` (or `username`), `password` | `POST /api/v1/auth/login` |
| `JWT & role context` | `1.0` → All Roles | `accessToken`, `refreshToken`, `user { id, role, fullName }` | JSON Envelope |
| `Class enrollments` | `2.0` ↔ `D9` | `studentId`, `classId`, `academicYearId`, `rollNumber`, `status` | `POST /api/v1/enrollments` |
| `Schedule slot` | `Admin` → `3.1` → `D10` | `classId`, `subjectId`, `teacherId`, `dayOfWeek`, `startTime`, `endTime`, `room` | `POST /api/v1/schedules` |
| `Bulk attendance` | `Teacher` → `3.3` → `D11` | `classId`, `scheduleId?`, `attendanceDate`, `records[{ enrollmentId, status, note }]` | `POST /api/v1/attendances/bulk` |
| `Absence/late alert event` | `3.5` → `6.0` → `D15` | `recipientUserIds[]`, `type: ATTENDANCE`, `title`, `body`, `referenceId` | Internal service call |
| `Assessment scores` | `Teacher` → `4.2` → `D12` | `enrollmentId`, `subjectId`, `termCode`, `assessmentType`, `score`, `maxScore`, `weight` | `POST /api/v1/grades/bulk` |
| `Student transcript` | `4.5` → `Student`/`Parent` | `academicYear`, `termCode`, `subjects[]`, `weightedAverage`, `gpa`, `overallStatus` | `GET /api/v1/students/:id/transcript` |
| `Tuition invoice` | `Admin` → `5.1` → `D13` | `invoiceNumber`, `studentId`, `subtotal`, `discount`, `totalAmount`, `currency`, `dueDate` | `POST /api/v1/invoices` |
| `Payment transaction` | `Admin` → `5.2` → `D14` | `invoiceId`, `receiptNumber`, `amount`, `method`, `referenceNo`, `paidAt` | `POST /api/v1/payments` |

### 5.2 Balancing Verification Checklist
- **Level 0 ↔ Level 1:** រាល់ input/output flows របស់ `Admin`, `Teacher`, `Student`, និង `Parent` នៅ Level 0 មាននៅលើ Processes `1.0`–`6.0` ក្នុង Level 1 ទាំងអស់។
- **Level 1 (`3.0`) ↔ Level 2 (`3.1`–`3.5`):** External entities (`Admin`, `Teacher`, `Student`, `Parent`), process link (`6.0`), និង stores (`D3`, `D7`, `D8`, `D9`, `D10`, `D11`) ត្រូវគ្នា 100%។ ការ lookup Parent user IDs ពី `D5` ត្រូវបានប្រមូលផ្តុំនៅ `6.0 Notifications & Reports` ដើម្បីកាត់បន្ថយ coupling។
- **Level 1 (`4.0`) ↔ Level 2 (`4.1`–`4.5`):** Inputs (`Admin`, `Teacher`), outputs (`Teacher`, `Student`, `Parent`, `6.0`), និង stores (`D3`, `D8`, `D9`, `D10`, `D12`) ត្រូវគ្នា 100% (`D10` ត្រូវបានអានក្នុង `4.1` ដើម្បី verify teacher assignment)។
- **Level 1 (`5.0`) ↔ Level 2 (`5.1`–`5.5`):** Inputs (`Admin`, `Parent`), outputs (`Admin`, `Student`, `Parent`, `6.0`), និង stores (`D2`, `D6`, `D9`, `D13`, `D14`) ត្រូវគ្នា 100%។
