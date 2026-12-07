/// Shared semantic tones matching docs/ui/05-ui-component-spec.md.
enum StatusTone { success, danger, warning, info, neutral }

enum UserRole {
  admin('ADMIN', 'អ្នកគ្រប់គ្រង', StatusTone.info),
  teacher('TEACHER', 'គ្រូបង្រៀន', StatusTone.info),
  student('STUDENT', 'សិស្ស', StatusTone.neutral),
  parent('PARENT', 'អាណាព្យាបាល', StatusTone.neutral);

  const UserRole(this.code, this.labelKm, this.tone);
  final String code;
  final String labelKm;
  final StatusTone tone;

  static UserRole fromCode(String? value) {
    final normalized = (value ?? '').trim().toUpperCase();
    return UserRole.values.firstWhere(
      (e) => e.code == normalized,
      orElse: () => UserRole.student,
    );
  }
}

enum UserStatus {
  active('ACTIVE', 'សកម្ម', StatusTone.success),
  inactive('INACTIVE', 'អសកម្ម', StatusTone.neutral),
  suspended('SUSPENDED', 'ផ្អាកប្រើប្រាស់', StatusTone.danger);

  const UserStatus(this.code, this.labelKm, this.tone);
  final String code;
  final String labelKm;
  final StatusTone tone;

  static UserStatus fromCode(String? value) {
    final normalized = (value ?? '').trim().toUpperCase();
    return UserStatus.values.firstWhere(
      (e) => e.code == normalized,
      orElse: () => UserStatus.active,
    );
  }
}

enum GenderType {
  male('MALE', 'ប្រុស', StatusTone.neutral),
  female('FEMALE', 'ស្រី', StatusTone.neutral),
  other('OTHER', 'ផ្សេងៗ', StatusTone.neutral);

  const GenderType(this.code, this.labelKm, this.tone);
  final String code;
  final String labelKm;
  final StatusTone tone;

  static GenderType fromCode(String? value) {
    final normalized = (value ?? '').trim().toUpperCase();
    return GenderType.values.firstWhere(
      (e) => e.code == normalized,
      orElse: () => GenderType.other,
    );
  }
}

enum RelationshipType {
  father('FATHER', 'ឪពុក', StatusTone.neutral),
  mother('MOTHER', 'ម្តាយ', StatusTone.neutral),
  guardian('GUARDIAN', 'អាណាព្យាបាល', StatusTone.neutral),
  other('OTHER', 'ផ្សេងៗ', StatusTone.neutral);

  const RelationshipType(this.code, this.labelKm, this.tone);
  final String code;
  final String labelKm;
  final StatusTone tone;

  static RelationshipType fromCode(String? value) {
    final normalized = (value ?? '').trim().toUpperCase();
    return RelationshipType.values.firstWhere(
      (e) => e.code == normalized,
      orElse: () => RelationshipType.other,
    );
  }
}

enum EnrollmentStatus {
  active('ACTIVE', 'កំពុងសិក្សា', StatusTone.success),
  completed('COMPLETED', 'បញ្ចប់ការសិក្សា', StatusTone.info),
  transferred('TRANSFERRED', 'ផ្ទេរថ្នាក់', StatusTone.info),
  dropped('DROPPED', 'បោះបង់ការសិក្សា', StatusTone.neutral);

  const EnrollmentStatus(this.code, this.labelKm, this.tone);
  final String code;
  final String labelKm;
  final StatusTone tone;

  static EnrollmentStatus fromCode(String? value) {
    final normalized = (value ?? '').trim().toUpperCase();
    return EnrollmentStatus.values.firstWhere(
      (e) => e.code == normalized,
      orElse: () => EnrollmentStatus.active,
    );
  }
}

enum AttendanceStatus {
  present('PRESENT', 'វត្តមាន', 'មក', StatusTone.success),
  absent('ABSENT', 'អវត្តមាន', 'អវត្ត.', StatusTone.danger),
  late('LATE', 'មកយឺត', 'យឺត', StatusTone.warning),
  excused('EXCUSED', 'មានច្បាប់', 'ច្បាប់', StatusTone.info);

  const AttendanceStatus(
    this.code,
    this.labelKm,
    this.shortLabelKm,
    this.tone,
  );
  final String code;
  final String labelKm;
  final String shortLabelKm;
  final StatusTone tone;

  static AttendanceStatus? tryFromCode(String? value) {
    if (value == null || value.trim().isEmpty) return null;
    final normalized = value.trim().toUpperCase();
    for (final item in AttendanceStatus.values) {
      if (item.code == normalized) return item;
    }
    return null;
  }

  static AttendanceStatus fromCode(String? value) {
    return tryFromCode(value) ?? AttendanceStatus.present;
  }
}

enum TermCode {
  term1('TERM_1', 'ឆមាសទី ១', StatusTone.neutral),
  term2('TERM_2', 'ឆមាសទី ២', StatusTone.neutral),
  annual('ANNUAL', 'ប្រចាំឆ្នាំ', StatusTone.neutral);

  const TermCode(this.code, this.labelKm, this.tone);
  final String code;
  final String labelKm;
  final StatusTone tone;

  static TermCode fromCode(String? value) {
    final normalized = (value ?? '').trim().toUpperCase();
    return TermCode.values.firstWhere(
      (e) => e.code == normalized,
      orElse: () => TermCode.term1,
    );
  }
}

