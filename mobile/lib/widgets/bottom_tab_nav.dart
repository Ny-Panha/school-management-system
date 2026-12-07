import 'package:flutter/material.dart';

import '../core/khmer_enums.dart';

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

  Widget _badgeIcon(IconData icon) {
    if (unreadNotifications <= 0) return Icon(icon);
    final label = unreadNotifications > 99 ? '99+' : '$unreadNotifications';
    return Badge(
      label: Text(label),
      child: Icon(icon),
    );
  }

  List<NavigationDestination> _destinationsForRole() {
    switch (role) {
      case UserRole.admin:
        return <NavigationDestination>[
          const NavigationDestination(
            icon: Icon(Icons.dashboard_outlined),
            selectedIcon: Icon(Icons.dashboard_rounded),
            label: 'ទិដ្ឋភាពទូទៅ',
          ),
          const NavigationDestination(
            icon: Icon(Icons.calendar_month_outlined),
            selectedIcon: Icon(Icons.calendar_month_rounded),
            label: 'កាលវិភាគ',
          ),
          const NavigationDestination(
            icon: Icon(Icons.receipt_long_outlined),
            selectedIcon: Icon(Icons.receipt_long_rounded),
            label: 'ថ្លៃសិក្សា',
          ),
          NavigationDestination(
            icon: _badgeIcon(Icons.notifications_outlined),
            selectedIcon: _badgeIcon(Icons.notifications_rounded),
            label: 'សារ និងគណនី',
          ),
        ];

      case UserRole.teacher:
        return <NavigationDestination>[
          const NavigationDestination(
            icon: Icon(Icons.calendar_today_outlined),
            selectedIcon: Icon(Icons.calendar_today_rounded),
            label: 'កាលវិភាគ',
          ),
          const NavigationDestination(
            icon: Icon(Icons.fact_check_outlined),
            selectedIcon: Icon(Icons.fact_check_rounded),
            label: 'ស្រង់វត្តមាន',
          ),
          NavigationDestination(
            icon: _badgeIcon(Icons.notifications_outlined),
            selectedIcon: _badgeIcon(Icons.notifications_rounded),
            label: 'សារ និងគណនី',
          ),
        ];

      case UserRole.parent:
        return <NavigationDestination>[
          const NavigationDestination(
            icon: Icon(Icons.family_restroom_outlined),
            selectedIcon: Icon(Icons.family_restroom_rounded),
            label: 'សង្ខេបកូន',
          ),
          const NavigationDestination(
            icon: Icon(Icons.fact_check_outlined),
            selectedIcon: Icon(Icons.fact_check_rounded),
            label: 'វត្តមាន',
          ),
          const NavigationDestination(
            icon: Icon(Icons.school_outlined),
            selectedIcon: Icon(Icons.school_rounded),
            label: 'ពិន្ទុ',
          ),
          const NavigationDestination(
            icon: Icon(Icons.receipt_long_outlined),
            selectedIcon: Icon(Icons.receipt_long_rounded),
            label: 'ថ្លៃសិក្សា',
          ),
          NavigationDestination(
            icon: _badgeIcon(Icons.notifications_outlined),
            selectedIcon: _badgeIcon(Icons.notifications_rounded),
            label: 'សារ',
          ),
        ];

      case UserRole.student:
        return <NavigationDestination>[
          const NavigationDestination(
            icon: Icon(Icons.today_outlined),
            selectedIcon: Icon(Icons.today_rounded),
            label: 'ថ្ងៃនេះ',
          ),
          const NavigationDestination(
            icon: Icon(Icons.assignment_outlined),
            selectedIcon: Icon(Icons.assignment_rounded),
            label: 'កិច្ចការ',
          ),
          const NavigationDestination(
            icon: Icon(Icons.fact_check_outlined),
            selectedIcon: Icon(Icons.fact_check_rounded),
            label: 'វត្តមាន',
          ),
          const NavigationDestination(
            icon: Icon(Icons.school_outlined),
            selectedIcon: Icon(Icons.school_rounded),
            label: 'ពិន្ទុ',
          ),
          NavigationDestination(
            icon: _badgeIcon(Icons.notifications_outlined),
            selectedIcon: _badgeIcon(Icons.notifications_rounded),
            label: 'សារ',
          ),
        ];
    }
  }

  @override
  Widget build(BuildContext context) {
    final destinations = _destinationsForRole();
    final clampedIndex = currentIndex.clamp(0, destinations.length - 1);

    return NavigationBar(
      selectedIndex: clampedIndex,
      onDestinationSelected: onTap,
      destinations: destinations,
    );
  }
}
