import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/api_client.dart';
import '../core/app_theme.dart';
import '../core/khmer_enums.dart';
import '../models/academics.dart';
import '../providers/auth_provider.dart';
import '../services/sms_api_service.dart';
import '../widgets/empty_state.dart';
import '../widgets/error_state.dart';
import '../widgets/loading_state.dart';

class StudentAcademicsScreen extends StatefulWidget {
  const StudentAcademicsScreen({super.key});

  @override
  State<StudentAcademicsScreen> createState() => _StudentAcademicsScreenState();
}

class _StudentAcademicsScreenState extends State<StudentAcademicsScreen> {
  int _segment = 0; // 0 = Assignments, 1 = Exam Sessions
  bool _loading = true;
  String? _error;
  int? _loadedStudentId;
  List<AssignmentModel> _assignments = const [];
  List<ExamSessionModel> _exams = const [];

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
    final isParent = auth.user?.role == UserRole.parent;
    final studentId = auth.activeStudentId;
    _loadedStudentId = studentId;

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final results = await Future.wait<dynamic>([
        api.fetchAssignments(studentId: isParent ? studentId : null),
        api.fetchExamSessions(),
      ]);
      if (!mounted) return;
      setState(() {
        _assignments = results[0] as List<AssignmentModel>;
        _exams = results[1] as List<ExamSessionModel>;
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
        _error = 'មិនអាចផ្ទុកកិច្ចការ និងកាលវិភាគប្រឡងបានទេ';
        _loading = false;
      });
    }
  }

  Future<void> _openSubmitDialog(AssignmentModel assignment) async {
    final controller = TextEditingController(
      text: assignment.mySubmission?.content ?? '',
    );
    final api = context.read<SmsApiService>();

    final submitted = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(assignment.title),
        content: TextField(
          controller: controller,
          maxLines: 5,
          decoration: const InputDecoration(
            labelText: 'ចម្លើយ ឬតំណភ្ជាប់ឯកសារ',
            hintText: 'វាយបញ្ចូលចម្លើយរបស់អ្នកនៅទីនេះ...',
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: const Text('បោះបង់'),
          ),
          FilledButton(
            onPressed: () async {
              final text = controller.text.trim();
              if (text.isEmpty) return;
              try {
                await api.submitAssignment(
                  assignmentId: assignment.id,
                  content: text,
                );
                if (ctx.mounted) Navigator.of(ctx).pop(true);
              } on ApiException catch (e) {
                if (!ctx.mounted) return;
                ScaffoldMessenger.of(ctx).showSnackBar(
                  SnackBar(content: Text(e.message)),
                );
              }
            },
            child: const Text('បញ្ជូនចម្លើយ'),
          ),
        ],
      ),
    );

    controller.dispose();
    if (submitted == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('បានបញ្ជូនកិច្ចការផ្ទះដោយជោគជ័យ!')),
      );
      await _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const LoadingState(message: 'កំពុងផ្ទុកកិច្ចការ និងការប្រឡង...');
    }
    if (_error != null) {
      return ErrorState(message: _error!, onRetry: _load);
    }

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
          child: SegmentedButton<int>(
            segments: [
              ButtonSegment(
                value: 0,
                icon: const Icon(Icons.assignment_outlined),
                label: Text('កិច្ចការផ្ទះ (${_assignments.length})'),
              ),
              ButtonSegment(
                value: 1,
                icon: const Icon(Icons.quiz_outlined),
                label: Text('ប្រឡង (${_exams.length})'),
              ),
            ],
            selected: {_segment},
            onSelectionChanged: (sel) => setState(() => _segment = sel.first),
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: _load,
            child: _segment == 0 ? _buildAssignmentsList() : _buildExamsList(),
          ),
        ),
      ],
    );
  }

  Widget _buildAssignmentsList() {
    final isParent = context.watch<AuthProvider>().user?.role == UserRole.parent;
    if (_assignments.isEmpty) {
      return ListView(
        children: const [
          SizedBox(height: 80),
          EmptyState(
            icon: Icons.assignment_turned_in_outlined,
            title: 'មិនទាន់មានកិច្ចការផ្ទះទេ',
            description: 'កិច្ចការផ្ទះដែលគ្រូបានដាក់នឹងបង្ហាញនៅទីនេះ។',
          ),
        ],
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _assignments.length,
      itemBuilder: (context, index) {
        final item = _assignments[index];
        final sub = item.mySubmission;

        return Card(
          margin: const EdgeInsets.only(bottom: 12),
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        item.title,
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          fontSize: 15,
                        ),
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color: sub != null
                            ? const Color(0xFFD1FAE5)
                            : const Color(0xFFFEF3C7),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Text(
                        sub != null
                            ? (sub.statusLabelKm ?? 'បានបញ្ជូន')
                            : 'មិនទាន់បញ្ជូន',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: sub != null
                              ? const Color(0xFF065F46)
                              : const Color(0xFF92400E),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 6),
                Text(
                  '${item.subjectName ?? '—'} • គ្រូ៖ ${item.teacherName ?? '—'}',
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppTheme.textSecondary,
                  ),
                ),
                if (item.description != null &&
                    item.description!.trim().isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Text(
                    item.description!,
                    style: const TextStyle(fontSize: 13),
                  ),
                ],
                const SizedBox(height: 10),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      'ផុតកំណត់៖ ${item.dueAt ?? '—'}',
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppTheme.textSecondary,
                      ),
                    ),
                    if (sub?.score != null)
                      Text(
                        'ពិន្ទុ៖ ${sub!.score}/${item.maxScore.toStringAsFixed(0)}',
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          color: AppTheme.primary,
                        ),
                      )
                    else if (!isParent && item.status == 'PUBLISHED')
                      FilledButton.tonal(
                        onPressed: () => _openSubmitDialog(item),
                        child: Text(
                          sub == null ? 'បញ្ជូនចម្លើយ' : 'កែចម្លើយ',
                        ),
                      ),
                  ],
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildExamsList() {
    if (_exams.isEmpty) {
      return ListView(
        children: const [
          SizedBox(height: 80),
          EmptyState(
            icon: Icons.quiz_outlined,
            title: 'មិនទាន់មានកាលវិភាគប្រឡងទេ',
            description: 'កាលវិភាគប្រឡងរបស់ថ្នាក់អ្នកនឹងបង្ហាញនៅទីនេះ។',
          ),
        ],
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _exams.length,
      itemBuilder: (context, index) {
        final ex = _exams[index];
        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          child: ListTile(
            leading: const CircleAvatar(
              backgroundColor: AppTheme.primarySoft,
              child: Icon(Icons.event_note_rounded, color: AppTheme.primary),
            ),
            title: Text(
              ex.title,
              style: const TextStyle(fontWeight: FontWeight.w700),
            ),
            subtitle: Text(
              '${ex.subjectName ?? '—'} • បន្ទប់៖ ${ex.room ?? '—'}\nថ្ងៃប្រឡង៖ ${ex.examDate} (${ex.startTime}–${ex.endTime})',
            ),
            isThreeLine: true,
            trailing: Text(
              ex.statusLabelKm ?? ex.status ?? '',
              style: const TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: AppTheme.primary,
              ),
            ),
          ),
        );
      },
    );
  }
}
