import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_theme.dart';
import '../core/khmer_enums.dart';
import '../models/attendance.dart';
import '../providers/auth_provider.dart';
import '../services/sms_api_service.dart';
import '../widgets/empty_state.dart';
import '../widgets/error_state.dart';
import '../widgets/loading_state.dart';
import '../widgets/status_badge.dart';

class AttendanceScreen extends StatefulWidget {
  const AttendanceScreen({super.key});

  @override
  State<AttendanceScreen> createState() => _AttendanceScreenState();
}

class _AttendanceScreenState extends State<AttendanceScreen> {
  bool _loading = true;
  String? _error;
  AttendanceSummaryModel? _summary;
  List<AttendanceModel> _records = const [];
  int? _loadedStudentId;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final studentId = context.watch<AuthProvider>().activeStudentId;
    if (_loadedStudentId != studentId && !_loading) {
      _load();
    }
  }

  Future<void> _load() async {
    final auth = context.read<AuthProvider>();
    final api = context.read<SmsApiService>();
    final studentId = auth.activeStudentId;
    _loadedStudentId = studentId;

    if (studentId == null) {
      setState(() {
        _loading = false;
        _records = const [];
        _summary = null;
      });
      return;
    }

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final results = await Future.wait([
        api.fetchAttendanceSummary(studentId),
        api.fetchAttendances(studentId: studentId),
      ]);
      if (mounted) {
        setState(() {
          _summary = results[0] as AttendanceSummaryModel;
          _records = results[1] as List<AttendanceModel>;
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
    if (_loading) {
      return const LoadingState(variant: LoadingVariant.skeletonList);
    }

    if (_error != null) {
      return ErrorState(message: _error, onRetry: _load);
    }

    final summary = _summary;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (summary != null) ...[
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Text(
                          'សង្ខេបវត្តមាន',
                          style: Theme.of(context).textTheme.titleMedium,
                        ),
                        const Spacer(),
                        StatusBadge(
                          label: 'អត្រា ${summary.ratePercent.toStringAsFixed(1)}%',
                          tone: summary.ratePercent >= 80
                              ? StatusTone.success
                              : StatusTone.warning,
                        ),
                      ],
                    ),
                    const SizedBox(height: 14),
                    Row(
                      children: [
                        _statBox('វត្តមាន', summary.present, StatusTone.success),
                        const SizedBox(width: 8),
                        _statBox('អវត្តមាន', summary.absent, StatusTone.danger),
                        const SizedBox(width: 8),
                        _statBox('មកយឺត', summary.late, StatusTone.warning),
                        const SizedBox(width: 8),
                        _statBox('មានច្បាប់', summary.excused, StatusTone.info),
                      ],
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 16),
          ],
          Text('ប្រវត្តិវត្តមានថ្មីៗ', style: Theme.of(context).textTheme.titleMedium),
          const SizedBox(height: 10),
          if (_records.isEmpty)
            const EmptyState(
              icon: Icons.fact_check_outlined,
              title: 'មិនទាន់មានកំណត់ត្រាវត្តមានទេ',
            )
          else
            ..._records.map(
              (item) => Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: Card(
                  child: ListTile(
                    title: Text(
                      item.attendanceDate,
                      style: AppTheme.tabularNumber.copyWith(
                        fontWeight: FontWeight.w700,
                        fontSize: 14,
                      ),
                    ),
                    subtitle: Text(
                      [
                        if (item.subjectName != null) item.subjectName!,
                        if (item.className != null) item.className!,
                        if (item.note != null && item.note!.isNotEmpty)
                          'កំណត់ចំណាំ៖ ${item.note}',
                      ].join(' • '),
                    ),
                    trailing: StatusBadge(
                      label: item.status.labelKm,
                      tone: item.status.tone,
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _statBox(String label, int count, StatusTone tone) {
    final colors = AppTheme.toneColors(tone);
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 6),
        decoration: BoxDecoration(
          color: colors.background,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: colors.border),
        ),
        child: Column(
          children: [
            Text(
              '$count',
              style: AppTheme.tabularNumber.copyWith(
                fontSize: 18,
                fontWeight: FontWeight.w800,
                color: colors.foreground,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              label,
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w600,
                color: colors.foreground,
              ),
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      ),
    );
  }
}
