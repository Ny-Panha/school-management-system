import 'dart:async';

import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';

import '../core/api_client.dart';
import '../core/app_theme.dart';
import '../models/admin_dashboard.dart';
import '../models/admin_entities.dart';
import '../models/invoice.dart';
import '../services/sms_api_service.dart';
import '../widgets/admin_crud_modals.dart';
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

  final _searchCtrl = TextEditingController();
  Timer? _searchDebounce;
  bool _searching = false;
  List<StudentRecordModel> _searchStudents = const [];
  List<TeacherRecordModel> _searchTeachers = const [];
  List<InvoiceModel> _searchInvoices = const [];

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  @override
  void dispose() {
    _searchDebounce?.cancel();
    _searchCtrl.dispose();
    super.dispose();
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

  void _onSearchChanged(String raw) {
    _searchDebounce?.cancel();
    final q = raw.trim();
    if (q.isEmpty) {
      setState(() {
        _searching = false;
        _searchStudents = const [];
        _searchTeachers = const [];
        _searchInvoices = const [];
      });
      return;
    }
    _searchDebounce = Timer(const Duration(milliseconds: 350), () async {
      if (!mounted) return;
      setState(() => _searching = true);
      final api = context.read<SmsApiService>();
      try {
        final results = await Future.wait<dynamic>([
          api.fetchStudents(search: q),
          api.fetchTeachers(search: q),
          api.fetchInvoices(search: q),
        ]);
        if (!mounted) return;
        setState(() {
          _searchStudents = (results[0] as List<StudentRecordModel>).take(5).toList();
          _searchTeachers = (results[1] as List<TeacherRecordModel>).take(5).toList();
          _searchInvoices = (results[2] as List<InvoiceModel>).take(5).toList();
          _searching = false;
        });
      } catch (_) {
        if (!mounted) return;
        setState(() => _searching = false);
      }
    });
  }

  Future<void> _runQuickAction(Future<bool> Function() action, String okMsg) async {
    final saved = await action();
    if (!mounted) return;
    if (saved) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(okMsg)));
      await _load();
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
    final hasSearchQuery = _searchCtrl.text.trim().isNotEmpty;

    return LayoutBuilder(
      builder: (context, constraints) {
        final isWide = constraints.maxWidth >= 760;
        final kpiCols = isWide ? 4 : 2;

        return RefreshIndicator(
          onRefresh: _load,
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              // 1. Academic Year Header + Global Search
              if (isWide)
                Row(
                  children: [
                    Expanded(flex: 3, child: _buildYearBanner(d)),
                    const SizedBox(width: 12),
                    Expanded(flex: 2, child: _buildGlobalSearchField()),
                  ],
                )
              else ...[
                _buildYearBanner(d),
                const SizedBox(height: 10),
                _buildGlobalSearchField(),
              ],

              if (hasSearchQuery) ...[
                const SizedBox(height: 10),
                _buildSearchResultsCard(),
              ],

              const SizedBox(height: 14),

              // 2. Compact Fixed-Height KPI Cards (4-col desktop, 2-col mobile)
              GridView.builder(
                key: const Key('admin_kpi_grid'),
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                itemCount: 4,
                gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                  crossAxisCount: kpiCols,
                  mainAxisSpacing: 10,
                  crossAxisSpacing: 10,
                  mainAxisExtent: 116,
                ),
                itemBuilder: (_, index) {
                  switch (index) {
                    case 0:
                      return _AdminKpiCard(
                        icon: Icons.groups_rounded,
                        label: 'សិស្សសរុប',
                        value: '${d.studentsCount}',
                        helper: 'ចុះឈ្មោះសកម្ម ${d.enrollmentsCount}',
                        color: AppTheme.primary,
                        onTap: () => context.go('/admin/manage'),
                      );
                    case 1:
                      return _AdminKpiCard(
                        icon: Icons.school_rounded,
                        label: 'គ្រូបង្រៀន',
                        value: '${d.teachersCount}',
                        helper: 'ថ្នាក់ ${d.classesCount} • មុខវិជ្ជា ${d.subjectsCount}',
                        color: const Color(0xFF059669),
                        onTap: () => context.go('/admin/manage'),
                      );
                    case 2:
                      return _AdminKpiCard(
                        icon: Icons.family_restroom_rounded,
                        label: 'អាណាព្យាបាល',
                        value: '${d.parentsCount}',
                        helper: 'គណនីក្នុងប្រព័ន្ធ',
                        color: const Color(0xFF0284C7),
                        onTap: () => context.go('/admin/manage'),
                      );
                    default:
                      return _AdminKpiCard(
                        icon: Icons.fact_check_rounded,
                        label: 'វត្តមានថ្ងៃនេះ',
                        value: att.total > 0
                            ? '${att.ratePercent.toStringAsFixed(1)}%'
                            : '—',
                        helper:
                            'វត្ត. ${att.present} • អវត្ត. ${att.absent} • យឺត ${att.late}',
                        color: const Color(0xFFD97706),
                      );
                  }
                },
              ),

              const SizedBox(height: 16),

              // 3. Quick Actions Grid (Direct Real MySQL CRUD Modals)
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    'សកម្មភាពរហ័ស (Quick Actions)',
                    style: Theme.of(context).textTheme.titleMedium,
                  ),
                  TextButton.icon(
                    onPressed: () => context.go('/admin/manage'),
                    icon: const Icon(Icons.open_in_new_rounded, size: 16),
                    label: const Text('គ្រប់គ្រងទាំងអស់'),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Wrap(
                key: const Key('admin_quick_actions'),
                spacing: 8,
                runSpacing: 8,
                children: [
                  _QuickActionChip(
                    icon: Icons.person_add_alt_1_rounded,
                    label: '+ បន្ថែមសិស្ស',
                    color: AppTheme.primary,
                    onTap: () => _runQuickAction(
                      () => showStudentDialog(context),
                      'បានបន្ថែមសិស្សថ្មីជោគជ័យ',
                    ),
                  ),
                  _QuickActionChip(
                    icon: Icons.badge_rounded,
                    label: '+ បន្ថែមគ្រូ',
                    color: const Color(0xFF059669),
                    onTap: () => _runQuickAction(
                      () => showTeacherDialog(context),
                      'បានបន្ថែមគ្រូបង្រៀនជោគជ័យ',
                    ),
                  ),
                  _QuickActionChip(
                    icon: Icons.class_rounded,
                    label: '+ បង្កើតថ្នាក់',
                    color: const Color(0xFF0284C7),
                    onTap: () => _runQuickAction(
                      () => showSchoolClassDialog(context),
                      'បានបង្កើតថ្នាក់រៀនជោគជ័យ',
                    ),
                  ),
                  _QuickActionChip(
                    icon: Icons.how_to_reg_rounded,
                    label: '+ ចុះឈ្មោះសិស្ស',
                    color: const Color(0xFF7C3AED),
                    onTap: () => _runQuickAction(
                      () => showEnrollmentDialog(context),
                      'បានចុះឈ្មោះសិស្សចូលថ្នាក់ជោគជ័យ',
                    ),
                  ),
                  _QuickActionChip(
                    icon: Icons.calendar_month_rounded,
                    label: '+ បង្កើតកាលវិភាគ',
                    color: const Color(0xFFD97706),
                    onTap: () => _runQuickAction(
                      () => showScheduleDialog(context),
                      'បានបង្កើតកាលវិភាគជោគជ័យ',
                    ),
                  ),
                  _QuickActionChip(
                    icon: Icons.receipt_long_rounded,
                    label: '+ ចេញវិក្កយបត្រ',
                    color: const Color(0xFF0F766E),
                    onTap: () => _runQuickAction(
                      () => showIssueInvoiceDialog(context),
                      'បានចេញវិក្កយបត្រជោគជ័យ',
                    ),
                  ),
                  _QuickActionChip(
                    icon: Icons.campaign_rounded,
                    label: '+ ផ្ញើសារជូនដំណឹង',
                    color: const Color(0xFFBE123C),
                    onTap: () => _runQuickAction(
                      () => showBroadcastNotificationDialog(context),
                      'បានផ្ញើសារជូនដំណឹងជោគជ័យ',
                    ),
                  ),
                ],
              ),

              const SizedBox(height: 16),

              // 4. Summary Bars: Attendance Breakdown + Tuition Collection
              if (isWide)
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(child: _buildAttendanceBreakdownCard(att)),
                    const SizedBox(width: 12),
                    Expanded(child: _buildTuitionSummaryCard(t, progress)),
                  ],
                )
              else ...[
                _buildAttendanceBreakdownCard(att),
                const SizedBox(height: 12),
                _buildTuitionSummaryCard(t, progress),
              ],

              const SizedBox(height: 16),

              // 5. Recent Enrollments & Recent Payments
              if (isWide)
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(child: _buildRecentEnrollments(context, d)),
                    const SizedBox(width: 12),
                    Expanded(child: _buildRecentPayments(context, d)),
                  ],
                )
              else ...[
                _buildRecentEnrollments(context, d),
                const SizedBox(height: 16),
                _buildRecentPayments(context, d),
              ],
            ],
          ),
        );
      },
    );
  }

  Widget _buildYearBanner(AdminDashboardModel d) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: AppTheme.primarySoft,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFC7D2FE)),
      ),
      child: Row(
        children: [
          const Icon(Icons.school_rounded, color: AppTheme.primary),
          const SizedBox(width: 10),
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
                Text(
                  'ទិន្នន័យផ្ទាល់ពី MySQL • ថ្នាក់ ${d.classesCount} • មុខវិជ្ជា ${d.subjectsCount}',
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
    );
  }

  Widget _buildGlobalSearchField() {
    return TextField(
      key: const Key('admin_global_search'),
      controller: _searchCtrl,
      onChanged: _onSearchChanged,
      decoration: InputDecoration(
        hintText: 'ស្វែងរក សិស្ស, គ្រូ, ឬ វិក្កយបត្រ...',
        prefixIcon: const Icon(Icons.search_rounded),
        suffixIcon: _searchCtrl.text.isNotEmpty
            ? IconButton(
                icon: const Icon(Icons.close_rounded, size: 18),
                onPressed: () {
                  _searchCtrl.clear();
                  _onSearchChanged('');
                },
              )
            : null,
        filled: true,
        fillColor: AppTheme.card,
        contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      ),
    );
  }

  Widget _buildSearchResultsCard() {
    if (_searching) {
      return const Card(
        child: Padding(
          padding: EdgeInsets.all(14),
          child: Row(
            children: [
              SizedBox(
                width: 18,
                height: 18,
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
              SizedBox(width: 10),
              Text('កំពុងស្វែងរកក្នុងមូលដ្ឋានទិន្នន័យ...'),
            ],
          ),
        ),
      );
    }

    final total =
        _searchStudents.length + _searchTeachers.length + _searchInvoices.length;
    if (total == 0) {
      return const Card(
        child: Padding(
          padding: EdgeInsets.all(14),
          child: Text(
            'រកមិនឃើញលទ្ធផលទេ',
            style: TextStyle(color: AppTheme.textSecondary),
          ),
        ),
      );
    }

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'លទ្ធផលស្វែងរក ($total)',
              style: const TextStyle(fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 6),
            ..._searchStudents.map(
              (s) => ListTile(
                dense: true,
                leading: const Icon(Icons.person_outline, color: AppTheme.primary),
                title: Text(s.displayName),
                subtitle: Text('សិស្ស • ${s.studentCode}'),
                onTap: () => context.go('/admin/manage'),
              ),
            ),
            ..._searchTeachers.map(
              (t) => ListTile(
                dense: true,
                leading: const Icon(Icons.school_outlined, color: Color(0xFF059669)),
                title: Text(t.displayName),
                subtitle: Text('គ្រូបង្រៀន • ${t.teacherCode}'),
                onTap: () => context.go('/admin/manage'),
              ),
            ),
            ..._searchInvoices.map(
              (inv) => ListTile(
                dense: true,
                leading: const Icon(Icons.receipt_long_outlined, color: Color(0xFFD97706)),
                title: Text('${inv.invoiceNumber} — ${inv.title}'),
                subtitle: Text('${inv.studentName ?? ''} • ${inv.status.labelKm}'),
                trailing: Text(inv.currency.format(inv.totalAmount)),
                onTap: () async {
                  final changed = await showInvoicePaymentDialog(
                    context,
                    invoiceId: inv.id,
                  );
                  if (changed && mounted) _load();
                },
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildAttendanceBreakdownCard(AdminAttendanceToday att) {
    final total = att.total == 0 ? 1 : att.total;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'ស្ថានភាពវត្តមានថ្ងៃនេះ',
                  style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
                ),
                Text(
                  att.total > 0 ? '${att.ratePercent.toStringAsFixed(1)}%' : '—',
                  style: const TextStyle(
                    fontWeight: FontWeight.w800,
                    color: AppTheme.primary,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            ClipRRect(
              borderRadius: BorderRadius.circular(8),
              child: SizedBox(
                height: 10,
                child: att.total == 0
                    ? Container(color: const Color(0xFFE2E8F0))
                    : Row(
                        children: [
                          if (att.present > 0)
                            Expanded(
                              flex: att.present,
                              child: Container(color: const Color(0xFF10B981)),
                            ),
                          if (att.late > 0)
                            Expanded(
                              flex: att.late,
                              child: Container(color: const Color(0xFFF59E0B)),
                            ),
                          if (att.excused > 0)
                            Expanded(
                              flex: att.excused,
                              child: Container(color: const Color(0xFF0284C7)),
                            ),
                          if (att.absent > 0)
                            Expanded(
                              flex: att.absent,
                              child: Container(color: const Color(0xFFE11D48)),
                            ),
                        ],
                      ),
              ),
            ),
            const SizedBox(height: 10),
            Wrap(
              spacing: 12,
              runSpacing: 6,
              children: [
                _LegendDot(
                  color: const Color(0xFF10B981),
                  label: 'វត្តមាន ${att.present}',
                ),
                _LegendDot(
                  color: const Color(0xFFF59E0B),
                  label: 'យឺត ${att.late}',
                ),
                _LegendDot(
                  color: const Color(0xFF0284C7),
                  label: 'មានច្បាប់ ${att.excused}',
                ),
                _LegendDot(
                  color: const Color(0xFFE11D48),
                  label: 'អវត្តមាន ${att.absent}',
                ),
                Text(
                  'សរុប ${att.total > 0 ? total : 0}',
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppTheme.textSecondary,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildTuitionSummaryCard(AdminTuitionSummary t, double progress) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'សង្ខេបថ្លៃសិក្សា (USD)',
                  style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
                ),
                Text(
                  '${t.collectionRatePercent.toStringAsFixed(1)}%',
                  style: const TextStyle(
                    fontWeight: FontWeight.w800,
                    color: Color(0xFF059669),
                  ),
                ),
              ],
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
                minHeight: 10,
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
    );
  }

  Widget _buildRecentEnrollments(BuildContext context, AdminDashboardModel d) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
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
                dense: true,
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
      ],
    );
  }

  Widget _buildRecentPayments(BuildContext context, AdminDashboardModel d) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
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
                dense: true,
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
    );
  }
}

