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

  static const _adminPaths = [
    '/admin/dashboard',
    '/admin/schedules-exams',
    '/admin/tuition',
    '/admin/notifications',
  ];

  static const _teacherPaths = [
    '/teacher/timetable',
    '/teacher/attendance',
    '/teacher/notifications',
  ];

  static const _studentPaths = [
    '/app/today',
    '/app/academics',
    '/app/attendance',
    '/app/grades',
    '/app/notifications',
  ];

  static const _parentPaths = [
    '/parent/overview',
    '/parent/attendance',
    '/parent/grades',
    '/parent/tuition',
    '/parent/notifications',
  ];

  List<String> _pathsForRole(UserRole role) {
    switch (role) {
      case UserRole.admin:
        return _adminPaths;
      case UserRole.teacher:
        return _teacherPaths;
      case UserRole.parent:
        return _parentPaths;
      case UserRole.student:
        return _studentPaths;
    }
  }

  String _titleForLocation(String path) {
    if (path.startsWith('/admin/dashboard')) return 'ទិដ្ឋភាពទូទៅ (Admin)';
    if (path.startsWith('/admin/schedules-exams')) return 'កាលវិភាគ និងការប្រឡង';
    if (path.startsWith('/admin/tuition')) return 'ថ្លៃសិក្សាសាលា';
    if (path.startsWith('/admin/notifications')) return 'សារជូនដំណឹង និងគណនី';

    if (path.startsWith('/teacher/timetable')) return 'កាលវិភាគបង្រៀន';
    if (path.startsWith('/teacher/attendance')) return 'ស្រង់វត្តមាន';
    if (path.startsWith('/teacher/notifications')) return 'សារជូនដំណឹង និងគណនី';

    if (path.startsWith('/parent/overview')) return 'សង្ខេបព័ត៌មានកូន';
    if (path.startsWith('/parent/attendance')) return 'វត្តមានរបស់កូន';
    if (path.startsWith('/parent/grades')) return 'ពិន្ទុ និងព្រឹត្តិបត្រកូន';
    if (path.startsWith('/parent/tuition')) return 'ថ្លៃសិក្សារបស់កូន';
    if (path.startsWith('/parent/notifications')) return 'សារជូនដំណឹង និងគណនី';

    if (path.startsWith('/app/today')) return 'ថ្ងៃនេះ';
    if (path.startsWith('/app/academics')) return 'កិច្ចការ និងប្រឡង';
    if (path.startsWith('/app/attendance')) return 'វត្តមានសិស្ស';
    if (path.startsWith('/app/grades')) return 'ពិន្ទុ និងព្រឹត្តិបត្រ';
    if (path.startsWith('/app/notifications')) return 'សារជូនដំណឹង និងគណនី';
    return 'ប្រព័ន្ធគ្រប់គ្រងសាលា';
  }

  int _indexForLocation(UserRole role, String path) {
    final paths = _pathsForRole(role);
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
    final paths = _pathsForRole(role);
    final currentIndex = _indexForLocation(role, location);
    final children = user?.children ?? const [];
    final selectedChild = auth.selectedChild;

    return Scaffold(
      appBar: AppBar(
        title: Text(_titleForLocation(location)),
        bottom: role == UserRole.parent && selectedChild != null
            ? PreferredSize(
                preferredSize: const Size.fromHeight(56),
                child: Container(
                  key: const Key('parent_child_header_bar'),
                  width: double.infinity,
                  padding: const EdgeInsets.fromLTRB(16, 0, 16, 10),
                  color: AppTheme.card,
                  child: Row(
                    children: [
                      const Icon(
                        Icons.person_pin_circle_outlined,
                        size: 18,
                        color: AppTheme.primary,
                      ),
                      const SizedBox(width: 6),
                      const Text(
                        'កូន៖ ',
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.textSecondary,
                        ),
                      ),
                      const SizedBox(width: 6),
                      Expanded(
                        child: children.length > 1
                            ? DropdownButtonHideUnderline(
                                child: Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 12,
                                  ),
                                  decoration: BoxDecoration(
                                    color: AppTheme.primarySoft,
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                  child: DropdownButton<int>(
                                    value: selectedChild.id,
                                    isExpanded: true,
                                    items: children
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
                              )
                            : Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 12,
                                  vertical: 8,
                                ),
                                decoration: BoxDecoration(
                                  color: AppTheme.primarySoft,
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Text(
                                  '${selectedChild.displayName} (${selectedChild.studentCode})',
                                  style: const TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w700,
                                    color: AppTheme.primary,
                                  ),
                                  overflow: TextOverflow.ellipsis,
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