enum AssessmentType {
  quiz('QUIZ', 'តេស្តខ្លី', StatusTone.neutral),
  assignment('ASSIGNMENT', 'កិច្ចការផ្ទះ', StatusTone.neutral),
  monthly('MONTHLY', 'ប្រឡងប្រចាំខែ', StatusTone.neutral),
  midterm('MIDTERM', 'ពាក់កណ្តាលឆមាស', StatusTone.neutral),
  finalExam('FINAL', 'ប្រឡងឆមាស', StatusTone.neutral);

  const AssessmentType(this.code, this.labelKm, this.tone);
  final String code;
  final String labelKm;
  final StatusTone tone;

  static AssessmentType fromCode(String? value) {
    final normalized = (value ?? '').trim().toUpperCase();
    return AssessmentType.values.firstWhere(
      (e) => e.code == normalized,
      orElse: () => AssessmentType.midterm,
    );
  }
}

enum InvoiceStatus {
  draft('DRAFT', 'ព្រាង', StatusTone.info),
  unpaid('UNPAID', 'មិនទាន់បង់', StatusTone.warning),
  partial('PARTIAL', 'បង់ខ្លះ', StatusTone.warning),
  paid('PAID', 'បានបង់រួច', StatusTone.success),
  overdue('OVERDUE', 'ហួសកំណត់', StatusTone.danger),
  cancelled('CANCELLED', 'បានបោះបង់', StatusTone.neutral);

  const InvoiceStatus(this.code, this.labelKm, this.tone);
  final String code;
  final String labelKm;
  final StatusTone tone;

  static InvoiceStatus fromCode(String? value) {
    final normalized = (value ?? '').trim().toUpperCase();
    return InvoiceStatus.values.firstWhere(
      (e) => e.code == normalized,
      orElse: () => InvoiceStatus.unpaid,
    );
  }
}

enum CurrencyCode {
  usd('USD', 'ដុល្លារ (USD)', r'$'),
  khr('KHR', 'រៀល (KHR)', '៛');

  const CurrencyCode(this.code, this.labelKm, this.symbol);
  final String code;
  final String labelKm;
  final String symbol;

  static CurrencyCode fromCode(String? value) {
    final normalized = (value ?? '').trim().toUpperCase();
    return CurrencyCode.values.firstWhere(
      (e) => e.code == normalized,
      orElse: () => CurrencyCode.usd,
    );
  }

  String format(double amount) {
    if (this == CurrencyCode.khr) {
      final rounded = amount.round().toString();
      final withCommas = rounded.replaceAllMapped(
        RegExp(r'\B(?=(\d{3})+(?!\d))'),
        (m) => ',',
      );
      return '$withCommas ៛';
    }
    return '\$${amount.toStringAsFixed(2)}';
  }
}

enum PaymentMethod {
  cash('CASH', 'សាច់ប្រាក់', StatusTone.neutral),
  bankTransfer('BANK_TRANSFER', 'ផ្ទេរតាមធនាគារ', StatusTone.neutral),
  khqr('KHQR', 'KHQR', StatusTone.neutral),
  card('CARD', 'កាត', StatusTone.neutral),
  other('OTHER', 'ផ្សេងៗ', StatusTone.neutral);

  const PaymentMethod(this.code, this.labelKm, this.tone);
  final String code;
  final String labelKm;
  final StatusTone tone;

  static PaymentMethod fromCode(String? value) {
    final normalized = (value ?? '').trim().toUpperCase();
    return PaymentMethod.values.firstWhere(
      (e) => e.code == normalized,
      orElse: () => PaymentMethod.other,
    );
  }
}

enum PaymentStatus {
  completed('COMPLETED', 'ជោគជ័យ', StatusTone.success),
  pending('PENDING', 'កំពុងរង់ចាំ', StatusTone.warning),
  voided('VOIDED', 'បានមោឃៈ', StatusTone.danger),
  refunded('REFUNDED', 'បានសងប្រាក់វិញ', StatusTone.info);

  const PaymentStatus(this.code, this.labelKm, this.tone);
  final String code;
  final String labelKm;
  final StatusTone tone;

  static PaymentStatus fromCode(String? value) {
    final normalized = (value ?? '').trim().toUpperCase();
    return PaymentStatus.values.firstWhere(
      (e) => e.code == normalized,
      orElse: () => PaymentStatus.completed,
    );
  }
}

enum NotificationType {
  attendance('ATTENDANCE', 'វត្តមាន', StatusTone.warning),
  grade('GRADE', 'ពិន្ទុ', StatusTone.info),
  invoice('INVOICE', 'វិក្កយបត្រ', StatusTone.warning),
  payment('PAYMENT', 'ការបង់ប្រាក់', StatusTone.success),
  schedule('SCHEDULE', 'កាលវិភាគ', StatusTone.info),
  announcement('ANNOUNCEMENT', 'សេចក្តីជូនដំណឹង', StatusTone.info),
  system('SYSTEM', 'ប្រព័ន្ធ', StatusTone.neutral);

  const NotificationType(this.code, this.labelKm, this.tone);
  final String code;
  final String labelKm;
  final StatusTone tone;

  static NotificationType fromCode(String? value) {
    final normalized = (value ?? '').trim().toUpperCase();
    return NotificationType.values.firstWhere(
      (e) => e.code == normalized,
      orElse: () => NotificationType.system,
    );
  }
}

/// ISO-8601 day of week (1 = Monday .. 7 = Sunday) to Khmer day name.
String dayOfWeekLabelKm(int dayOfWeek) {
  return switch (dayOfWeek) {
    1 => 'ច័ន្ទ',
    2 => 'អង្គារ',
    3 => 'ពុធ',
    4 => 'ព្រហស្បតិ៍',
    5 => 'សុក្រ',
    6 => 'សៅរ៍',
    7 => 'អាទិត្យ',
    _ => '—',
  };
}
