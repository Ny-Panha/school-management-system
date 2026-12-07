import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../core/app_theme.dart';
import '../core/khmer_enums.dart';
import 'status_badge.dart';

class InvoiceCard extends StatelessWidget {
  const InvoiceCard({
    super.key,
    required this.invoiceNumber,
    required this.title,
    required this.totalAmount,
    required this.paidAmount,
    required this.currency,
    required this.status,
    required this.dueDate,
    this.onTap,
  });

  final String invoiceNumber;
  final String title;
  final double totalAmount;
  final double paidAmount;
  final CurrencyCode currency;
  final InvoiceStatus status;
  final DateTime dueDate;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final remaining = (totalAmount - paidAmount).clamp(0.0, double.infinity);
    final isOverdue = status == InvoiceStatus.overdue;
    final danger = AppTheme.toneColors(StatusTone.danger);
    final dueText = DateFormat('yyyy-MM-dd').format(dueDate);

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
                children: [
                  Expanded(
                    child: Text(
                      invoiceNumber,
                      style: AppTheme.tabularNumber.copyWith(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.primary,
                      ),
                    ),
                  ),
                  StatusBadge(label: status.labelKm, tone: status.tone),
                ],
              ),
              const SizedBox(height: 6),
              Text(title, style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 10),
              Row(
                children: [
                  _amountColumn('សរុប៖', currency.format(totalAmount), AppTheme.textPrimary),
                  _amountColumn(
                    'បានបង់៖',
                    currency.format(paidAmount),
                    AppTheme.toneColors(StatusTone.success).foreground,
                  ),
                  _amountColumn(
                    'នៅខ្វះ៖',
                    currency.format(remaining),
                    remaining > 0 ? danger.foreground : AppTheme.textMuted,
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Icon(
                    isOverdue
                        ? Icons.warning_amber_rounded
                        : Icons.event_outlined,
                    size: 16,
                    color: isOverdue ? danger.foreground : AppTheme.textMuted,
                  ),
                  const SizedBox(width: 6),
                  Text(
                    'ថ្ងៃផុតកំណត់៖ $dueText',
                    style: AppTheme.tabularNumber.copyWith(
                      fontSize: 12,
                      fontWeight: isOverdue ? FontWeight.w700 : FontWeight.w500,
                      color: isOverdue ? danger.foreground : AppTheme.textMuted,
                    ),
                  ),
                  const Spacer(),
                  if (onTap != null)
                    const Text(
                      'មើលលម្អិត →',
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.primary,
                      ),
                    ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _amountColumn(String label, String value, Color color) {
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
              fontSize: 13,
              fontWeight: FontWeight.w700,
              color: color,
            ),
          ),
        ],
      ),
    );
  }
}
