import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';

import '../core/api_client.dart';
import '../core/app_theme.dart';
import '../models/academics.dart';
import '../models/notification.dart';
import '../models/schedule.dart';
import '../providers/auth_provider.dart';
import '../services/sms_api_service.dart';
import '../widgets/empty_state.dart';
import '../widgets/error_state.dart';
import '../widgets/loading_state.dart';
import '../widgets/schedule_card.dart';

class StudentTodayScreen extends StatefulWidget {
  const StudentTodayScreen({super.key});

  @override
  State<StudentTodayScreen> createState() => _StudentTodayScreenState();
}

class _StudentTodayScreenState extends State<StudentTodayScreen> {
  bool _loading = true;
  String? _error;
  List<ScheduleModel> _todaySchedules = const [];
  List<ExamSessionModel> _upcomingExams = const [];
  List<AssignmentModel> _pendingAssignments = const [];
  List<NotificationModel> _unreadAlerts = const [];

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    final auth = context.read<AuthProvider>();
    final api = context.read<SmsApiService>();
    final studentId = auth.activeStudentId;

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final todayDow = DateTime.now().weekday; // 1 = Mon .. 7 = Sun
      final results = await Future.wait<dynamic>([
        api.fetchSchedules(studentId: studentId, dayOfWeek: todayDow),
        api.fetchExamSessions(status: 'SCHEDULED'),
        api.fetchAssignments(status: 'PUBLISHED'),
        api.fetchNotifications(isRead: false),
      ]);

      final schedules = results[0] as List<ScheduleModel>;
      final exams = results[1] as List<ExamSessionModel>;
      final assignments = (results[2] as List<AssignmentModel>)
          .where((a) => !a.isSubmitted)
          .toList();
      final notifRes = results[3] as PaginatedResponse<NotificationModel>;

