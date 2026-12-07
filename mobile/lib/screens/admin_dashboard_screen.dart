import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/api_client.dart';
import '../core/app_theme.dart';
import '../core/config.dart';
import '../models/admin_dashboard.dart';
import '../services/sms_api_service.dart';
import '../widgets/error_state.dart';
import '../widgets/loading_state.dart';

class AdminDashboardScreen extends StatefulWidget {
  const AdminDashboardScreen({super.key});

  @override
  State<AdminDashboardScreen> createState() => _AdminDashboardScreenState();
}

class _AdminDashboardScreenState extends State<AdminDashboardScreen> {
  bool _loading = true;
  String? _error;
  AdminDashboardModel? _dashboard;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    final api = context.read<SmsApiService>();
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final data = await api.fetchAdminDashboard();
      if (!mounted) return;
      setState(() {
        _dashboard = data;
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
        _error = 'មិនអាចផ្ទុកផ្ទាំងគ្រប់គ្រងអ្នកគ្រប់គ្រងបានទេ';
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const LoadingState(message: 'កំពុងផ្ទុកស្ថិតិសាលាពី MySQL...');
    }
    if (_error != null) {
      return ErrorState(message: _error!, onRetry: _load);
    }

    final d = _dashboard!;
    final att = d.attendanceToday;
    final t = d.tuition;
    final progress = (t.collectionRatePercent / 100).clamp(0.0, 1.0);

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: AppTheme.primarySoft,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: const Color(0xFFC7D2FE)),
            ),
            child: Row(
              children: [
                const Icon(
                  Icons.desktop_windows_rounded,
                  color: AppTheme.primary,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        d.academicYear != null
                            ? 'ឆ្នាំសិក្សាបច្ចុប្បន្ន៖ ${d.academicYear!.name}'
                            : 'មិនទាន់មានឆ្នាំសិក្សាសកម្ម',
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          color: AppTheme.primary,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        'ការគ្រប់គ្រងពេញលេញ (CRUD) នៅលើ Web Portal៖ ${AppConfig.webAdminUrl}',
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppTheme.textSecondary,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 10,
            crossAxisSpacing: 10,
            childAspectRatio: 1.55,
            children: [
              _AdminKpiCard(
                label: 'សិស្សសរុប',
                value: '${d.studentsCount}',
                helper: 'ចុះឈ្មោះសកម្ម ${d.enrollmentsCount}',
                color: AppTheme.primary,
              ),
              _AdminKpiCard(
                label: 'គ្រូបង្រៀន',
                value: '${d.teachersCount}',
                helper: 'ថ្នាក់ ${d.classesCount} • មុខវិជ្ជា ${d.subjectsCount}',
                color: const Color(0xFF059669),
              ),
              _AdminKpiCard(
                label: 'អាណាព្យាបាល',
                value: '${d.parentsCount}',
                helper: 'គណនីក្នុងប្រព័ន្ធ',
                color: const Color(0xFF0284C7),
              ),
              _AdminKpiCard(
                label: 'វត្តមានថ្ងៃនេះ',
                value: att.total > 0 ? '${att.ratePercent.toStringAsFixed(1)}%' : '—',
                helper: 'វត្ត. ${att.present} • អវត្ត. ${att.absent} • យឺត ${att.late}',
                color: const Color(0xFFD97706),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'សង្ខេបថ្លៃសិក្សា (USD)',
                    style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
                  ),
                  const SizedBox(height: 10),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        'ប្រមូលបាន \$${t.totalCollected.toStringAsFixed(2)}',
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          color: Color(0xFF059669),
                        ),
                      ),
                      Text(
                        'នៅជំពាក់ \$${t.outstandingBalance.toStringAsFixed(2)}',
                        style: const TextStyle(
                          fontWeight: FontWeight.w600,
                          color: Color(0xFFBE123C),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: LinearProgressIndicator(
                      value: progress,
                      minHeight: 8,
                      backgroundColor: const Color(0xFFE2E8F0),
                      color: const Color(0xFF10B981),
                    ),
                  ),
                  const SizedBox(height: 10),
                  Text(
                    'បង់រួច ${t.paidCount} • បង់ខ្លះ ${t.partialCount} • មិនទាន់បង់ ${t.unpaidCount} • ហួសកំណត់ ${t.overdueCount}',
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppTheme.textSecondary,
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),
          Text(
            'ការចុះឈ្មោះចូលថ្នាក់ថ្មីៗ',
            style: Theme.of(context).textTheme.titleMedium,
          ),
          const SizedBox(height: 8),
          if (d.recentEnrollments.isEmpty)
            const _AdminEmptyBox(text: 'មិនទាន់មានការចុះឈ្មោះចូលថ្នាក់ទេ')
          else
            ...d.recentEnrollments.map(
              (e) => Card(
                margin: const EdgeInsets.only(bottom: 8),
                child: ListTile(
                  title: Text(
                    e.studentName,
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                  subtitle: Text(
                    '${e.studentCode} • ថ្នាក់ ${e.classCode} • ${e.enrolledDate ?? ''}',
                  ),
                  trailing: Text(
                    e.statusLabelKm,
                    style: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: AppTheme.primary,
                    ),
                  ),
                ),
              ),
            ),
          const SizedBox(height: 16),
          Text(
            'ការបង់ប្រាក់ថ្មីៗ',
            style: Theme.of(context).textTheme.titleMedium,
          ),
          const SizedBox(height: 8),
          if (d.recentPayments.isEmpty)
            const _AdminEmptyBox(text: 'មិនទាន់មានកំណត់ត្រាបង់ប្រាក់ទេ')
          else
            ...d.recentPayments.map(
              (p) => Card(
                margin: const EdgeInsets.only(bottom: 8),
                child: ListTile(
                  title: Text(
                    p.studentName.isEmpty ? p.receiptNumber : p.studentName,
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                  subtitle: Text(
                    '${p.receiptNumber} • ${p.methodLabelKm} • ${p.paidAt ?? ''}',
                  ),
                  trailing: Text(
                    '\$${p.amount.toStringAsFixed(2)}',
                    style: const TextStyle(
                      fontWeight: FontWeight.w700,
                      color: Color(0xFF059669),
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class _AdminKpiCard extends StatelessWidget {
  const _AdminKpiCard({
    required this.label,
    required this.value,
    required this.helper,
    required this.color,
  });

  final String label;
  final String value;
  final String helper;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppTheme.card,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Text(
            label,
            style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary),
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
          const SizedBox(height: 2),
          Text(
            helper,
            style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }
}

class _AdminEmptyBox extends StatelessWidget {
  const _AdminEmptyBox({required this.text});

  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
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
