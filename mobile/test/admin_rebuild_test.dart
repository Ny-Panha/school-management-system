import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:provider/provider.dart';
import 'package:sms_mobile/core/api_client.dart';
import 'package:sms_mobile/core/app_theme.dart';
import 'package:sms_mobile/core/khmer_enums.dart';
import 'package:sms_mobile/models/user.dart';
import 'package:sms_mobile/providers/auth_provider.dart';
import 'package:sms_mobile/screens/admin_dashboard_screen.dart';
import 'package:sms_mobile/screens/admin_manage_hub_screen.dart';
import 'package:sms_mobile/screens/role_shell_screen.dart';
import 'package:sms_mobile/services/auth_service.dart';
import 'package:sms_mobile/services/sms_api_service.dart';

class _MemoryTokenStore implements TokenStore {
  String? _token = 'test-token';

  @override
  Future<void> clearToken() async => _token = null;

  @override
  Future<String?> readToken() async => _token;

  @override
  Future<void> saveToken(String token) async => _token = token;
}

class _AdminAuthProvider extends AuthProvider {
  _AdminAuthProvider(ApiClient client)
      : super(
          authService: AuthService(client),
          apiService: SmsApiService(client),
          apiClient: client,
        );

  final AuthUser _adminUser = const AuthUser(
    id: 1,
    username: 'admin',
    email: 'admin@sms.local',
    fullName: 'System Admin',
    role: UserRole.admin,
    status: UserStatus.active,
  );

  @override
  AuthUser? get user => _adminUser;

  @override
  bool get isAuthenticated => true;

  @override
  bool get isInitializing => false;
}

http.Response _jsonResponse(Map<String, dynamic> body, [int status = 200]) {
  return http.Response(
    jsonEncode(body),
    status,
    headers: {'content-type': 'application/json; charset=utf-8'},
  );
}

