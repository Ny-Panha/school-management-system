import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../core/app_theme.dart';
import '../core/khmer_enums.dart';
import 'status_badge.dart';

class NotificationItem extends StatelessWidget {
  const NotificationItem({
    super.key,
    required this.id,
    required this.type,
    required this.title,
    required this.body,
    required this.createdAt,
    required this.isRead,
    required this.onTap,
  });

  final int id;
  final NotificationType type;
  final String title;
  final String body;
  final DateTime createdAt;
  final bool isRead;
  final ValueChanged<int> onTap;

  IconData _iconForType(NotificationType t) {
    return switch (t) {
      NotificationType.attendance => Icons.fact_check_outlined,
      NotificationType.grade => Icons.school_outlined,
      NotificationType.invoice => Icons.receipt_long_outlined,
      NotificationType.payment => Icons.payments_outlined,
      NotificationType.schedule => Icons.calendar_today_outlined,
      NotificationType.announcement => Icons.campaign_outlined,
      NotificationType.system => Icons.info_outline_rounded,
    };
  }

  @override
  Widget build(BuildContext context) {
    final tone = AppTheme.toneColors(type.tone);
    final timestamp = DateFormat('yyyy-MM-dd HH:mm').format(createdAt.toLocal());

    return Card(
      color: isRead ? AppTheme.card : AppTheme.primarySoft.withValues(alpha: 0.45),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => onTap(id),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: tone.background,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: tone.border),
                ),
                child: Icon(_iconForType(type), color: tone.foreground, size: 20),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        StatusBadge(
                          label: type.labelKm,
                          tone: type.tone,
                          showDot: false,
                        ),
                        const Spacer(),
                        if (!isRead)
                          Container(
                            width: 8,
                            height: 8,
                            decoration: const BoxDecoration(
                              color: AppTheme.primary,
                              shape: BoxShape.circle,
                            ),
                          ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      title,
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: isRead ? FontWeight.w500 : FontWeight.w700,
                        color: AppTheme.textPrimary,
                        height: 1.4,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      body,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                    const SizedBox(height: 6),
                    Text(
                      timestamp,
                      style: AppTheme.tabularNumber.copyWith(
                        fontSize: 11,
                        color: AppTheme.textMuted,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
