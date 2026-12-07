import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';

import '../core/app_theme.dart';
import '../core/khmer_enums.dart';
import '../models/schedule.dart';
import '../providers/auth_provider.dart';
import '../services/sms_api_service.dart';
import '../widgets/empty_state.dart';
import '../widgets/error_state.dart';
import '../widgets/loading_state.dart';
import '../widgets/schedule_card.dart';

class TimetableScreen extends StatefulWidget {
  const TimetableScreen({super.key});

  @override
  State<TimetableScreen> createState() => _TimetableScreenState();
}

class _TimetableScreenState extends State<TimetableScreen> {
  bool _loading = true;
  String? _error;
  List<ScheduleModel> _schedules = const [];
  int? _loadedStudentId;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final activeStudentId = context.watch<AuthProvider>().activeStudentId;
    if (_loadedStudentId != activeStudentId && !_loading) {
      _load();
    }
  }

  Future<void> _load() async {
    final auth = context.read<AuthProvider>();
    final api = context.read<SmsApiService>();
    final studentId = auth.activeStudentId;
    _loadedStudentId = studentId;

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final list = await api.fetchSchedules(
        studentId: auth.user?.role == UserRole.parent ? studentId : null,
      );
      if (mounted) {
        setState(() {
          _schedules = list;
          _loading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = e.toString();
          _loading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final role = context.watch<AuthProvider>().user?.role ?? UserRole.student;

    if (_loading) {
      return const LoadingState(variant: LoadingVariant.skeletonCards);
    }

    if (_error != null) {
      return ErrorState(message: _error, onRetry: _load);
    }

    if (_schedules.isEmpty) {
      return RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          children: const [
            SizedBox(height: 60),
            EmptyState(
              icon: Icons.calendar_today_outlined,
              title: 'មិនទាន់មានកាលវិភាគសិក្សាទេ',
              description: 'កាលវិភាគប្រចាំសប្តាហ៍នឹងបង្ហាញនៅទីនេះពេលសាលារៀបចំរួច។',
            ),
          ],
        ),
      );
    }

    final grouped = <int, List<ScheduleModel>>{};
    for (final slot in _schedules) {
      grouped.putIfAbsent(slot.dayOfWeek, () => []).add(slot);
    }
    final days = grouped.keys.toList()..sort();
    final now = DateTime.now();
    final todayIso = now.weekday;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: days.length,
        itemBuilder: (context, index) {
          final day = days[index];
          final slots = grouped[day]!;
          final isToday = day == todayIso;

          return Padding(
            padding: const EdgeInsets.only(bottom: 18),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Text(
                      'ថ្ងៃ${dayOfWeekLabelKm(day)}',
                      style: Theme.of(context).textTheme.titleMedium?.copyWith(
                        color: isToday ? AppTheme.primary : AppTheme.textPrimary,
                      ),
                    ),
                    if (isToday) ...[
                      const SizedBox(width: 8),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 2,
                        ),
                        decoration: BoxDecoration(
                          color: AppTheme.primarySoft,
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: const Text(
                          'ថ្ងៃនេះ',
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            color: AppTheme.primary,
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
                const SizedBox(height: 8),
                ...slots.map((slot) {
                  final subtitle = role == UserRole.teacher
                      ? 'ថ្នាក់៖ ${slot.className}'
                      : 'គ្រូ៖ ${slot.teacherName}';
                  return Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: ScheduleCard(
                      startTime: slot.startTime,
                      endTime: slot.endTime,
                      subjectName: slot.subjectName,
                      subtitle: subtitle,
                      room: slot.room,
                      isOngoing: _isSlotOngoing(slot, now),
                      actionLabel: role == UserRole.teacher
                          ? 'ស្រង់វត្តមាន'
                          : null,
                      onTap: role == UserRole.teacher
                          ? () => context.go(
                              '/teacher/attendance?classId=${slot.classId}&scheduleId=${slot.id}',
                            )
                          : null,
                    ),
                  );
                }),
              ],
            ),
          );
        },
      ),
    );
  }

  bool _isSlotOngoing(ScheduleModel slot, DateTime now) {
    if (slot.dayOfWeek != now.weekday) return false;
    final startMin = _parseMinutes(slot.startTime);
    final endMin = _parseMinutes(slot.endTime);
    if (startMin == null || endMin == null) return false;
    final currentMin = now.hour * 60 + now.minute;
    return currentMin >= startMin && currentMin < endMin;
  }

  int? _parseMinutes(String time) {
    final parts = time.trim().split(':');
    if (parts.length < 2) return null;
    final hour = int.tryParse(parts[0]);
    final minute = int.tryParse(parts[1]);
    if (hour == null || minute == null) return null;
    return hour * 60 + minute;
  }
}
