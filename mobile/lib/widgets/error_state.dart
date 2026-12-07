import 'package:flutter/material.dart';

import '../core/app_theme.dart';
import '../core/khmer_enums.dart';

class ErrorState extends StatelessWidget {
  const ErrorState({
    super.key,
    this.title = 'មានបញ្ហាក្នុងការផ្ទុកទិន្នន័យ',
    this.message = 'សូមពិនិត្យការតភ្ជាប់អ៊ីនធឺណិត ហើយសាកល្បងម្តងទៀត',
    this.retryLabel = 'សាកល្បងម្តងទៀត',
    this.onRetry,
  });

  final String title;
  final String? message;
  final String retryLabel;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    final danger = AppTheme.toneColors(StatusTone.danger);

    return Center(
      child: Padding(
        padding: const EdgeInsets.all(28),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 56,
              height: 56,
              decoration: BoxDecoration(
                color: danger.background,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: danger.border),
              ),
              child: Icon(
                Icons.error_outline_rounded,
                color: danger.foreground,
                size: 28,
              ),
            ),
            const SizedBox(height: 14),
            Text(
              title,
              style: Theme.of(context).textTheme.titleMedium,
              textAlign: TextAlign.center,
            ),
            if (message != null && message!.isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(
                message!,
                style: Theme.of(context).textTheme.bodyMedium,
                textAlign: TextAlign.center,
              ),
            ],
            if (onRetry != null) ...[
              const SizedBox(height: 16),
              FilledButton.icon(
                onPressed: onRetry,
                icon: const Icon(Icons.refresh_rounded, size: 18),
                label: Text(retryLabel),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