class _AdminKpiCard extends StatelessWidget {
  const _AdminKpiCard({
    required this.icon,
    required this.label,
    required this.value,
    required this.helper,
    required this.color,
    this.onTap,
  });

  final IconData icon;
  final String label;
  final String value;
  final String helper;
  final Color color;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(14),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppTheme.card,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: AppTheme.border),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                Container(
                  width: 30,
                  height: 30,
                  decoration: BoxDecoration(
                    color: color.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Icon(icon, size: 17, color: color),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    label,
                    style: const TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w600,
                      color: AppTheme.textSecondary,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
            Text(
              value,
              style: TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.w800,
                color: color,
              ),
            ),
            Text(
              helper,
              style: const TextStyle(
                fontSize: 11.5,
                color: AppTheme.textSecondary,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      ),
    );
  }
}

class _QuickActionChip extends StatelessWidget {
  const _QuickActionChip({
    required this.icon,
    required this.label,
    required this.color,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final Color color;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return ActionChip(
      avatar: Icon(icon, size: 17, color: color),
      label: Text(
        label,
        style: TextStyle(
          fontWeight: FontWeight.w600,
          color: color,
          fontSize: 13,
        ),
      ),
      backgroundColor: color.withValues(alpha: 0.08),
      side: BorderSide(color: color.withValues(alpha: 0.25)),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      onPressed: onTap,
    );
  }
}

class _LegendDot extends StatelessWidget {
  const _LegendDot({required this.color, required this.label});

  final Color color;
  final String label;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 9,
          height: 9,
          decoration: BoxDecoration(color: color, shape: BoxShape.circle),
        ),
        const SizedBox(width: 5),
        Text(
          label,
          style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary),
        ),
      ],
    );
  }
}

class _AdminEmptyBox extends StatelessWidget {
  const _AdminEmptyBox({required this.text});

  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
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
