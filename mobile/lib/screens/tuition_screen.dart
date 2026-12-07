import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../core/app_theme.dart';
import '../models/invoice.dart';
import '../providers/auth_provider.dart';
import '../services/sms_api_service.dart';
import '../widgets/empty_state.dart';
import '../widgets/error_state.dart';
import '../widgets/invoice_card.dart';
import '../widgets/loading_state.dart';
import '../widgets/status_badge.dart';

class TuitionScreen extends StatefulWidget {
  const TuitionScreen({super.key});

  @override
  State<TuitionScreen> createState() => _TuitionScreenState();
}

class _TuitionScreenState extends State<TuitionScreen> {
  bool _loading = true;
  String? _error;
  List<InvoiceModel> _invoices = const [];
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

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final list = await api.fetchInvoices(studentId: studentId);
      if (mounted) {
        setState(() {
          _invoices = list;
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

  Future<void> _openInvoiceDetail(InvoiceModel invoice) async {
    final api = context.read<SmsApiService>();
    InvoiceModel detailed = invoice;
    try {
      detailed = await api.fetchInvoiceDetail(invoice.id);
    } catch (_) {
      // Fall back to summary invoice if detail fetch fails.
    }
    if (!mounted) return;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => DraggableScrollableSheet(
        expand: false,
        initialChildSize: 0.65,
        maxChildSize: 0.9,
        builder: (_, controller) => ListView(
          controller: controller,
          padding: const EdgeInsets.all(20),
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    detailed.invoiceNumber,
                    style: Theme.of(ctx).textTheme.titleLarge,
                  ),
                ),
                StatusBadge(
                  label: detailed.status.labelKm,
                  tone: detailed.status.tone,
                ),
              ],
            ),
            const SizedBox(height: 6),
            Text(detailed.title, style: Theme.of(ctx).textTheme.titleMedium),
            if (detailed.description != null &&
                detailed.description!.isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(detailed.description!),
            ],
            const Divider(height: 24),
            _detailRow('ទឹកប្រាក់ដើម', detailed.currency.format(detailed.subtotal)),
            _detailRow('បញ្ចុះតម្លៃ', detailed.currency.format(detailed.discount)),
            _detailRow('សរុបត្រូវបង់', detailed.currency.format(detailed.totalAmount)),
            _detailRow('បានបង់រួច', detailed.currency.format(detailed.paidAmount)),
            _detailRow('នៅខ្វះ', detailed.currency.format(detailed.remainingAmount)),
            const SizedBox(height: 16),
            Text(
              'បង្កាន់ដៃបង់ប្រាក់ (${detailed.payments.length})',
              style: Theme.of(ctx).textTheme.titleMedium,
            ),
            const SizedBox(height: 8),
            if (detailed.payments.isEmpty)
              const Text('មិនទាន់មានប្រវត្តិការបង់ប្រាក់ទេ')
            else
              ...detailed.payments.map(
                (p) => Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  child: ListTile(
                    title: Text(
                      '${p.receiptNumber} • ${p.currency.format(p.amount)}',
                      style: AppTheme.tabularNumber.copyWith(
                        fontWeight: FontWeight.w700,
                        fontSize: 14,
                      ),
                    ),
                    subtitle: Text(
                      '${p.method.labelKm}${p.paidAt != null ? ' • ${DateFormat('yyyy-MM-dd HH:mm').format(p.paidAt!.toLocal())}' : ''}',
                    ),
                    trailing: StatusBadge(
                      label: p.status.labelKm,
                      tone: p.status.tone,
                    ),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _detailRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        children: [
          Text(label, style: const TextStyle(color: AppTheme.textSecondary)),
          const Spacer(),
          Text(
            value,
            style: AppTheme.tabularNumber.copyWith(
              fontWeight: FontWeight.w700,
              color: AppTheme.textPrimary,
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const LoadingState(variant: LoadingVariant.skeletonCards);
    }

    if (_error != null) {
      return ErrorState(message: _error, onRetry: _load);
    }

    if (_invoices.isEmpty) {
      return RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          children: const [
            SizedBox(height: 60),
            EmptyState(
              icon: Icons.receipt_long_outlined,
              title: 'មិនមានវិក្កយបត្រថ្លៃសិក្សាទេ',
            ),
          ],
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: _invoices.length,
        separatorBuilder: (_, _) => const SizedBox(height: 12),
        itemBuilder: (context, index) {
          final inv = _invoices[index];
          return InvoiceCard(
            invoiceNumber: inv.invoiceNumber,
            title: inv.title,
            totalAmount: inv.totalAmount,
            paidAmount: inv.paidAmount,
            currency: inv.currency,
            status: inv.status,
            dueDate: inv.dueDate,
            onTap: () => _openInvoiceDetail(inv),
          );
        },
      ),
    );
  }
}