      if (!mounted) return;
      setState(() {
        _todaySchedules = schedules;
        _upcomingExams = exams.take(3).toList();
        _pendingAssignments = assignments.take(4).toList();
        _unreadAlerts = notifRes.items.take(3).toList();
        _loading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.message;
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'មិនអាចផ្ទុកទិន្នន័យថ្ងៃនេះបានទេ';
        _loading = false;
      });
    }
  }

  String _daysUntilExam(String examDate) {
    final parsed = DateTime.tryParse(examDate);
    if (parsed == null) return examDate;
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final diff = DateTime(parsed.year, parsed.month, parsed.day)
        .difference(today)
        .inDays;
    if (diff < 0) return examDate;
    if (diff == 0) return 'ថ្ងៃនេះ';
    if (diff == 1) return 'ស្អែក';
    return 'នៅសល់ $diff ថ្ងៃ';
  }

  @override
  Widget build(BuildContext context) {
    final user = context.watch<AuthProvider>().user;

    if (_loading) {
      return const LoadingState(message: 'កំពុងផ្ទុកកាលវិភាគថ្ងៃនេះ...');
    }
    if (_error != null) {
      return ErrorState(message: _error!, onRetry: _load);
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: AppTheme.primary,
              borderRadius: BorderRadius.circular(16),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'សួស្តី, ${user?.fullName ?? 'សិស្ស'}!',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  'ថ្ងៃនេះមាន ${_todaySchedules.length} ម៉ោងសិក្សា • កិច្ចការមិនទាន់បញ្ជូន ${_pendingAssignments.length}',
                  style: const TextStyle(
                    color: Color(0xFFE0E7FF),
                    fontSize: 13,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  key: const Key('student_weekly_timetable_button'),
                  onPressed: () => context.go('/app/timetable'),
                  icon: const Icon(Icons.calendar_view_week_rounded, size: 18),
                  label: const Text('កាលវិភាគ ១ សប្ដាហ៍'),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: OutlinedButton.icon(
                  key: const Key('student_tuition_button'),
                  onPressed: () => context.go('/app/tuition'),
                  icon: const Icon(Icons.receipt_long_outlined, size: 18),
                  label: const Text('វិក្កយបត្រថ្លៃសិក្សា'),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          _SectionHeader(
            title: 'កាលវិភាគសិក្សាថ្ងៃនេះ',
            actionLabel: 'ពេញ ១ សប្ដាហ៍',
            onAction: () => context.go('/app/timetable'),
          ),
          const SizedBox(height: 8),
          if (_todaySchedules.isEmpty)
            const Card(
              child: Padding(
                padding: EdgeInsets.all(20),
                child: EmptyState(
                  icon: Icons.event_available_rounded,
                  title: 'ថ្ងៃនេះមិនមានម៉ោងសិក្សាទេ',
                  description: 'សូមពិនិត្យកិច្ចការផ្ទះ ឬកាលវិភាគប្រឡងខាងក្រោម។',
                ),
              ),
            )
          else
            ..._todaySchedules.map(
              (s) => Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: ScheduleCard(
                  startTime: s.startTime,
                  endTime: s.endTime,
                  subjectName: s.subjectName,
                  subtitle: 'គ្រូ៖ ${s.teacherName}',
                  room: s.room,
                ),
              ),
            ),
          const SizedBox(height: 14),
          _SectionHeader(
            title: 'ការប្រឡងជិតមកដល់',
            actionLabel: 'មើលទាំងអស់',
            onAction: () => context.go('/app/academics'),
          ),
          const SizedBox(height: 8),
          if (_upcomingExams.isEmpty)
            const _CompactEmptyCard(text: 'មិនទាន់មានកាលវិភាគប្រឡងជិតមកដល់ទេ')
          else
            ..._upcomingExams.map(
              (ex) => Card(
                margin: const EdgeInsets.only(bottom: 8),
                child: ListTile(
                  leading: const CircleAvatar(
                    backgroundColor: Color(0xFFFEF3C7),
                    child: Icon(Icons.quiz_outlined, color: Color(0xFFB45309)),
                  ),
                  title: Text(
                    ex.title,
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                  subtitle: Text(
                    '${ex.subjectName ?? ''} • ${ex.examDate} (${ex.startTime}–${ex.endTime})',
                  ),
                  trailing: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 5,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFEF3C7),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      _daysUntilExam(ex.examDate),
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: Color(0xFFB45309),
                      ),
                    ),
                  ),
                ),
              ),
            ),
          const SizedBox(height: 14),
          _SectionHeader(
            title: 'កិច្ចការផ្ទះមិនទាន់បញ្ជូន',
            actionLabel: 'បញ្ជូនកិច្ចការ',
            onAction: () => context.go('/app/academics'),
          ),
          const SizedBox(height: 8),
          if (_pendingAssignments.isEmpty)
            const _CompactEmptyCard(text: 'គ្មានកិច្ចការផ្ទះមិនទាន់បញ្ជូនទេ')
          else
            ..._pendingAssignments.map(
              (a) => Card(
                margin: const EdgeInsets.only(bottom: 8),
                child: ListTile(
                  leading: const CircleAvatar(
                    backgroundColor: AppTheme.primarySoft,
                    child: Icon(
                      Icons.assignment_outlined,
                      color: AppTheme.primary,
                    ),
                  ),
                  title: Text(
                    a.title,
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                  subtitle: Text(
                    '${a.subjectName ?? ''} • ផុតកំណត់៖ ${a.dueAt ?? '—'}',
                  ),
                  trailing: const Icon(Icons.chevron_right_rounded),
                  onTap: () => context.go('/app/academics'),
                ),
              ),
            ),
          const SizedBox(height: 14),
          _SectionHeader(
            title: 'សារជូនដំណឹងថ្មីៗ',
            actionLabel: 'ប្រអប់សារ',
            onAction: () => context.go('/app/notifications'),
          ),
          const SizedBox(height: 8),
          if (_unreadAlerts.isEmpty)
            const _CompactEmptyCard(text: 'គ្មានសារមិនទាន់អានទេ')
          else
            ..._unreadAlerts.map(
              (n) => Card(
                margin: const EdgeInsets.only(bottom: 8),
                child: ListTile(
                  leading: const Icon(
                    Icons.notifications_active_outlined,
                    color: AppTheme.primary,
                  ),
                  title: Text(
                    n.title,
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                  subtitle: Text(
                    n.body,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class _SectionHeader extends StatelessWidget {
  const _SectionHeader({
    required this.title,
    this.actionLabel,
    this.onAction,
  });

  final String title;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(title, style: Theme.of(context).textTheme.titleMedium),
        if (actionLabel != null && onAction != null)
          TextButton(onPressed: onAction, child: Text(actionLabel!)),
      ],
    );
  }
}

class _CompactEmptyCard extends StatelessWidget {
  const _CompactEmptyCard({required this.text});

  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 16),
      decoration: BoxDecoration(
        color: AppTheme.card,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppTheme.border),
      ),
      child: Text(
        text,
        style: const TextStyle(color: AppTheme.textSecondary, fontSize: 13),
        textAlign: TextAlign.center,
      ),
    );
  }
}
