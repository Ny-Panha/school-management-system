import 'package:flutter/material.dart';

import '../core/khmer_enums.dart';

class NavItemSpec {
  const NavItemSpec({
    required this.icon,
    required this.selectedIcon,
    required this.label,
    this.showBadge = false,
  });

  final IconData icon;
  final IconData selectedIcon;
  final String label;
  final bool showBadge;
}

List<NavItemSpec> navItemsForRole(UserRole role) {
  switch (role) {
    case UserRole.admin:
      return const [
        NavItemSpec(
          icon: Icons.dashboard_outlined,
          selectedIcon: Icons.dashboard_rounded,
          label: 'ទិដ្ឋភាពទូទៅ',
        ),
        NavItemSpec(
          icon: Icons.admin_panel_settings_outlined,
          selectedIcon: Icons.admin_panel_settings_rounded,
          label: 'គ្រប់គ្រងសាលា',
        ),
        NavItemSpec(
          icon: Icons.calendar_month_outlined,
          selectedIcon: Icons.calendar_month_rounded,
          label: 'កាលវិភាគ',
        ),
        NavItemSpec(
          icon: Icons.receipt_long_outlined,
          selectedIcon: Icons.receipt_long_rounded,
          label: 'ថ្លៃសិក្សា',
        ),
        NavItemSpec(
          icon: Icons.notifications_outlined,
          selectedIcon: Icons.notifications_rounded,
          label: 'សារ និងគណនី',
          showBadge: true,
        ),
      ];

    case UserRole.teacher:
      return const [
        NavItemSpec(
          icon: Icons.calendar_today_outlined,
          selectedIcon: Icons.calendar_today_rounded,
          label: 'កាលវិភាគ',
        ),
        NavItemSpec(
          icon: Icons.fact_check_outlined,
          selectedIcon: Icons.fact_check_rounded,
          label: 'ស្រង់វត្តមាន',
        ),
        NavItemSpec(
          icon: Icons.notifications_outlined,
          selectedIcon: Icons.notifications_rounded,
          label: 'សារ និងគណនី',
          showBadge: true,
        ),
      ];

    case UserRole.parent:
      return const [
        NavItemSpec(
          icon: Icons.family_restroom_outlined,
          selectedIcon: Icons.family_restroom_rounded,
          label: 'សង្ខេបកូន',
        ),
        NavItemSpec(
          icon: Icons.fact_check_outlined,
          selectedIcon: Icons.fact_check_rounded,
          label: 'វត្តមាន',
        ),
        NavItemSpec(
          icon: Icons.school_outlined,
          selectedIcon: Icons.school_rounded,
          label: 'ពិន្ទុ',
        ),
        NavItemSpec(
          icon: Icons.receipt_long_outlined,
          selectedIcon: Icons.receipt_long_rounded,
          label: 'ថ្លៃសិក្សា',
        ),
        NavItemSpec(
          icon: Icons.notifications_outlined,
          selectedIcon: Icons.notifications_rounded,
          label: 'សារ',
          showBadge: true,
        ),
      ];

    case UserRole.student:
      return const [
        NavItemSpec(
          icon: Icons.today_outlined,
          selectedIcon: Icons.today_rounded,
          label: 'ថ្ងៃនេះ',
        ),
        NavItemSpec(
          icon: Icons.assignment_outlined,
          selectedIcon: Icons.assignment_rounded,
          label: 'កិច្ចការ',
        ),
        NavItemSpec(
          icon: Icons.fact_check_outlined,
          selectedIcon: Icons.fact_check_rounded,
          label: 'វត្តមាន',
        ),
        NavItemSpec(
          icon: Icons.school_outlined,
          selectedIcon: Icons.school_rounded,
          label: 'ពិន្ទុ',
        ),
        NavItemSpec(
          icon: Icons.notifications_outlined,
          selectedIcon: Icons.notifications_rounded,
          label: 'សារ',
          showBadge: true,
        ),
      ];
  }
}

Widget buildNavIcon(
  IconData icon, {
  required bool showBadge,
  required int unreadNotifications,
}) {
  if (!showBadge || unreadNotifications <= 0) return Icon(icon);
  final label = unreadNotifications > 99 ? '99+' : '$unreadNotifications';
  return Badge(
    label: Text(label),
    child: Icon(icon),
  );
}

class BottomTabNav extends StatelessWidget {
  const BottomTabNav({
    super.key,
    required this.role,
    required this.currentIndex,
    required this.unreadNotifications,
    required this.onTap,
  });

  final UserRole role;
  final int currentIndex;
  final int unreadNotifications;
  final ValueChanged<int> onTap;

  @override
  Widget build(BuildContext context) {
    final items = navItemsForRole(role);
    final clampedIndex = currentIndex.clamp(0, items.length - 1);

    return NavigationBar(
      selectedIndex: clampedIndex,
      onDestinationSelected: onTap,
      destinations: items
          .map(
            (item) => NavigationDestination(
              icon: buildNavIcon(
                item.icon,
                showBadge: item.showBadge,
                unreadNotifications: unreadNotifications,
              ),
              selectedIcon: buildNavIcon(
                item.selectedIcon,
                showBadge: item.showBadge,
                unreadNotifications: unreadNotifications,
              ),
              label: item.label,
            ),
          )
          .toList(),
    );
  }
}
