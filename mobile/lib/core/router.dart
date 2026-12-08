import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../providers/auth_provider.dart';
import '../screens/admin_dashboard_screen.dart';
import '../screens/admin_manage_hub_screen.dart';
import '../screens/admin_schedules_exams_screen.dart';
import '../screens/admin_tuition_screen.dart';
import '../screens/attendance_screen.dart';
import '../screens/grades_screen.dart';
import '../screens/login_screen.dart';
import '../screens/notifications_profile_screen.dart';
import '../screens/parent_overview_screen.dart';
import '../screens/role_shell_screen.dart';
import '../screens/student_academics_screen.dart';
import '../screens/student_today_screen.dart';
import '../screens/teacher_attendance_screen.dart';
import '../screens/timetable_screen.dart';
import '../screens/tuition_screen.dart';
import '../widgets/loading_state.dart';
import 'khmer_enums.dart';

GoRouter createAppRouter(AuthProvider authProvider) {
  return GoRouter(
    initialLocation: '/splash',
    refreshListenable: authProvider,
    redirect: (context, state) {
      final location = state.matchedLocation;

      if (authProvider.isInitializing) {
        return location == '/splash' ? null : '/splash';
      }

      if (!authProvider.isAuthenticated) {
        return location == '/login' ? null : '/login';
      }

      final role = authProvider.user!.role;

      if (role == UserRole.admin) {
        if (!location.startsWith('/admin/')) {
          return '/admin/dashboard';
        }
        return null;
      }

      if (role == UserRole.teacher) {
        if (!location.startsWith('/teacher/')) {
          return '/teacher/timetable';
        }
        return null;
      }

      if (role == UserRole.parent) {
        if (!location.startsWith('/parent/')) {
          return '/parent/overview';
        }
        return null;
      }

      // STUDENT
      if (!location.startsWith('/app/')) {
        return '/app/today';
      }
      return null;
    },
    routes: [
      GoRoute(
        path: '/splash',
        builder: (_, _) => const Scaffold(
          body: LoadingState(message: 'កំពុងផ្ទុកគណនីរបស់អ្នក...'),
        ),
      ),
      GoRoute(
        path: '/login',
        builder: (_, _) => const LoginScreen(),
      ),
      ShellRoute(
        builder: (context, state, child) => RoleShellScreen(
          location: state.uri.path,
          child: child,
        ),
        routes: [
          // ADMIN shell (/admin/*)
          GoRoute(
            path: '/admin/dashboard',
            builder: (_, _) => const AdminDashboardScreen(),
          ),
          GoRoute(
            path: '/admin/manage',
            builder: (_, _) => const AdminManageHubScreen(),
          ),
          GoRoute(
            path: '/admin/schedules-exams',
            builder: (_, _) => const AdminSchedulesExamsScreen(),
          ),
          GoRoute(
            path: '/admin/tuition',
            builder: (_, _) => const AdminTuitionScreen(),
          ),
          GoRoute(
            path: '/admin/notifications',
            builder: (_, _) => const NotificationsProfileScreen(),
          ),

          // TEACHER shell (/teacher/*)
          GoRoute(
            path: '/teacher/timetable',
            builder: (_, _) => const TimetableScreen(),
          ),
          GoRoute(
            path: '/teacher/attendance',
            builder: (_, state) {
              final classId = int.tryParse(
                state.uri.queryParameters['classId'] ?? '',
              );
              final scheduleId = int.tryParse(
                state.uri.queryParameters['scheduleId'] ?? '',
              );
              return TeacherAttendanceScreen(
                initialClassId: classId,
                initialScheduleId: scheduleId,
              );
            },
          ),
          GoRoute(
            path: '/teacher/notifications',
            builder: (_, _) => const NotificationsProfileScreen(),
          ),

          // STUDENT shell (/app/*)
          GoRoute(
            path: '/app/today',
            builder: (_, _) => const StudentTodayScreen(),
          ),
          GoRoute(
            path: '/app/timetable',
            builder: (_, _) => const TimetableScreen(),
          ),
          GoRoute(
            path: '/app/academics',
            builder: (_, _) => const StudentAcademicsScreen(),
          ),
          GoRoute(
            path: '/app/attendance',
            builder: (_, _) => const AttendanceScreen(),
          ),
          GoRoute(
            path: '/app/grades',
            builder: (_, _) => const GradesScreen(),
          ),
          GoRoute(
            path: '/app/tuition',
            builder: (_, _) => const TuitionScreen(),
          ),
          GoRoute(
            path: '/app/notifications',
            builder: (_, _) => const NotificationsProfileScreen(),
          ),

          // PARENT shell (/parent/*)
          GoRoute(
            path: '/parent/overview',
            builder: (_, _) => const ParentOverviewScreen(),
          ),
          GoRoute(
            path: '/parent/timetable',
            builder: (_, _) => const TimetableScreen(),
          ),
          GoRoute(
            path: '/parent/assignments',
            builder: (_, _) => const StudentAcademicsScreen(),
          ),
          GoRoute(
            path: '/parent/attendance',
            builder: (_, _) => const AttendanceScreen(),
          ),
          GoRoute(
            path: '/parent/grades',
            builder: (_, _) => const GradesScreen(),
          ),
          GoRoute(
            path: '/parent/tuition',
            builder: (_, _) => const TuitionScreen(),
          ),
          GoRoute(
            path: '/parent/notifications',
            builder: (_, _) => const NotificationsProfileScreen(),
          ),
        ],
      ),
    ],
  );
}
