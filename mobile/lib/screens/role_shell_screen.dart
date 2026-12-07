import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';

import '../core/app_theme.dart';
import '../core/khmer_enums.dart';
import '../providers/auth_provider.dart';
import '../widgets/bottom_tab_nav.dart';

class RoleShellScreen extends StatelessWidget {
  const RoleShellScreen({
    super.key,
    required this.location,
    required this.child,
  });

  final String location;
  final Widget child;

  static const _studentPaths = [
    '/app/timetable',
    '/app/attendance',
    '/app/grades',
    '/app/tuition',
    '/app/notifications',
  ];

  static const _teacherPaths = [
    '/teacher/timetable',
    '/teacher/attendance',
    '/teacher/notifications',
  ];

  String _titleForLocation(String path) {
    if (path.startsWith('/teacher/timetable')) return 'កាលវិភាគបង្រៀន';
    if (path.startsWith('/teacher/attendance')) return 'ស្រង់វត្តមាន';
    if (path.startsWith('/teacher/notifications')) return 'សារជូនដំណឹង និងគណនី';
    if (path.startsWith('/app/timetable')) return 'កាលវិភាគសិក្សា';
    if (path.startsWith('/app/attendance')) return 'វត្តមានសិស្ស';
    if (path.startsWith('/app/grades')) return 'ពិន្ទុ និងព្រឹត្តិបត្រ';
    if (path.startsWith('/app/tuition')) return 'ថ្លៃសិក្សា';
    if (path.startsWith('/app/notifications')) return 'សារជូនដំណឹង និងគណនី';
    return 'ប្រព័ន្ធគ្រប់គ្រងសាលា';
  }

  int _indexForLocation(UserRole role, String path) {
    final paths = role == UserRole.teacher ? _teacherPaths : _studentPaths;
    for (var i = 0; i < paths.length; i++) {
      if (path.startsWith(paths[i])) return i;
    }
    return 0;
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final user = auth.user;
    final role = user?.role ?? UserRole.student;
    final currentIndex = _indexForLocation(role, location);
    final paths = role == UserRole.teacher ? _teacherPaths : _studentPaths;

    return Scaffold(
      appBar: AppBar(
        title: Text(_titleForLocation(location)),
        bottom:
            role == UserRole.parent && (user?.children.length ?? 0) > 1
            ? PreferredSize(
                preferredSize: const Size.fromHeight(54),
                child: Container(
                  width: double.infinity,
                  padding: const EdgeInsets.fromLTRB(16, 0, 16, 10),
                  color: AppTheme.card,
                  child: Row(
                    children: [
                      const Text(
                        'កំពុងមើល៖ ',
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.textSecondary,
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: DropdownButtonHideUnderline(
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 12),
                            decoration: BoxDecoration(
                              color: AppTheme.primarySoft,
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: DropdownButton<int>(
                              value: auth.selectedChild?.id,
                              isExpanded: true,
                              items: user!.children
                                  .map(
                                    (c) => DropdownMenuItem<int>(
                                      value: c.id,
                                      child: Text(
                                        '${c.displayName} (${c.studentCode})',
                                        style: const TextStyle(
                                          fontSize: 13,
                                          fontWeight: FontWeight.w700,
                                          color: AppTheme.primary,
                                        ),
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    ),
                                  )
                                  .toList(),
                              onChanged: (id) {
                                if (id != null) auth.selectChild(id);
                              },
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              )
            : null,
      ),
      body: child,
      bottomNavigationBar: BottomTabNav(
        role: role,
        currentIndex: currentIndex,
        unreadNotifications: auth.unreadNotifications,
        onTap: (idx) {
          if (idx >= 0 && idx < paths.length) {
            context.go(paths[idx]);
          }
        },
      ),
    );
  }
}
