import 'package:flutter/material.dart';

import '../core/app_theme.dart';
import '../core/khmer_enums.dart';

class AttendanceToggleRow extends StatelessWidget {
  const AttendanceToggleRow({
    super.key,
    this.rollNumber,
    required this.studentName,
    required this.studentCode,
    this.status,
    this.note,
    this.disabled = false,
    this.hasError = false,
    required this.onChangeStatus,
    this.onPressNote,
  });

  final String? rollNumber;
  final String studentName;
  final String studentCode;
  final AttendanceStatus? status;
  final String? note;
  final bool disabled;
  final bool hasError;
  final ValueChanged<AttendanceStatus> onChangeStatus;
  final VoidCallback? onPressNote;

  @override
  Widget build(BuildContext context) {
    final dangerColors = AppTheme.toneColors(StatusTone.danger);
    final hasNote = note != null && note!.trim().isNotEmpty;

    return Card(
      clipBehavior: Clip.antiAlias,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(
          color: hasError ? dangerColors.foreground : AppTheme.border,
          width: hasError ? 1.5 : 1,
        ),
      ),
      child: Opacity(
        opacity: disabled ? 0.6 : 1.0,
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  CircleAvatar(
                    radius: 16,
                    backgroundColor: AppTheme.primarySoft,
                    child: Text(
                      (rollNumber != null && rollNumber!.trim().isNotEmpty)
                          ? rollNumber!
                          : '#',
                      style: AppTheme.tabularNumber.copyWith(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.primary,
                      ),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          studentName,
                          style: const TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w700,
                            color: AppTheme.textPrimary,
                            height: 1.4,
                          ),
                        ),
                        Text(
                          status == null ? '$studentCode • មិនទាន់ស្រង់' : studentCode,
                          style: Theme.of(context).textTheme.bodySmall,
                        ),
                      ],
                    ),
                  ),
                  if (onPressNote != null)
                    IconButton(
                      tooltip: 'កំណត់ចំណាំ',
                      onPressed: disabled ? null : onPressNote,
                      icon: Badge(
                        isLabelVisible: hasNote,
                        child: const Icon(Icons.edit_note_rounded),
                      ),
                    ),
                ],
              ),
              const SizedBox(height: 10),
              Row(
                children: AttendanceStatus.values.map((item) {
                  final selected = status == item;
                  final tone = AppTheme.toneColors(item.tone);
                  return Expanded(
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 3),
                      child: InkWell(
                        borderRadius: BorderRadius.circular(10),
                        onTap: disabled ? null : () => onChangeStatus(item),
                        child: Container(
                          constraints: const BoxConstraints(minHeight: 40),
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: selected
                                ? tone.background
                                : AppTheme.surface,
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(
                              color: selected
                                  ? tone.foreground
                                  : AppTheme.border,
                              width: selected ? 1.5 : 1,
                            ),
                          ),
                          child: Text(
                            item.shortLabelKm,
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: selected
                                  ? FontWeight.w700
                                  : FontWeight.w500,
                              color: selected
                                  ? tone.foreground
                                  : AppTheme.textSecondary,
                            ),
                          ),
                        ),
                      ),
                    ),
                  );
                }).toList(),
              ),
              if (hasNote) ...[
                const SizedBox(height: 6),
                Text(
                  'កំណត់ចំណាំ៖ $note',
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
