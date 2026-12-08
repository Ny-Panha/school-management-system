import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/api_client.dart';
import '../core/khmer_enums.dart';
import '../models/invoice.dart';
import '../services/sms_api_service.dart';
import '../widgets/admin_crud_modals.dart';
import '../widgets/empty_state.dart';
import '../widgets/error_state.dart';
import '../widgets/invoice_card.dart';
import '../widgets/loading_state.dart';

class AdminTuitionScreen extends StatefulWidget {
  const AdminTuitionScreen({super.key});

  @override
  State<AdminTuitionScreen> createState() => _AdminTuitionScreenState();
}

class _AdminTuitionScreenState extends State<AdminTuitionScreen> {
  bool _loading = true;
  String? _error;
  InvoiceStatus? _statusFilter;
  List<InvoiceModel> _invoices = const [];

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    final api = context.read<SmsApiService>();
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final list = await api.fetchInvoices(status: _statusFilter);
      if (!mounted) return;
      setState(() {
        _invoices = list;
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
        _error = 'មិនអាចផ្ទុកបញ្ជីវិក្កយបត្របានទេ';
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
          child: Row(
            children: [
              Expanded(
                child: SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: [
                      FilterChip(
                        label: const Text('ទាំងអស់'),
                        selected: _statusFilter == null,
                        onSelected: (_) {
                          setState(() => _statusFilter = null);
                          _load();
                        },
                      ),
                      const SizedBox(width: 8),
                      ...const [
                        InvoiceStatus.unpaid,
                        InvoiceStatus.partial,
                        InvoiceStatus.overdue,
                        InvoiceStatus.paid,
                        InvoiceStatus.cancelled,
                      ].map(
                        (st) => Padding(
                          padding: const EdgeInsets.only(right: 8),
                          child: FilterChip(
                            label: Text(st.labelKm),
                            selected: _statusFilter == st,
                            onSelected: (_) {
                              setState(() => _statusFilter = st);
                              _load();
                            },
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(width: 8),
              OutlinedButton.icon(
                key: const Key('admin_bulk_invoice_button'),
                onPressed: () async {
                  final messenger = ScaffoldMessenger.of(context);
                  final ok = await showIssueInvoiceDialog(
                    context,
                    initialBulkMode: true,
                  );
                  if (ok && mounted) {
                    messenger.showSnackBar(
                      const SnackBar(
                        content: Text('បានចេញវិក្កយបត្រទាំងថ្នាក់ជោគជ័យ'),
                      ),
                    );
                    _load();
                  }
                },
                icon: const Icon(Icons.groups_outlined, size: 18),
                label: const Text('ចេញទាំងថ្នាក់'),
              ),
              const SizedBox(width: 8),
              FilledButton.icon(
                key: const Key('admin_issue_invoice_button'),
                onPressed: () async {
                  final messenger = ScaffoldMessenger.of(context);
                  final ok = await showIssueInvoiceDialog(context);
                  if (ok && mounted) {
                    messenger.showSnackBar(
                      const SnackBar(content: Text('បានចេញវិក្កយបត្រជោគជ័យ')),
                    );
                    _load();
                  }
                },
                icon: const Icon(Icons.add_rounded, size: 18),
                label: const Text('+ ចេញវិក្កយបត្រ'),
              ),
            ],
          ),
        ),
        Expanded(
          child: _loading
              ? const LoadingState(message: 'កំពុងផ្ទុកវិក្កយបត្រសាលា...')
              : _error != null
                  ? ErrorState(message: _error!, onRetry: _load)
                  : RefreshIndicator(
                      onRefresh: _load,
                      child: _invoices.isEmpty
                          ? ListView(
                              children: const [
                                SizedBox(height: 80),
                                EmptyState(
                                  icon: Icons.receipt_long_outlined,
                                  title: 'មិនទាន់មានវិក្កយបត្រទេ',
                                  description:
                                      'ចុចប៊ូតុង "+ ចេញវិក្កយបត្រ" ដើម្បីចេញវិក្កយបត្រថ្មី។',
                                ),
                              ],
                            )
                          : ListView.builder(
                              padding: const EdgeInsets.all(16),
                              itemCount: _invoices.length,
                              itemBuilder: (context, index) {
                                final inv = _invoices[index];
                                return Padding(
                                  padding: const EdgeInsets.only(bottom: 10),
                                  child: InkWell(
                                    borderRadius: BorderRadius.circular(14),
                                    onTap: () async {
                                      final changed =
                                          await showInvoicePaymentDialog(
                                            context,
                                            invoiceId: inv.id,
                                          );
                                      if (changed && mounted) _load();
                                    },
                                    child: InvoiceCard(
                                      invoiceNumber: inv.invoiceNumber,
                                      title: inv.studentName != null &&
                                              inv.studentName!.isNotEmpty
                                          ? '${inv.title} • ${inv.studentName}'
                                          : inv.title,
                                      totalAmount: inv.totalAmount,
                                      paidAmount: inv.paidAmount,
                                      currency: inv.currency,
                                      status: inv.status,
                                      dueDate: inv.dueDate,
                                    ),
                                  ),
                                );
                              },
                            ),
                    ),
        ),
      ],
    );
  }
}
