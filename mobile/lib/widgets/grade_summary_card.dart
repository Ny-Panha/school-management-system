import 'package:flutter/material.dart';

import '../core/app_theme.dart';
import '../core/khmer_enums.dart';
import 'status_badge.dart';

class GradeSummaryCard extends StatelessWidget {
  const GradeSummaryCard({
    super.key,
    required this.subjectName,
    required this.assessmentLabel,
    required this.score,
    required this.maxScore,
    this.letterGrade,
    this.gpaPoint,
    required this.passed,
    this.remark,
    this.onTap,
  });

  final String subjectName;
  final String assessmentLabel;
  final double score;
  final double maxScore;
  final String? letterGrade;
  final double? gpaPoint;
  final bool passed;
  final String? remark;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final ratio = maxScore > 0 ? (score / maxScore).clamp(0.0, 1.0) : 0.0;
    final tone = AppTheme.toneColors(
      passed ? StatusTone.success : StatusTone.danger,
    );

    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          subjectName,
                          style: Theme.of(context).textTheme.titleMedium,
                        ),
                        const SizedBox(height: 2),
                        Text(
                          assessmentLabel,
                          style: Theme.of(context).textTheme.bodySmall,
                        ),
                      ],
                    ),
                  ),
                  StatusBadge(
                    label: passed ? 'ជាប់' : 'ធ្លាក់',
                    tone: passed ? StatusTone.success : StatusTone.danger,
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Text(
                    'ពិន្ទុ៖ ${score.toStringAsFixed(2)} / ${maxScore.toStringAsFixed(0)}',
                    style: AppTheme.tabularNumber.copyWith(
                      fontSize: 14,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.textPrimary,
                    ),
                  ),
                  const Spacer(),
                  if (letterGrade != null)
                    Text(
                      'និទ្ទេស $letterGrade',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        color: tone.foreground,
                      ),
                    ),
                  if (gpaPoint != null) ...[
                    const SizedBox(width: 8),
                    Text(
                      'GPA ${gpaPoint!.toStringAsFixed(2)}',
                      style: AppTheme.tabularNumber.copyWith(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.textSecondary,
                      ),
                    ),
                  ],
                ],
              ),
              const SizedBox(height: 8),
              ClipRRect(
                borderRadius: BorderRadius.circular(999),
                child: LinearProgressIndicator(
                  value: ratio,
                  minHeight: 7,
                  backgroundColor: AppTheme.border,
                  valueColor: AlwaysStoppedAnimation<Color>(tone.foreground),
                ),
              ),
              if (remark != null && remark!.trim().isNotEmpty) ...[
                const SizedBox(height: 8),
                Text(
                  'មតិគ្រូ៖ $remark',
                  style: Theme.of(context).textTheme.bodySmall,
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
