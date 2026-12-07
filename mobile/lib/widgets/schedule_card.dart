import 'package:flutter/material.dart';

import '../core/app_theme.dart';
import '../core/khmer_enums.dart';
import 'status_badge.dart';

class ScheduleCard extends StatelessWidget {
  const ScheduleCard({
    super.key,
    required this.startTime,
    required this.endTime,
    required this.subjectName,
    required this.subtitle,
    this.room,
    this.isOngoing = false,
    this.actionLabel,
    this.onTap,
  });

  final String startTime;
  final String endTime;
  final String subjectName;
  final String subtitle;
  final String? room;
  final bool isOngoing;
  final String? actionLabel;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Container(
                width: 4,
                color: isOngoing ? AppTheme.primary : AppTheme.border,
              ),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 10,
                              vertical: 4,
                            ),
                            decoration: BoxDecoration(
                              color: AppTheme.primarySoft,
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Text(
                              '$startTime – $endTime',
                              style: AppTheme.tabularNumber.copyWith(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: AppTheme.primary,
                              ),
                            ),
                          ),
                          const Spacer(),
                          if (isOngoing)
                            const StatusBadge(
                              label: 'ឥឡូវនេះ',
                              tone: StatusTone.success,
                            ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Text(
                        subjectName,
                        style: Theme.of(context).textTheme.titleMedium,
                      ),
                      const SizedBox(height: 4),
                      Text(
                        subtitle,
                        style: Theme.of(context).textTheme.bodyMedium,
                      ),
                      if (room != null && room!.trim().isNotEmpty) ...[
                        const SizedBox(height: 2),
                        Text(
                          'បន្ទប់៖ $room',
                          style: Theme.of(context).textTheme.bodySmall,
                        ),
                      ],
                      if (actionLabel != null && onTap != null) ...[
                        const SizedBox(height: 10),
                        Align(
                          alignment: Alignment.centerRight,
                          child: Text(
                            '$actionLabel →',
                            style: const TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w600,
                              color: AppTheme.primary,
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
