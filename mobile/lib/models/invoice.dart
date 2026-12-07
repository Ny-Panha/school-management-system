import '../core/khmer_enums.dart';

class PaymentModel {
  const PaymentModel({
    required this.id,
    required this.receiptNumber,
    required this.invoiceId,
    required this.amount,
    required this.currency,
    required this.method,
    required this.status,
    this.referenceNo,
    this.paidAt,
    this.voidReason,
  });

  final int id;
  final String receiptNumber;
  final int invoiceId;
  final double amount;
  final CurrencyCode currency;
  final PaymentMethod method;
  final PaymentStatus status;
  final String? referenceNo;
  final DateTime? paidAt;
  final String? voidReason;

  factory PaymentModel.fromJson(Map<String, dynamic> json) {
    return PaymentModel(
      id: (json['id'] as num).toInt(),
      receiptNumber: (json['receiptNumber'] ?? '') as String,
      invoiceId: (json['invoiceId'] as num?)?.toInt() ?? 0,
      amount: (json['amount'] as num?)?.toDouble() ?? 0,
      currency: CurrencyCode.fromCode(json['currency'] as String?),
      method: PaymentMethod.fromCode(json['method'] as String?),
      status: PaymentStatus.fromCode(json['status'] as String?),
      referenceNo: json['referenceNo'] as String?,
      paidAt: json['paidAt'] != null
          ? DateTime.tryParse(json['paidAt'] as String)
          : null,
      voidReason: json['voidReason'] as String?,
    );
  }
}

class InvoiceModel {
  const InvoiceModel({
    required this.id,
    required this.invoiceNumber,
    required this.studentId,
    required this.title,
    required this.subtotal,
    required this.discount,
    required this.totalAmount,
    required this.paidAmount,
    required this.remainingAmount,
    required this.currency,
    required this.status,
    required this.dueDate,
    this.issueDate,
    this.description,
    this.studentName,
    this.payments = const [],
  });

  final int id;
  final String invoiceNumber;
  final int studentId;
  final String title;
  final String? description;
  final double subtotal;
  final double discount;
  final double totalAmount;
  final double paidAmount;
  final double remainingAmount;
  final CurrencyCode currency;
  final InvoiceStatus status;
  final DateTime? issueDate;
  final DateTime dueDate;
  final String? studentName;
  final List<PaymentModel> payments;

  factory InvoiceModel.fromJson(Map<String, dynamic> json) {
    final student = json['student'] as Map<String, dynamic>?;
    final rawPayments = json['payments'];
    final km = (student?['khmerName'] as String?)?.trim();
    final en =
        '${student?['firstName'] ?? ''} ${student?['lastName'] ?? ''}'.trim();

    return InvoiceModel(
      id: (json['id'] as num).toInt(),
      invoiceNumber: (json['invoiceNumber'] ?? '') as String,
      studentId: (json['studentId'] as num).toInt(),
      title: (json['title'] ?? '') as String,
      description: json['description'] as String?,
      subtotal: (json['subtotal'] as num?)?.toDouble() ?? 0,
      discount: (json['discount'] as num?)?.toDouble() ?? 0,
      totalAmount: (json['totalAmount'] as num?)?.toDouble() ?? 0,
      paidAmount: (json['paidAmount'] as num?)?.toDouble() ?? 0,
      remainingAmount: (json['remainingAmount'] as num?)?.toDouble() ?? 0,
      currency: CurrencyCode.fromCode(json['currency'] as String?),
      status: InvoiceStatus.fromCode(json['status'] as String?),
      issueDate: json['issueDate'] != null
          ? DateTime.tryParse(json['issueDate'] as String)
          : null,
      dueDate:
          DateTime.tryParse((json['dueDate'] ?? '') as String) ?? DateTime.now(),
      studentName: (km != null && km.isNotEmpty) ? km : en,
      payments: rawPayments is List
          ? rawPayments
                .whereType<Map<String, dynamic>>()
                .map(PaymentModel.fromJson)
                .toList()
          : const [],
    );
  }
}
