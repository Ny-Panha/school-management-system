import 'package:flutter_test/flutter_test.dart';
import 'package:sms_mobile/core/khmer_enums.dart';

void main() {
  group('Khmer Enums 1-to-1 Mapping', () {
    test('maps all 13 enum groups to natural Khmer labels', () {
      expect(UserRole.fromCode('ADMIN').labelKm, 'អ្នកគ្រប់គ្រង');
      expect(UserRole.fromCode('TEACHER').labelKm, 'គ្រូបង្រៀន');
      expect(UserRole.fromCode('STUDENT').labelKm, 'សិស្ស');
      expect(UserRole.fromCode('PARENT').labelKm, 'អាណាព្យាបាល');

      expect(UserStatus.fromCode('ACTIVE').labelKm, 'សកម្ម');
      expect(UserStatus.fromCode('SUSPENDED').tone, StatusTone.danger);

      expect(GenderType.fromCode('MALE').labelKm, 'ប្រុស');
      expect(GenderType.fromCode('FEMALE').labelKm, 'ស្រី');

      expect(RelationshipType.fromCode('FATHER').labelKm, 'ឪពុក');
      expect(RelationshipType.fromCode('MOTHER').labelKm, 'ម្តាយ');

      expect(EnrollmentStatus.fromCode('ACTIVE').labelKm, 'កំពុងសិក្សា');
      expect(EnrollmentStatus.fromCode('DROPPED').labelKm, 'បោះបង់ការសិក្សា');

      expect(AttendanceStatus.fromCode('PRESENT').labelKm, 'វត្តមាន');
      expect(AttendanceStatus.fromCode('ABSENT').shortLabelKm, 'អវត្ត.');
      expect(AttendanceStatus.fromCode('LATE').tone, StatusTone.warning);
      expect(AttendanceStatus.fromCode('EXCUSED').tone, StatusTone.info);

      expect(TermCode.fromCode('TERM_1').labelKm, 'ឆមាសទី ១');
      expect(TermCode.fromCode('ANNUAL').labelKm, 'ប្រចាំឆ្នាំ');

      expect(AssessmentType.fromCode('MIDTERM').labelKm, 'ពាក់កណ្តាលឆមាស');
      expect(AssessmentType.fromCode('FINAL').labelKm, 'ប្រឡងឆមាស');

      expect(InvoiceStatus.fromCode('PAID').tone, StatusTone.success);
      expect(InvoiceStatus.fromCode('OVERDUE').tone, StatusTone.danger);
      expect(InvoiceStatus.fromCode('PARTIAL').labelKm, 'បង់ខ្លះ');

      expect(CurrencyCode.usd.format(120), r'$120.00');
      expect(CurrencyCode.khr.format(480000), '480,000 ៛');

      expect(PaymentMethod.fromCode('KHQR').labelKm, 'KHQR');
      expect(PaymentMethod.fromCode('CASH').labelKm, 'សាច់ប្រាក់');

      expect(PaymentStatus.fromCode('VOIDED').labelKm, 'បានមោឃៈ');
      expect(PaymentStatus.fromCode('REFUNDED').tone, StatusTone.info);

      expect(NotificationType.fromCode('ATTENDANCE').labelKm, 'វត្តមាន');
      expect(NotificationType.fromCode('PAYMENT').tone, StatusTone.success);
    });

    test('maps ISO day_of_week 1..7 to Khmer day names', () {
      expect(dayOfWeekLabelKm(1), 'ច័ន្ទ');
      expect(dayOfWeekLabelKm(2), 'អង្គារ');
      expect(dayOfWeekLabelKm(3), 'ពុធ');
      expect(dayOfWeekLabelKm(4), 'ព្រហស្បតិ៍');
      expect(dayOfWeekLabelKm(5), 'សុក្រ');
      expect(dayOfWeekLabelKm(6), 'សៅរ៍');
      expect(dayOfWeekLabelKm(7), 'អាទិត្យ');
      expect(dayOfWeekLabelKm(99), '—');
    });
  });
}
