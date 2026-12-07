import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../providers/auth_provider.dart';
import '../screens/admin_guard_screen.dart';
import '../screens/attendance_screen.dart';
import '../screens/grades_screen.dart';
import '../screens/login_screen.dart';
import '../screens/notifications_profile_screen.dart';
import '../screens/role_shell_screen.dart';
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
        return location == '/admin-guard' ? null : '/admin-guard';
      }

      if (role == UserRole.teacher) {
        if (!location.startsWith('/teacher/')) {
          return '/teacher/timetable';
        }
        return null;
      }

      // STUDENT & PARENT
      if (!location.startsWith('/app/')) {
        return '/app/timetable';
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
      GoRoute(
        path: '/admin-guard',
        builder: (_, _) => const AdminGuardScreen(),
      ),
      ShellRoute(
        builder: (context, state, child) => RoleShellScreen(
          location: state.uri.path,
          child: child,
        ),
        routes: [
          GoRoute(
            path: '/app/timetable',
            builder: (_, _) => const TimetableScreen(),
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
        ],
      ),
    ],
  );
}
