class AdminAcademicYearSummary {
  const AdminAcademicYearSummary({
    required this.id,
    required this.name,
    this.startDate,
    this.endDate,
  });

  final int id;
  final String name;
  final String? startDate;
  final String? endDate;

  factory AdminAcademicYearSummary.fromJson(Map<String, dynamic> json) {
    return AdminAcademicYearSummary(
      id: (json['id'] as num).toInt(),
      name: (json['name'] ?? '') as String,
      startDate: json['startDate'] as String?,
      endDate: json['endDate'] as String?,
    );
  }
}

class AdminAttendanceToday {
  const AdminAttendanceToday({
    required this.date,
    required this.present,
    required this.absent,
    required this.late,
    required this.excused,
    required this.total,
    required this.ratePercent,
  });

  final String date;
  final int present;
  final int absent;
  final int late;
  final int excused;
  final int total;
  final double ratePercent;

  factory AdminAttendanceToday.fromJson(Map<String, dynamic> json) {
    return AdminAttendanceToday(
      date: (json['date'] ?? '') as String,
      present: (json['present'] as num?)?.toInt() ?? 0,
      absent: (json['absent'] as num?)?.toInt() ?? 0,
      late: (json['late'] as num?)?.toInt() ?? 0,
      excused: (json['excused'] as num?)?.toInt() ?? 0,
      total: (json['total'] as num?)?.toInt() ?? 0,
      ratePercent: (json['ratePercent'] as num?)?.toDouble() ?? 0.0,
    );
  }
}

class AdminTuitionSummary {
  const AdminTuitionSummary({
    required this.currency,
    required this.unpaidCount,
    required this.partialCount,
    required this.paidCount,
    required this.overdueCount,
    required this.totalInvoiced,
    required this.totalCollected,
    required this.outstandingBalance,
    required this.collectionRatePercent,
  });

  final String currency;
  final int unpaidCount;
  final int partialCount;
  final int paidCount;
  final int overdueCount;
  final double totalInvoiced;
  final double totalCollected;
  final double outstandingBalance;
  final double collectionRatePercent;

  factory AdminTuitionSummary.fromJson(Map<String, dynamic> json) {
    return AdminTuitionSummary(
      currency: (json['currency'] ?? 'USD') as String,
      unpaidCount: (json['unpaidCount'] as num?)?.toInt() ?? 0,
      partialCount: (json['partialCount'] as num?)?.toInt() ?? 0,
      paidCount: (json['paidCount'] as num?)?.toInt() ?? 0,
      overdueCount: (json['overdueCount'] as num?)?.toInt() ?? 0,
      totalInvoiced: (json['totalInvoiced'] as num?)?.toDouble() ?? 0.0,
      totalCollected: (json['totalCollected'] as num?)?.toDouble() ?? 0.0,
      outstandingBalance: (json['outstandingBalance'] as num?)?.toDouble() ?? 0.0,
      collectionRatePercent:
          (json['collectionRatePercent'] as num?)?.toDouble() ?? 0.0,
    );
  }
}

class RecentEnrollmentItem {
  const RecentEnrollmentItem({
    required this.id,
    required this.studentName,
    required this.studentCode,
    required this.classCode,
    required this.className,
    required this.status,
    required this.statusLabelKm,
    this.enrolledDate,
  });

  final int id;
  final String studentName;
  final String studentCode;
  final String classCode;
  final String className;
  final String status;
  final String statusLabelKm;
  final String? enrolledDate;

  factory RecentEnrollmentItem.fromJson(Map<String, dynamic> json) {
    return RecentEnrollmentItem(
      id: (json['id'] as num).toInt(),
      studentName: (json['studentName'] ?? '') as String,
      studentCode: (json['studentCode'] ?? '') as String,
      classCode: (json['classCode'] ?? '') as String,
      className: (json['className'] ?? '') as String,
      status: (json['status'] ?? '') as String,
      statusLabelKm: (json['statusLabelKm'] ?? '') as String,
      enrolledDate: json['enrolledDate'] as String?,
    );
  }
}

