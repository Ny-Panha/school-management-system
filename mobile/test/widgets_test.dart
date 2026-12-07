import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:sms_mobile/core/api_client.dart';
import 'package:sms_mobile/core/app_theme.dart';
import 'package:sms_mobile/core/khmer_enums.dart';
import 'package:sms_mobile/providers/auth_provider.dart';
import 'package:sms_mobile/screens/login_screen.dart';
import 'package:sms_mobile/services/auth_service.dart';
import 'package:sms_mobile/services/sms_api_service.dart';
import 'package:sms_mobile/widgets/attendance_toggle_row.dart';
import 'package:sms_mobile/widgets/bottom_tab_nav.dart';
import 'package:sms_mobile/widgets/schedule_card.dart';

class _FakeTokenStore implements TokenStore {
  @override
  Future<void> clearToken() async {}
  @override
  Future<String?> readToken() async => null;
  @override
  Future<void> saveToken(String token) async {}
}

void main() {
  testWidgets('LoginScreen validates empty identifier and short password', (
    tester,
  ) async {
    final apiClient = ApiClient(
      baseUrl: 'http://127.0.0.1:8000/api/v1',
      tokenStore: _FakeTokenStore(),
    );
    final authProvider = AuthProvider(
      authService: AuthService(apiClient),
      apiService: SmsApiService(apiClient),
      apiClient: apiClient,
    );

    await tester.pumpWidget(
      ChangeNotifierProvider<AuthProvider>.value(
        value: authProvider,
        child: MaterialApp(
          theme: AppTheme.lightTheme,
          home: const LoginScreen(),
        ),
      ),
    );

    await tester.tap(find.byKey(const Key('login_submit_button')));
    await tester.pumpAndSettle();

    expect(find.text('សូមបញ្ចូលអ៊ីមែល ឬឈ្មោះអ្នកប្រើប្រាស់'), findsOneWidget);
    expect(find.text('សូមបញ្ចូលពាក្យសម្ងាត់'), findsOneWidget);

    await tester.enterText(
      find.byKey(const Key('login_identifier_field')),
      'student@sms.local',
    );
    await tester.enterText(find.byKey(const Key('login_password_field')), '123');
    await tester.tap(find.byKey(const Key('login_submit_button')));
    await tester.pumpAndSettle();

    expect(find.text('ពាក្យសម្ងាត់ត្រូវមានយ៉ាងតិច ៦ តួអក្សរ'), findsOneWidget);
  });

  testWidgets('AttendanceToggleRow toggles 4 attendance statuses', (
    tester,
  ) async {
    AttendanceStatus? selected = AttendanceStatus.present;

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.lightTheme,
        home: Scaffold(
          body: StatefulBuilder(
            builder: (context, setState) => AttendanceToggleRow(
              rollNumber: '01',
              studentName: 'សុខ ដារ៉ា',
              studentCode: 'STU-2026-001',
              status: selected,
              onChangeStatus: (st) => setState(() => selected = st),
            ),
          ),
        ),
      ),
    );

    expect(find.text('សុខ ដារ៉ា'), findsOneWidget);
    await tester.tap(find.text('អវត្ត.'));
    await tester.pumpAndSettle();
    expect(selected, AttendanceStatus.absent);

    await tester.tap(find.text('យឺត'));
    await tester.pumpAndSettle();
    expect(selected, AttendanceStatus.late);
  });

  testWidgets('ScheduleCard renders time range, subject, room and ongoing badge', (
    tester,
  ) async {
    var tapped = false;

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.lightTheme,
        home: Scaffold(
          body: ScheduleCard(
            startTime: '07:30',
            endTime: '09:00',
            subjectName: 'គណិតវិទ្យា',
            subtitle: 'គ្រូ៖ ចាន់ សុខា',
            room: 'B-201',
            isOngoing: true,
            actionLabel: 'ស្រង់វត្តមាន',
            onTap: () => tapped = true,
          ),
        ),
      ),
    );

    expect(find.text('07:30 – 09:00'), findsOneWidget);
    expect(find.text('គណិតវិទ្យា'), findsOneWidget);
    expect(find.text('បន្ទប់៖ B-201'), findsOneWidget);
    expect(find.text('ឥឡូវនេះ'), findsOneWidget);

    await tester.tap(find.text('គណិតវិទ្យា'));
    expect(tapped, isTrue);
  });

  testWidgets('BottomTabNav renders distinct tabs for Student, Parent, and Admin', (
    tester,
  ) async {
    Future<void> pumpNav(UserRole role) async {
      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.lightTheme,
          home: Scaffold(
            bottomNavigationBar: BottomTabNav(
              role: role,
              currentIndex: 0,
              unreadNotifications: 0,
              onTap: (_) {},
            ),
          ),
        ),
      );
    }

    await pumpNav(UserRole.student);
    expect(find.text('ថ្ងៃនេះ'), findsOneWidget);
    expect(find.text('កិច្ចការ'), findsOneWidget);
    expect(find.text('សង្ខេបកូន'), findsNothing);

    await pumpNav(UserRole.parent);
    expect(find.text('សង្ខេបកូន'), findsOneWidget);
    expect(find.text('ថ្លៃសិក្សា'), findsOneWidget);
    expect(find.text('កិច្ចការ'), findsNothing);

    await pumpNav(UserRole.admin);
    expect(find.text('ទិដ្ឋភាពទូទៅ'), findsOneWidget);
    expect(find.text('កាលវិភាគ'), findsOneWidget);
    expect(find.text('ថ្លៃសិក្សា'), findsOneWidget);
  });
}
