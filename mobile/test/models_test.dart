import 'package:flutter_test/flutter_test.dart';
import 'package:sms_mobile/core/khmer_enums.dart';
import 'package:sms_mobile/models/academics.dart';
import 'package:sms_mobile/models/admin_dashboard.dart';
import 'package:sms_mobile/models/attendance.dart';
import 'package:sms_mobile/models/grade.dart';
import 'package:sms_mobile/models/invoice.dart';
import 'package:sms_mobile/models/notification.dart';
import 'package:sms_mobile/models/schedule.dart';
import 'package:sms_mobile/models/user.dart';

void main() {
  group('Model JSON Parsing', () {
    test('parses Parent AuthUser with linked children', () {
      final user = AuthUser.fromJson({
        'id': 4,
        'username': 'parent1',
        'email': 'parent@sms.local',
        'fullName': 'Vannak Sok',
        'role': 'PARENT',
        'status': 'ACTIVE',
        'profile': {
          'id': 1,
          'children': [
            {
              'id': 10,
              'studentCode': 'STU-2026-001',
              'firstName': 'Dara',
              'lastName': 'Sok',
              'khmerName': 'សុខ ដារ៉ា',
              'relationship': 'FATHER',
              'isPrimary': true,
              'receiveAlerts': true,
            },
          ],
        },
      });

      expect(user.role, UserRole.parent);
      expect(user.children, hasLength(1));
      expect(user.children.first.id, 10);
      expect(user.children.first.displayName, 'សុខ ដារ៉ា');
    });

    test('parses ScheduleModel, AttendanceSummary, Transcript, Invoice & Notification', () {
      final schedule = ScheduleModel.fromJson({
        'id': 1,
        'classId': 2,
        'subjectId': 3,
        'teacherId': 4,
        'dayOfWeek': 1,
        'startTime': '07:30',
        'endTime': '09:00',
        'room': 'B-201',
        'class': {'id': 2, 'code': '12A', 'name': 'ថ្នាក់ទី ១២ A'},
        'subject': {'id': 3, 'code': 'MATH-12', 'name': 'Mathematics', 'khmerName': 'គណិតវិទ្យា'},
        'teacher': {'id': 4, 'khmerName': 'ចាន់ សុខា'},
      });
      expect(schedule.subjectName, 'គណិតវិទ្យា');
      expect(schedule.dayLabelKm, 'ច័ន្ទ');

      final summary = AttendanceSummaryModel.fromJson({
        'studentId': 10,
        'total': 10,
        'present': 8,
        'absent': 1,
        'late': 1,
        'excused': 0,
        'ratePercent': 90.0,
      });
      expect(summary.ratePercent, 90.0);

      final transcript = TranscriptModel.fromJson({
        'studentId': 10,
        'academicYearId': 1,
        'class': {'id': 2, 'code': '12A', 'name': 'ថ្នាក់ទី ១២ A'},
        'subjects': [
          {
            'subjectId': 3,
            'code': 'MATH-12',
            'name': 'Mathematics',
            'khmerName': 'គណិតវិទ្យា',
            'credits': 2.0,
            'weightedAverage': 84.0,
            'letterGrade': 'B',
            'gpaPoint': 3.0,
            'labelKm': 'ល្អ',
            'passed': true,
            'assessments': [],
          },
        ],
        'overallWeightedAverage': 84.0,
        'gpa': 3.0,
        'letterGrade': 'B',
        'labelKm': 'ល្អ',
        'passed': true,
      });
      expect(transcript.subjects.first.displayName, 'គណិតវិទ្យា');
      expect(transcript.overallWeightedAverage, 84.0);

      final invoice = InvoiceModel.fromJson({
        'id': 5,
        'invoiceNumber': 'INV-20261207-ABC123',
        'studentId': 10,
        'title': 'ថ្លៃសិក្សាឆមាសទី ១',
        'subtotal': 500,
        'discount': 50,
        'totalAmount': 450,
        'paidAmount': 200,
        'remainingAmount': 250,
        'currency': 'USD',
        'status': 'PARTIAL',
        'dueDate': '2026-10-31',
        'payments': [],
      });
      expect(invoice.status, InvoiceStatus.partial);
      expect(invoice.remainingAmount, 250);

      final notif = NotificationModel.fromJson({
        'id': 9,
        'recipientUserId': 4,
        'type': 'ATTENDANCE',
        'title': 'ជូនដំណឹងវត្តមាន',
        'body': 'សិស្ស សុខ ដារ៉ា អវត្តមាន',
        'isRead': false,
        'createdAt': '2026-12-07T08:00:00Z',
      });
      expect(notif.type, NotificationType.attendance);
      expect(notif.isRead, isFalse);
    });

    test('parses AdminDashboardModel, ExamSessionModel & AssignmentModel', () {
      final dash = AdminDashboardModel.fromJson({
        'academicYear': {'id': 1, 'name': '2026-2027'},
        'counts': {
          'students': 25,
          'teachers': 5,
          'parents': 20,
          'classes': 3,
          'subjects': 6,
          'enrollments': 24,
          'unreadNotifications': 2,
        },
        'attendanceToday': {
          'date': '2026-12-07',
          'present': 20,
          'absent': 2,
          'late': 2,
          'excused': 1,
          'total': 25,
          'ratePercent': 88.0,
        },
        'tuition': {
          'currency': 'USD',
          'unpaidCount': 3,
          'partialCount': 2,
          'paidCount': 10,
          'overdueCount': 1,
          'totalInvoiced': 5000.0,
          'totalCollected': 3500.0,
          'outstandingBalance': 1500.0,
          'collectionRatePercent': 70.0,
        },
        'recentEnrollments': [],
        'recentPayments': [],
      });

      expect(dash.academicYear?.name, '2026-2027');
      expect(dash.studentsCount, 25);
      expect(dash.attendanceToday.ratePercent, 88.0);
      expect(dash.tuition.outstandingBalance, 1500.0);

      final exam = ExamSessionModel.fromJson({
        'id': 1,
        'title': 'ប្រឡងឆមាសទី ១',
        'examDate': '2026-12-20',
        'startTime': '08:00',
        'endTime': '10:00',
        'room': 'B-201',
        'subject': {'khmerName': 'គណិតវិទ្យា'},
      });
      expect(exam.subjectName, 'គណិតវិទ្យា');

      final asg = AssignmentModel.fromJson({
        'id': 2,
        'title': 'លំហាត់ជំពូក ១',
        'status': 'PUBLISHED',
        'mySubmission': null,
      });
      expect(asg.isSubmitted, isFalse);
    });

    test('parses Student currentClass & Parent contact fields on AuthUser', () {
      final student = AuthUser.fromJson({
        'id': 8,
        'username': 'student1',
        'email': 'student@sms.local',
        'fullName': 'Dara Sok',
        'role': 'STUDENT',
        'status': 'ACTIVE',
        'profile': {
          'id': 12,
          'studentCode': 'STU-2026-099',
          'currentClass': {
            'id': 3,
            'code': '10A',
            'name': 'ថ្នាក់ទី ១០ A',
            'room': 'B-201',
            'rollNumber': '07',
            'homeroomTeacherName': 'ចាន់ សុខា',
            'homeroomTeacherPhone': '012345678',
          },
        },
      });

      expect(student.profileCode, 'STU-2026-099');
      expect(student.currentClass?.code, '10A');
      expect(student.currentClass?.homeroomTeacherName, 'ចាន់ សុខា');
      expect(student.currentClass?.rollNumber, '07');

      final parent = AuthUser.fromJson({
        'id': 9,
        'username': 'parent2',
        'email': 'parent2@sms.local',
        'fullName': 'Vannak Sok',
        'role': 'PARENT',
        'status': 'ACTIVE',
        'profile': {
          'id': 5,
          'phone': '099888777',
          'occupation': 'អាជីវករ',
          'address': 'បាត់ដំបង',
          'children': [],
        },
      });

      expect(parent.parentId, 5);
      expect(parent.phone, '099888777');
      expect(parent.occupation, 'អាជីវករ');
      expect(parent.address, 'បាត់ដំបង');
    });
  });
}