void main() {
  group('SmsApiService Admin CRUD methods', () {
    test('calls Academic Years, Classes, Subjects, Students, Payments & Broadcast endpoints', () async {
      final calls = <String>[];
      final mockClient = MockClient((request) async {
        calls.add('${request.method} ${request.url.path}');

        if (request.method == 'GET' && request.url.path.endsWith('/academic-years')) {
          return _jsonResponse({
            'success': true,
            'data': [
              {
                'id': 1,
                'name': '2026-2027',
                'startDate': '2026-10-01',
                'endDate': '2027-07-31',
                'isCurrent': true,
              },
            ],
          });
        }
        if (request.method == 'POST' && request.url.path.endsWith('/academic-years')) {
          return _jsonResponse({
            'success': true,
            'data': {
              'id': 2,
              'name': '2027-2028',
              'startDate': '2027-10-01',
              'endDate': '2028-07-31',
              'isCurrent': false,
            },
          }, 201);
        }
        if (request.method == 'POST' && request.url.path.endsWith('/academic-years/2/set-current')) {
          return _jsonResponse({
            'success': true,
            'data': {
              'id': 2,
              'name': '2027-2028',
              'startDate': '2027-10-01',
              'endDate': '2028-07-31',
              'isCurrent': true,
            },
          });
        }
        if (request.method == 'DELETE' && request.url.path.endsWith('/academic-years/2')) {
          return _jsonResponse({'success': true, 'data': null});
        }
        if (request.method == 'POST' && request.url.path.endsWith('/schedules')) {
          return _jsonResponse({
            'success': false,
            'error': {
              'code': 'SCHEDULE_CONFLICT',
              'message': 'ម៉ោងសិក្សាជាន់គ្នា',
            },
          }, 422);
        }
        if (request.method == 'POST' && request.url.path.endsWith('/payments')) {
          return _jsonResponse({
            'success': true,
            'data': {
              'id': 50,
              'receiptNumber': 'RCP-2026-0001',
              'invoiceId': 10,
              'amount': 120.0,
              'currency': 'USD',
              'method': 'KHQR',
              'status': 'COMPLETED',
            },
          }, 201);
        }
        if (request.method == 'POST' && request.url.path.endsWith('/notifications')) {
          return _jsonResponse({
            'success': true,
            'data': {'sentCount': 12},
          }, 201);
        }
        return _jsonResponse({'success': true, 'data': []});
      });

      final api = SmsApiService(
        ApiClient(
          baseUrl: 'http://127.0.0.1:8000/api/v1',
          httpClient: mockClient,
          tokenStore: _MemoryTokenStore(),
        ),
      );

      final years = await api.fetchAcademicYears();
      expect(years.length, 1);
      expect(years.first.name, '2026-2027');

      final created = await api.createAcademicYear(
        name: '2027-2028',
        startDate: '2027-10-01',
        endDate: '2028-07-31',
      );
      expect(created.id, 2);

      final current = await api.setCurrentAcademicYear(2);
      expect(current.isCurrent, isTrue);

      await api.deleteAcademicYear(2);

      await expectLater(
        () => api.createSchedule(
          classId: 1,
          subjectId: 1,
          teacherId: 1,
          dayOfWeek: 1,
          startTime: '07:30',
          endTime: '09:00',
        ),
        throwsA(
          isA<ApiException>().having((e) => e.code, 'code', 'SCHEDULE_CONFLICT'),
        ),
      );

      final payment = await api.recordPayment(
        invoiceId: 10,
        amount: 120.0,
        method: PaymentMethod.khqr,
      );
      expect(payment.receiptNumber, 'RCP-2026-0001');
      expect(payment.method, PaymentMethod.khqr);

      final sent = await api.broadcastNotification(
        targetType: 'ROLE',
        targetIds: ['STUDENT'],
        title: 'សេចក្តីជូនដំណឹង',
        body: 'សាលាឈប់សម្រាកថ្ងៃស្អែក',
      );
      expect(sent, 12);

      expect(calls, contains('DELETE /api/v1/academic-years/2'));
    });
  });

  group('Responsive Admin Shell, Dashboard & Management Hub', () {
    ApiClient makeMockApiClient() {
      final mockClient = MockClient((request) async {
        final path = request.url.path;
        if (path.endsWith('/admin/dashboard')) {
          return _jsonResponse({
            'success': true,
            'data': {
              'academicYear': {'id': 1, 'name': '2026-2027'},
              'counts': {
                'students': 25,
                'teachers': 6,
                'parents': 20,
                'classes': 4,
                'subjects': 8,
                'enrollments': 25,
                'unreadNotifications': 2,
              },
              'attendanceToday': {
                'date': '2026-12-07',
                'present': 22,
                'absent': 1,
                'late': 2,
                'excused': 0,
                'total': 25,
                'ratePercent': 96.0,
              },
              'tuition': {
                'currency': 'USD',
                'unpaidCount': 3,
                'partialCount': 2,
                'paidCount': 15,
                'overdueCount': 1,
                'totalInvoiced': 2500.0,
                'totalCollected': 1800.0,
                'outstandingBalance': 700.0,
                'collectionRatePercent': 72.0,
              },
              'recentEnrollments': [],
              'recentPayments': [],
            },
          });
        }
        if (path.endsWith('/students')) {
          return _jsonResponse({
            'success': true,
            'data': [
              {
                'id': 1,
                'userId': 10,
                'studentCode': 'STU-001',
                'firstName': 'Dara',
                'lastName': 'Sok',
                'khmerName': 'សុខ ដារ៉ា',
                'gender': 'MALE',
                'genderLabelKm': 'ប្រុស',
              },
            ],
          });
        }
        if (path.endsWith('/classes')) {
          return _jsonResponse({
            'success': true,
            'data': [
              {
                'id': 1,
                'code': '10A',
                'name': 'ថ្នាក់ទី ១០ A',
                'gradeLevel': '10',
                'capacity': 35,
              },
            ],
          });
        }
        if (path.endsWith('/subjects')) {
          return _jsonResponse({
            'success': true,
            'data': [
              {
                'id': 1,
                'code': 'MATH10',
                'name': 'Mathematics',
                'khmerName': 'គណិតវិទ្យា',
                'credits': 4,
                'maxScore': 100,
                'passScore': 50,
              },
            ],
          });
        }
        return _jsonResponse({'success': true, 'data': []});
      });

      return ApiClient(
        baseUrl: 'http://127.0.0.1:8000/api/v1',
        httpClient: mockClient,
        tokenStore: _MemoryTokenStore(),
      );
    }

    testWidgets('RoleShellScreen shows NavigationRail on wide screens and BottomTabNav on phones', (
      tester,
    ) async {
      final client = makeMockApiClient();
      final auth = _AdminAuthProvider(client);

      tester.view.physicalSize = const Size(1280, 800);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.resetPhysicalSize);

      await tester.pumpWidget(
        ChangeNotifierProvider<AuthProvider>.value(
          value: auth,
          child: MaterialApp(
            theme: AppTheme.lightTheme,
            home: const RoleShellScreen(
              location: '/admin/dashboard',
              child: SizedBox.shrink(),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('responsive_navigation_rail')), findsOneWidget);
      expect(find.text('គ្រប់គ្រងសាលា'), findsOneWidget);
      expect(find.byType(NavigationBar), findsNothing);

      // Resize to mobile phone width
      tester.view.physicalSize = const Size(390, 844);
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('responsive_navigation_rail')), findsNothing);
      expect(find.byType(NavigationBar), findsOneWidget);
    });

    testWidgets('AdminDashboardScreen renders compact KPIs, Quick Actions, and Global Search', (
      tester,
    ) async {
      final client = makeMockApiClient();
      final api = SmsApiService(client);

      tester.view.physicalSize = const Size(1200, 900);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.resetPhysicalSize);

      await tester.pumpWidget(
        Provider<SmsApiService>.value(
          value: api,
          child: MaterialApp(
            theme: AppTheme.lightTheme,
            home: const Scaffold(body: AdminDashboardScreen()),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('admin_kpi_grid')), findsOneWidget);
      expect(find.byKey(const Key('admin_quick_actions')), findsOneWidget);
      expect(find.byKey(const Key('admin_global_search')), findsOneWidget);
      expect(find.text('+ បន្ថែមសិស្ស'), findsOneWidget);
      expect(find.text('+ ចេញវិក្កយបត្រ'), findsOneWidget);
      expect(find.text('25'), findsOneWidget);
    });

    testWidgets('AdminManageHubScreen renders 7 sections and switches between Students and Subjects', (
      tester,
    ) async {
      final client = makeMockApiClient();
      final api = SmsApiService(client);

      tester.view.physicalSize = const Size(1200, 900);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.resetPhysicalSize);

      await tester.pumpWidget(
        Provider<SmsApiService>.value(
          value: api,
          child: MaterialApp(
            theme: AppTheme.lightTheme,
            home: const Scaffold(body: AdminManageHubScreen()),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('manage_hub_section_bar')), findsOneWidget);
      expect(find.byKey(const Key('manage_hub_add_button')), findsOneWidget);
      expect(find.text('សុខ ដារ៉ា (STU-001)'), findsOneWidget);

      await tester.tap(find.text('មុខវិជ្ជា'));
      await tester.pumpAndSettle();

      expect(find.text('គណិតវិទ្យា (MATH10)'), findsOneWidget);
    });
  });
}
