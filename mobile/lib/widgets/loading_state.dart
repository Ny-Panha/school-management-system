import 'package:flutter/material.dart';

import '../core/app_theme.dart';

enum LoadingVariant { spinner, skeletonList, skeletonCards }

class LoadingState extends StatelessWidget {
  const LoadingState({
    super.key,
    this.variant = LoadingVariant.spinner,
    this.count = 4,
    this.message = 'កំពុងផ្ទុកទិន្នន័យ...',
  });

  final LoadingVariant variant;
  final int count;
  final String? message;

  @override
  Widget build(BuildContext context) {
    if (variant == LoadingVariant.spinner) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const CircularProgressIndicator(),
              if (message != null && message!.isNotEmpty) ...[
                const SizedBox(height: 12),
                Text(
                  message!,
                  style: Theme.of(context).textTheme.bodyMedium,
                  textAlign: TextAlign.center,
                ),
              ],
            ],
          ),
        ),
      );
    }

    final height = variant == LoadingVariant.skeletonCards ? 108.0 : 72.0;

    return ListView.separated(
      padding: const EdgeInsets.all(16),
      itemCount: count,
      separatorBuilder: (_, _) => const SizedBox(height: 12),
      itemBuilder: (_, _) => Container(
        height: height,
        decoration: BoxDecoration(
          color: AppTheme.border.withValues(alpha: 0.45),
          borderRadius: BorderRadius.circular(14),
        ),
      ),
    );
  }
}
