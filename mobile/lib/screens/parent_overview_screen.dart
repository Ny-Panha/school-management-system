import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';

import '../core/api_client.dart';
import '../core/app_theme.dart';
import '../core/khmer_enums.dart';
import '../models/academics.dart';
import '../models/attendance.dart';
import '../models/grade.dart';
import '../models/invoice.dart';
import '../providers/auth_provider.dart';
import '../services/sms_api_service.dart';
import '../widgets/empty_state.dart';
import '../widgets/error_state.dart';
import '../widgets/loading_state.dart';

class ParentOverviewScreen extends StatefulWidget {
  const ParentOverviewScreen({super.key});

  @override
  State<ParentOverviewScreen> createState() => _ParentOverviewScreenState();
}

class _ParentOverviewScreenState extends State<ParentOverviewScreen> {
  bool _loading = true;
  String? _error;
  int? _loadedChildId;

  AttendanceSummaryModel? _attendanceSummary;
  TranscriptModel? _transcript;
  List<InvoiceModel> _invoices = const [];
  List<ExamSessionModel> _upcomingExams = const [];

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final childId = context.watch<AuthProvider>().activeStudentId;
    if (childId != _loadedChildId) {
      _loadedChildId = childId;
      WidgetsBinding.instance.addPostFrameCallback((_) => _load());
    }
  }

  Future<void> _load() async {
    final childId = context.read<AuthProvider>().activeStudentId;
    if (childId == null) {
      setState(() {
        _loading = false;
        _error = null;
      });
      return;
    }

    final api = context.read<SmsApiService>();
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final results = await Future.wait<dynamic>([
        api.fetchAttendanceSummary(childId),
        api.fetchTranscript(studentId: childId),
        api.fetchInvoices(studentId: childId),
        api.fetchExamSessions(status: 'SCHEDULED'),
      ]);

      if (!mounted) return;
      setState(() {
        _attendanceSummary = results[0] as AttendanceSummaryModel;
        _transcript = results[1] as TranscriptModel;
        _invoices = results[2] as List<InvoiceModel>;
        _upcomingExams = (results[3] as List<ExamSessionModel>).take(3).toList();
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
        _error = 'មិនអាចផ្ទុកសង្ខេបព័ត៌មានកូនបានទេ';
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final child = context.watch<AuthProvider>().selectedChild;

    if (child == null) {
      return const EmptyState(
        icon: Icons.family_restroom_rounded,
        title: 'មិនទាន់មានកូនភ្ជាប់ជាមួយគណនីទេ',
        description: 'សូមទាក់ទងការិយាល័យសាលាដើម្បីភ្ជាប់គណនីសិស្សរបស់អ្នក។',
      );
    }

    if (_loading) {
      return const LoadingState(message: 'កំពុងផ្ទុកសង្ខេបព័ត៌មានកូន...');
    }
    if (_error != null) {
      return ErrorState(message: _error!, onRetry: _load);
    }

    final unpaidInvoices = _invoices
        .where(
          (i) =>
              i.status == InvoiceStatus.unpaid ||
              i.status == InvoiceStatus.partial ||
              i.status == InvoiceStatus.overdue,
        )
        .toList();
    final totalRemaining = unpaidInvoices.fold<double>(
      0,
      (sum, i) => sum + i.remainingAmount,
    );

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (unpaidInvoices.isNotEmpty) ...[
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: const Color(0xFFFFF7ED),
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: const Color(0xFFFDBA74)),
              ),
              child: Row(
                children: [
                  const Icon(
                    Icons.account_balance_wallet_outlined,
                    color: Color(0xFFC2410C),
                    size: 28,
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'មានវិក្កយបត្រមិនទាន់បង់ (${unpaidInvoices.length})',
                          style: const TextStyle(
                            fontWeight: FontWeight.w700,
                            color: Color(0xFF9A3412),
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          'នៅជំពាក់សរុប \$${totalRemaining.toStringAsFixed(2)}',
                          style: const TextStyle(
                            fontSize: 13,
                            color: Color(0xFFC2410C),
                          ),
                        ),
                      ],
                    ),
                  ),
                  TextButton(
                    onPressed: () => context.go('/parent/tuition'),
                    child: const Text('មើល'),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),
          ],
          Row(
            children: [
              Expanded(
                child: _ParentStatTile(
                  title: 'អត្រាវត្តមាន',
                  value: _attendanceSummary != null && _attendanceSummary!.total > 0
                      ? '${_attendanceSummary!.ratePercent.toStringAsFixed(1)}%'
                      : '—',
                  subtitle:
                      'អវត្តមាន ${_attendanceSummary?.absent ?? 0} • យឺត ${_attendanceSummary?.late ?? 0}',
                  icon: Icons.fact_check_outlined,
                  color: const Color(0xFF059669),
                  onTap: () => context.go('/parent/attendance'),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _ParentStatTile(
                  title: 'មធ្យមភាគ / GPA',
                  value: _transcript != null && _transcript!.subjects.isNotEmpty
                      ? _transcript!.gpa.toStringAsFixed(2)
                      : '—',
                  subtitle: _transcript != null && _transcript!.subjects.isNotEmpty
                      ? 'និទ្ទេស ${_transcript!.letterGrade} (${_transcript!.labelKm})'
                      : 'មិនទាន់មានពិន្ទុប្រកាស',
                  icon: Icons.school_outlined,
                  color: AppTheme.primary,
                  onTap: () => context.go('/parent/grades'),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  key: const Key('parent_weekly_timetable_button'),
                  onPressed: () => context.go('/parent/timetable'),
                  icon: const Icon(Icons.calendar_view_week_rounded, size: 18),
                  label: const Text('កាលវិភាគ ១ សប្ដាហ៍'),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: OutlinedButton.icon(
                  key: const Key('parent_assignments_button'),
                  onPressed: () => context.go('/parent/assignments'),
                  icon: const Icon(Icons.assignment_outlined, size: 18),
                  label: const Text('កិច្ចការ និងប្រឡង'),
                ),
              ),
            ],
          ),
          const SizedBox(height: 18),
          Text(
            'ការប្រឡងជិតមកដល់របស់កូន',
            style: Theme.of(context).textTheme.titleMedium,
          ),
          const SizedBox(height: 8),
          if (_upcomingExams.isEmpty)
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: AppTheme.card,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppTheme.border),
              ),
              child: const Text(
                'មិនទាន់មានកាលវិភាគប្រឡងជិតមកដល់ទេ',
                style: TextStyle(color: AppTheme.textSecondary, fontSize: 13),
                textAlign: TextAlign.center,
              ),
            )
          else
            ..._upcomingExams.map(
              (ex) => Card(
                margin: const EdgeInsets.only(bottom: 8),
                child: ListTile(
                  leading: const CircleAvatar(
                    backgroundColor: AppTheme.primarySoft,
                    child: Icon(Icons.quiz_outlined, color: AppTheme.primary),
                  ),
                  title: Text(
                    ex.title,
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                  subtitle: Text(
                    '${ex.subjectName ?? '—'} • ${ex.examDate} (${ex.startTime}–${ex.endTime})',
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class _ParentStatTile extends StatelessWidget {
  const _ParentStatTile({
    required this.title,
    required this.value,
    required this.subtitle,
    required this.icon,
    required this.color,
    required this.onTap,
  });

  final String title;
  final String value;
  final String subtitle;
  final IconData icon;
  final Color color;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      borderRadius: BorderRadius.circular(14),
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppTheme.card,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: AppTheme.border),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(icon, color: color, size: 22),
            const SizedBox(height: 8),
            Text(
              title,
              style: const TextStyle(
                fontSize: 12,
                color: AppTheme.textSecondary,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              value,
              style: TextStyle(
                fontSize: 22,
                fontWeight: FontWeight.w800,
                color: color,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              subtitle,
              style: const TextStyle(
                fontSize: 11,
                color: AppTheme.textSecondary,
              ),
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      ),
    );
  }
}
