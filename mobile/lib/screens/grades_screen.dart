import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_theme.dart';
import '../core/khmer_enums.dart';
import '../models/grade.dart';
import '../providers/auth_provider.dart';
import '../services/sms_api_service.dart';
import '../widgets/empty_state.dart';
import '../widgets/error_state.dart';
import '../widgets/grade_summary_card.dart';
import '../widgets/loading_state.dart';
import '../widgets/status_badge.dart';

class GradesScreen extends StatefulWidget {
  const GradesScreen({super.key});

  @override
  State<GradesScreen> createState() => _GradesScreenState();
}

class _GradesScreenState extends State<GradesScreen> {
  bool _loading = true;
  String? _error;
  TermCode? _selectedTerm;
  TranscriptModel? _transcript;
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
        _transcript = null;
      });
      return;
    }

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final result = await api.fetchTranscript(
        studentId: studentId,
        termCode: _selectedTerm,
      );
      if (mounted) {
        setState(() {
          _transcript = result;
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
      return const LoadingState(variant: LoadingVariant.skeletonCards);
    }

    if (_error != null) {
      return ErrorState(message: _error, onRetry: _load);
    }

    final transcript = _transcript;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                ChoiceChip(
                  label: const Text('គ្រប់ឆមាស'),
                  selected: _selectedTerm == null,
                  onSelected: (_) {
                    setState(() => _selectedTerm = null);
                    _load();
                  },
                ),
                const SizedBox(width: 8),
                ...TermCode.values.map(
                  (t) => Padding(
                    padding: const EdgeInsets.only(right: 8),
                    child: ChoiceChip(
                      label: Text(t.labelKm),
                      selected: _selectedTerm == t,
                      onSelected: (_) {
                        setState(() => _selectedTerm = t);
                        _load();
                      },
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          if (transcript == null || transcript.subjects.isEmpty)
            const EmptyState(
              icon: Icons.school_outlined,
              title: 'មិនទាន់មានពិន្ទុដែលបានផ្សព្វផ្សាយទេ',
              description: 'ពិន្ទុ និងព្រឹត្តិបត្រពិន្ទុនឹងបង្ហាញនៅទីនេះពេលគ្រូផ្សព្វផ្សាយ។',
            )
          else ...[
            Card(
              color: AppTheme.primarySoft,
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            'ព្រឹត្តិបត្រពិន្ទុ (${transcript.className ?? '—'})',
                            style: Theme.of(context).textTheme.titleMedium,
                          ),
                        ),
                        StatusBadge(
                          label: transcript.passed ? 'ជាប់' : 'ធ្លាក់',
                          tone: transcript.passed
                              ? StatusTone.success
                              : StatusTone.danger,
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        _kpi(
                          'មធ្យមភាគ',
                          '${transcript.overallWeightedAverage.toStringAsFixed(2)}%',
                        ),
                        _kpi('GPA', transcript.gpa.toStringAsFixed(2)),
                        _kpi(
                          'និទ្ទេស',
                          '${transcript.letterGrade} (${transcript.labelKm})',
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 14),
            ...transcript.subjects.map(
              (subj) => Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: GradeSummaryCard(
                  subjectName: subj.displayName,
                  assessmentLabel:
                      '${subj.code} • ក្រេឌីត ${subj.credits.toStringAsFixed(1)} • ${subj.assessments.length} វិញ្ញាសា',
                  score: subj.weightedAverage,
                  maxScore: 100,
                  letterGrade: subj.letterGrade,
                  gpaPoint: subj.gpaPoint,
                  passed: subj.passed,
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _kpi(String label, String value) {
    return Expanded(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: const TextStyle(fontSize: 11, color: AppTheme.textMuted),
          ),
          const SizedBox(height: 2),
          Text(
            value,
            style: AppTheme.tabularNumber.copyWith(
              fontSize: 14,
              fontWeight: FontWeight.w800,
              color: AppTheme.primary,
            ),
          ),
        ],
      ),
    );
  }
}
