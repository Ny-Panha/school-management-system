import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:sms_mobile/core/api_client.dart';
import 'package:sms_mobile/core/khmer_enums.dart';
import 'package:sms_mobile/models/attendance.dart';
import 'package:sms_mobile/models/grade.dart';
import 'package:sms_mobile/models/invoice.dart';
import 'package:sms_mobile/models/notification.dart';
import 'package:sms_mobile/models/schedule.dart';
import 'package:sms_mobile/models/user.dart';

class _MemoryTokenStore implements TokenStore {
  String? _token;

  @override
  Future<void> clearToken() async => _token = null;

  @override
  Future<String?> readToken() async => _token;

  @override
  Future<void> saveToken(String token) async => _token = token;
}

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
  });

  group('ApiClient Envelope & 401 Session Clear', () {
    test('attaches Bearer token and clears session on HTTP 401', () async {
      final tokenStore = _MemoryTokenStore();
      await tokenStore.saveToken('secret-token-123');
      var unauthorizedCalled = false;
      String? seenAuthHeader;

      final mockHttp = MockClient((request) async {
        seenAuthHeader = request.headers['Authorization'];
        return http.Response.bytes(
          utf8.encode(
            jsonEncode({
              'success': false,
              'error': {
                'code': 'UNAUTHORIZED',
                'message': 'សម័យចូលប្រើផុតកំណត់',
              },
            }),
          ),
          401,
          headers: {'content-type': 'application/json; charset=utf-8'},
        );
      });

      final client = ApiClient(
        baseUrl: 'http://127.0.0.1:8000/api/v1',
        httpClient: mockHttp,
        tokenStore: tokenStore,
        onUnauthorized: () async => unauthorizedCalled = true,
      );

      await expectLater(
        () => client.get('/auth/me'),
        throwsA(
          isA<ApiException>()
              .having((e) => e.statusCode, 'statusCode', 401)
              .having((e) => e.message, 'message', 'សម័យចូលប្រើផុតកំណត់'),
        ),
      );

      expect(seenAuthHeader, 'Bearer secret-token-123');
      expect(unauthorizedCalled, isTrue);
      expect(await tokenStore.readToken(), isNull);
    });

    test('decodes Khmer UTF-8 JSON even when charset=utf-8 is omitted', () async {
      final tokenStore = _MemoryTokenStore();
      final mockHttp = MockClient((_) async {
        return http.Response.bytes(
          utf8.encode(
            jsonEncode({
              'success': true,
              'message': 'ប្រតិបត្តិការជោគជ័យ',
              'data': {'khmerName': 'សុខ ដារ៉ា'},
            }),
          ),
          200,
          headers: {'content-type': 'application/json'},
        );
      });

      final client = ApiClient(
        baseUrl: 'http://127.0.0.1:8000/api/v1',
        httpClient: mockHttp,
        tokenStore: tokenStore,
      );

      final res = await client.get('/auth/me');
      expect(res['message'], 'ប្រតិបត្តិការជោគជ័យ');
      expect((res['data'] as Map<String, dynamic>)['khmerName'], 'សុខ ដារ៉ា');
    });
  });
}