class RecentPaymentItem {
  const RecentPaymentItem({
    required this.id,
    required this.receiptNumber,
    required this.invoiceNumber,
    required this.studentName,
    required this.amount,
    required this.currency,
    required this.method,
    required this.methodLabelKm,
    this.paidAt,
  });

  final int id;
  final String receiptNumber;
  final String invoiceNumber;
  final String studentName;
  final double amount;
  final String currency;
  final String method;
  final String methodLabelKm;
  final String? paidAt;

  factory RecentPaymentItem.fromJson(Map<String, dynamic> json) {
    return RecentPaymentItem(
      id: (json['id'] as num).toInt(),
      receiptNumber: (json['receiptNumber'] ?? '') as String,
      invoiceNumber: (json['invoiceNumber'] ?? '') as String,
      studentName: (json['studentName'] ?? '') as String,
      amount: (json['amount'] as num?)?.toDouble() ?? 0.0,
      currency: (json['currency'] ?? 'USD') as String,
      method: (json['method'] ?? '') as String,
      methodLabelKm: (json['methodLabelKm'] ?? '') as String,
      paidAt: json['paidAt'] as String?,
    );
  }
}

class AdminDashboardModel {
  const AdminDashboardModel({
    this.academicYear,
    required this.studentsCount,
    required this.teachersCount,
    required this.parentsCount,
    required this.classesCount,
    required this.subjectsCount,
    required this.enrollmentsCount,
    required this.unreadNotifications,
    required this.attendanceToday,
    required this.tuition,
    required this.recentEnrollments,
    required this.recentPayments,
  });

  final AdminAcademicYearSummary? academicYear;
  final int studentsCount;
  final int teachersCount;
  final int parentsCount;
  final int classesCount;
  final int subjectsCount;
  final int enrollmentsCount;
  final int unreadNotifications;
  final AdminAttendanceToday attendanceToday;
  final AdminTuitionSummary tuition;
  final List<RecentEnrollmentItem> recentEnrollments;
  final List<RecentPaymentItem> recentPayments;

  factory AdminDashboardModel.fromJson(Map<String, dynamic> json) {
    final counts = (json['counts'] as Map<String, dynamic>?) ?? const {};
    final ay = json['academicYear'] as Map<String, dynamic>?;
    final rawEnrollments = (json['recentEnrollments'] as List?) ?? const [];
    final rawPayments = (json['recentPayments'] as List?) ?? const [];

    return AdminDashboardModel(
      academicYear: ay != null ? AdminAcademicYearSummary.fromJson(ay) : null,
      studentsCount: (counts['students'] as num?)?.toInt() ?? 0,
      teachersCount: (counts['teachers'] as num?)?.toInt() ?? 0,
      parentsCount: (counts['parents'] as num?)?.toInt() ?? 0,
      classesCount: (counts['classes'] as num?)?.toInt() ?? 0,
      subjectsCount: (counts['subjects'] as num?)?.toInt() ?? 0,
      enrollmentsCount: (counts['enrollments'] as num?)?.toInt() ?? 0,
      unreadNotifications: (counts['unreadNotifications'] as num?)?.toInt() ?? 0,
      attendanceToday: AdminAttendanceToday.fromJson(
        (json['attendanceToday'] as Map<String, dynamic>?) ?? const {},
      ),
      tuition: AdminTuitionSummary.fromJson(
        (json['tuition'] as Map<String, dynamic>?) ?? const {},
      ),
      recentEnrollments: rawEnrollments
          .whereType<Map<String, dynamic>>()
          .map(RecentEnrollmentItem.fromJson)
          .toList(),
      recentPayments: rawPayments
          .whereType<Map<String, dynamic>>()
          .map(RecentPaymentItem.fromJson)
          .toList(),
    );
  }
}
