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

  static const double wideBreakpoint = 840;
  static const double maxContentWidth = 1200;

  static const _adminPaths = [
    '/admin/dashboard',
    '/admin/manage',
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
    if (path.startsWith('/admin/manage')) return 'គ្រប់គ្រងសាលា';
    if (path.startsWith('/admin/schedules-exams')) return 'កាលវិភាគ និងការប្រឡង';
    if (path.startsWith('/admin/tuition')) return 'ថ្លៃសិក្សាសាលា';
    if (path.startsWith('/admin/notifications')) return 'សារជូនដំណឹង និងគណនី';

    if (path.startsWith('/teacher/timetable')) return 'កាលវិភាគបង្រៀន';
    if (path.startsWith('/teacher/attendance')) return 'ស្រង់វត្តមាន';
    if (path.startsWith('/teacher/notifications')) return 'សារជូនដំណឹង និងគណនី';

    if (path.startsWith('/parent/overview')) return 'សង្ខេបព័ត៌មានកូន';
    if (path.startsWith('/parent/timetable')) return 'កាលវិភាគរបស់កូន';
    if (path.startsWith('/parent/assignments')) return 'កិច្ចការ និងប្រឡងរបស់កូន';
    if (path.startsWith('/parent/attendance')) return 'វត្តមានរបស់កូន';
    if (path.startsWith('/parent/grades')) return 'ពិន្ទុ និងព្រឹត្តិបត្រកូន';
    if (path.startsWith('/parent/tuition')) return 'ថ្លៃសិក្សារបស់កូន';
    if (path.startsWith('/parent/notifications')) return 'សារជូនដំណឹង និងគណនី';

    if (path.startsWith('/app/today')) return 'ថ្ងៃនេះ';
    if (path.startsWith('/app/timetable')) return 'កាលវិភាគប្រចាំសប្តាហ៍';
    if (path.startsWith('/app/academics')) return 'កិច្ចការ និងប្រឡង';
    if (path.startsWith('/app/attendance')) return 'វត្តមានសិស្ស';
    if (path.startsWith('/app/grades')) return 'ពិន្ទុ និងព្រឹត្តិបត្រ';
    if (path.startsWith('/app/tuition')) return 'វិក្កយបត្រថ្លៃសិក្សា';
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

  bool _isSubRoute(UserRole role, String path) {
    final paths = _pathsForRole(role);
    return !paths.any((p) => path.startsWith(p));
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final user = auth.user;
    final role = user?.role ?? UserRole.student;
    final paths = _pathsForRole(role);
    final currentIndex = _indexForLocation(role, location);
    final isSubRoute = _isSubRoute(role, location);
    final children = user?.children ?? const [];
    final selectedChild = auth.selectedChild;
    final items = navItemsForRole(role);

    void onNavigate(int idx) {
      if (idx >= 0 && idx < paths.length) {
        context.go(paths[idx]);
      }
    }

    final centeredBody = Align(
      alignment: Alignment.topCenter,
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: maxContentWidth),
        child: child,
      ),
    );

    return LayoutBuilder(
      builder: (context, constraints) {
        final isWide = constraints.maxWidth >= wideBreakpoint;
        final isExtended = constraints.maxWidth >= 1100;

        if (isWide) {
          return Scaffold(
            body: Row(
              children: [
                Container(
                  decoration: const BoxDecoration(
                    color: AppTheme.card,
                    border: Border(right: BorderSide(color: AppTheme.border)),
                  ),
                  child: NavigationRail(
                    key: const Key('responsive_navigation_rail'),
                    extended: isExtended,
                    minExtendedWidth: 230,
                    backgroundColor: AppTheme.card,
                    selectedIndex: currentIndex.clamp(0, items.length - 1),
                    onDestinationSelected: onNavigate,
                    leading: Padding(
                      padding: const EdgeInsets.fromLTRB(12, 16, 12, 12),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Container(
                            width: 36,
                            height: 36,
                            decoration: BoxDecoration(
                              color: AppTheme.primary,
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: const Icon(
                              Icons.school_rounded,
                              color: Colors.white,
                              size: 20,
                            ),
                          ),
                          if (isExtended) ...[
                            const SizedBox(width: 10),
                            Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text(
                                  'SMS Portal',
                                  style: TextStyle(
                                    fontWeight: FontWeight.w800,
                                    fontSize: 14,
                                    color: AppTheme.textPrimary,
                                  ),
                                ),
                                Text(
                                  role.labelKm,
                                  style: const TextStyle(
                                    fontSize: 11,
                                    color: AppTheme.textSecondary,
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ],
                      ),
                    ),
                    destinations: items
                        .map(
                          (item) => NavigationRailDestination(
                            icon: buildNavIcon(
                              item.icon,
                              showBadge: item.showBadge,
                              unreadNotifications: auth.unreadNotifications,
                            ),
                            selectedIcon: buildNavIcon(
                              item.selectedIcon,
                              showBadge: item.showBadge,
                              unreadNotifications: auth.unreadNotifications,
                            ),
                            label: Text(item.label),
                          ),
                        )
                        .toList(),
                  ),
                ),
                Expanded(
                  child: Column(
                    children: [
                      AppBar(
                        title: Text(_titleForLocation(location)),
                        automaticallyImplyLeading: false,
                        leading: isSubRoute
                            ? IconButton(
                                tooltip: 'ត្រឡប់ក្រោយ',
                                icon: const Icon(Icons.arrow_back_rounded),
                                onPressed: () => context.go(paths.first),
                              )
                            : null,
                        actions: [
                          if (user != null)
                            Padding(
                              padding: const EdgeInsets.only(right: 16),
                              child: Center(
                                child: Text(
                                  user.fullName,
                                  style: const TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w600,
                                    color: AppTheme.textSecondary,
                                  ),
                                ),
                              ),
                            ),
                        ],
                        bottom: role == UserRole.parent && selectedChild != null
                            ? _buildParentChildBar(auth, children, selectedChild)
                            : null,
                      ),
                      Expanded(child: centeredBody),
                    ],
                  ),
                ),
              ],
            ),
          );
        }

        return Scaffold(
          appBar: AppBar(
            title: Text(_titleForLocation(location)),
            leading: isSubRoute
                ? IconButton(
                    tooltip: 'ត្រឡប់ក្រោយ',
                    icon: const Icon(Icons.arrow_back_rounded),
                    onPressed: () => context.go(paths.first),
                  )
                : null,
            bottom: role == UserRole.parent && selectedChild != null
                ? _buildParentChildBar(auth, children, selectedChild)
                : null,
          ),
          body: centeredBody,
          bottomNavigationBar: BottomTabNav(
            role: role,
            currentIndex: currentIndex,
            unreadNotifications: auth.unreadNotifications,
            onTap: onNavigate,
          ),
        );
      },
    );
  }

  PreferredSizeWidget _buildParentChildBar(
    AuthProvider auth,
    List children,
    dynamic selectedChild,
  ) {
    return PreferredSize(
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
                        padding: const EdgeInsets.symmetric(horizontal: 12),
                        decoration: BoxDecoration(
                          color: AppTheme.primarySoft,
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: DropdownButton<int>(
                          value: selectedChild.id as int,
                          isExpanded: true,
                          items: children
                              .map(
                                (c) => DropdownMenuItem<int>(
                                  value: c.id as int,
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
    );
  }
}
