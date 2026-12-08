import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/api_client.dart';
import '../core/app_theme.dart';
import '../core/khmer_enums.dart';
import '../models/academics.dart';
import '../models/admin_entities.dart';
import '../models/invoice.dart';
import '../models/schedule.dart';
import '../services/sms_api_service.dart';

String _todayIso() {
  final now = DateTime.now();
  final y = now.year.toString().padLeft(4, '0');
  final m = now.month.toString().padLeft(2, '0');
  final d = now.day.toString().padLeft(2, '0');
  return '$y-$m-$d';
}

String _daysFromNowIso(int days) {
  final dt = DateTime.now().add(Duration(days: days));
  final y = dt.year.toString().padLeft(4, '0');
  final m = dt.month.toString().padLeft(2, '0');
  final d = dt.day.toString().padLeft(2, '0');
  return '$y-$m-$d';
}

String formatApiError(Object error) {
  if (error is ApiException) {
    if (error.details.isNotEmpty) {
      final first = error.details.first;
      final msg = first['message']?.toString();
      if (msg != null && msg.isNotEmpty) {
        return '${error.message}\n• $msg';
      }
    }
    return error.message;
  }
  return error.toString();
}

Future<bool> showConfirmDeleteDialog(
  BuildContext context, {
  required String title,
  required String message,
}) async {
  final result = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      title: Text(title),
      content: Text(message),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(ctx).pop(false),
          child: const Text('បោះបង់'),
        ),
        FilledButton(
          style: FilledButton.styleFrom(backgroundColor: const Color(0xFFBE123C)),
          onPressed: () => Navigator.of(ctx).pop(true),
          child: const Text('លុប'),
        ),
      ],
    ),
  );
  return result == true;
}

class _AdminFormDialog extends StatelessWidget {
  const _AdminFormDialog({
    required this.title,
    required this.child,
    required this.saving,
    required this.onSave,
    this.errorText,
    this.saveLabel = 'រក្សាទុក',
  });

  final String title;
  final Widget child;
  final bool saving;
  final String? errorText;
  final String saveLabel;
  final VoidCallback onSave;

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
      content: SizedBox(
        width: 480,
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (errorText != null) ...[
                Container(
                  padding: const EdgeInsets.all(10),
                  margin: const EdgeInsets.only(bottom: 12),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFFF1F2),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: const Color(0xFFFECDD3)),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Icon(
                        Icons.error_outline_rounded,
                        color: Color(0xFFBE123C),
                        size: 18,
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          errorText!,
                          style: const TextStyle(
                            color: Color(0xFFBE123C),
                            fontSize: 12.5,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
              child,
            ],
          ),
        ),
      ),
      actions: [
        TextButton(
          onPressed: saving ? null : () => Navigator.of(context).pop(false),
          child: const Text('បោះបង់'),
        ),
        FilledButton(
          onPressed: saving ? null : onSave,
          child: saving
              ? const SizedBox(
                  width: 18,
                  height: 18,
                  child: CircularProgressIndicator(
                    strokeWidth: 2,
                    color: Colors.white,
                  ),
                )
              : Text(saveLabel),
        ),
      ],
    );
  }
}

// =============================================================================
// 1. Academic Year Dialog
// =============================================================================
Future<bool> showAcademicYearDialog(
  BuildContext context, {
  AcademicYearModel? existing,
}) async {
  final api = context.read<SmsApiService>();
  final nameCtrl = TextEditingController(text: existing?.name ?? '2026-2027');
  final startCtrl = TextEditingController(
    text: existing?.startDate ?? _todayIso(),
  );
  final endCtrl = TextEditingController(
    text: existing?.endDate ?? _daysFromNowIso(300),
  );
  var isCurrent = existing?.isCurrent ?? false;
  var saving = false;
  String? errorText;

  final ok = await showDialog<bool>(
    context: context,
    barrierDismissible: false,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setState) => _AdminFormDialog(
        title: existing == null ? 'បន្ថែមឆ្នាំសិក្សាថ្មី' : 'កែប្រែឆ្នាំសិក្សា',
        saving: saving,
        errorText: errorText,
        onSave: () async {
          if (nameCtrl.text.trim().isEmpty) {
            setState(() => errorText = 'សូមបញ្ចូលឈ្មោះឆ្នាំសិក្សា');
            return;
          }
          setState(() {
            saving = true;
            errorText = null;
          });
          try {
            if (existing == null) {
              await api.createAcademicYear(
                name: nameCtrl.text.trim(),
                startDate: startCtrl.text.trim(),
                endDate: endCtrl.text.trim(),
                isCurrent: isCurrent,
              );
            } else {
              await api.updateAcademicYear(
                existing.id,
                name: nameCtrl.text.trim(),
                startDate: startCtrl.text.trim(),
                endDate: endCtrl.text.trim(),
                isCurrent: isCurrent,
              );
            }
            if (ctx.mounted) Navigator.of(ctx).pop(true);
          } catch (e) {
            setState(() {
              saving = false;
              errorText = formatApiError(e);
            });
          }
        },
        child: Column(
          children: [
            TextField(
              controller: nameCtrl,
              decoration: const InputDecoration(
                labelText: 'ឈ្មោះឆ្នាំសិក្សា (ឧ. 2026-2027)',
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: startCtrl,
              decoration: const InputDecoration(
                labelText: 'ថ្ងៃចាប់ផ្តើម (YYYY-MM-DD)',
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: endCtrl,
              decoration: const InputDecoration(
                labelText: 'ថ្ងៃបញ្ចប់ (YYYY-MM-DD)',
              ),
            ),
            const SizedBox(height: 8),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              title: const Text('កំណត់ជាឆ្នាំសិក្សាបច្ចុប្បន្ន'),
              value: isCurrent,
              onChanged: (v) => setState(() => isCurrent = v),
            ),
          ],
        ),
      ),
    ),
  );
  return ok == true;
}

// =============================================================================
// 2. School Class Dialog
// =============================================================================
Future<bool> showSchoolClassDialog(
  BuildContext context, {
  SchoolClassModel? existing,
}) async {
  final api = context.read<SmsApiService>();
  List<AcademicYearModel> years = const [];
  List<TeacherRecordModel> teachers = const [];
  try {
    final res = await Future.wait<dynamic>([
      api.fetchAcademicYears(),
      api.fetchTeachers(),
    ]);
    years = res[0] as List<AcademicYearModel>;
    teachers = res[1] as List<TeacherRecordModel>;
  } catch (e) {
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(formatApiError(e))),
      );
    }
    return false;
  }

  if (!context.mounted) return false;
  if (years.isEmpty) {
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('សូមបង្កើតឆ្នាំសិក្សាជាមុនសិន')),
    );
    return false;
  }

  int selectedYearId =
      existing?.academicYearId ??
      years.firstWhere((y) => y.isCurrent, orElse: () => years.first).id;
  int? selectedTeacherId = existing?.homeroomTeacherId;
  final codeCtrl = TextEditingController(text: existing?.code ?? '');
  final nameCtrl = TextEditingController(text: existing?.name ?? '');
  final gradeCtrl = TextEditingController(text: existing?.gradeLevel ?? '10');
  final sectionCtrl = TextEditingController(text: existing?.section ?? 'A');
  final roomCtrl = TextEditingController(text: existing?.room ?? '');
  final capCtrl = TextEditingController(
    text: (existing?.capacity ?? 35).toString(),
  );
  var saving = false;
  String? errorText;

  final ok = await showDialog<bool>(
    context: context,
    barrierDismissible: false,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setState) => _AdminFormDialog(
        title: existing == null ? 'បង្កើតថ្នាក់រៀនថ្មី' : 'កែប្រែថ្នាក់រៀន',
        saving: saving,
        errorText: errorText,
        onSave: () async {
          final cap = int.tryParse(capCtrl.text.trim()) ?? 0;
          if (codeCtrl.text.trim().isEmpty ||
              nameCtrl.text.trim().isEmpty ||
              cap <= 0) {
            setState(
              () => errorText = 'សូមបញ្ចូលកូដថ្នាក់ ឈ្មោះថ្នាក់ និងចំនួនសិស្សអតិបរមា',
            );
            return;
          }
          setState(() {
            saving = true;
            errorText = null;
          });
          try {
            if (existing == null) {
              await api.createClass(
                academicYearId: selectedYearId,
                homeroomTeacherId: selectedTeacherId,
                code: codeCtrl.text.trim(),
                name: nameCtrl.text.trim(),
                gradeLevel: gradeCtrl.text.trim(),
                section: sectionCtrl.text.trim().isEmpty
                    ? null
                    : sectionCtrl.text.trim(),
                room: roomCtrl.text.trim().isEmpty
                    ? null
                    : roomCtrl.text.trim(),
                capacity: cap,
              );
            } else {
              await api.updateClass(
                existing.id,
                academicYearId: selectedYearId,
                homeroomTeacherId: selectedTeacherId,
                code: codeCtrl.text.trim(),
                name: nameCtrl.text.trim(),
                gradeLevel: gradeCtrl.text.trim(),
                section: sectionCtrl.text.trim().isEmpty
                    ? null
                    : sectionCtrl.text.trim(),
                room: roomCtrl.text.trim().isEmpty
                    ? null
                    : roomCtrl.text.trim(),
                capacity: cap,
              );
            }
            if (ctx.mounted) Navigator.of(ctx).pop(true);
          } catch (e) {
            setState(() {
              saving = false;
              errorText = formatApiError(e);
            });
          }
        },
        child: Column(
          children: [
            DropdownButtonFormField<int>(
              initialValue: selectedYearId,
              decoration: const InputDecoration(labelText: 'ឆ្នាំសិក្សា'),
              items: years
                  .map(
                    (y) => DropdownMenuItem(
                      value: y.id,
                      child: Text(y.isCurrent ? '${y.name} (បច្ចុប្បន្ន)' : y.name),
                    ),
                  )
                  .toList(),
              onChanged: (v) {
                if (v != null) setState(() => selectedYearId = v);
              },
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: codeCtrl,
                    decoration: const InputDecoration(
                      labelText: 'កូដថ្នាក់ (ឧ. 10A)',
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: gradeCtrl,
                    decoration: const InputDecoration(labelText: 'កម្រិតថ្នាក់'),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            TextField(
              controller: nameCtrl,
              decoration: const InputDecoration(labelText: 'ឈ្មោះថ្នាក់រៀន'),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: roomCtrl,
                    decoration: const InputDecoration(labelText: 'បន្ទប់'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: capCtrl,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(labelText: 'ចំនួនសិស្សអតិបរមា'),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<int?>(
              initialValue: teachers.any((t) => t.id == selectedTeacherId)
                  ? selectedTeacherId
                  : null,
              decoration: const InputDecoration(labelText: 'គ្រូបន្ទុកថ្នាក់ (ស្រេចចិត្ត)'),
              items: [
                const DropdownMenuItem<int?>(value: null, child: Text('— គ្មាន —')),
                ...teachers.map(
                  (t) => DropdownMenuItem<int?>(
                    value: t.id,
                    child: Text('${t.displayName} (${t.teacherCode})'),
                  ),
                ),
              ],
              onChanged: (v) => setState(() => selectedTeacherId = v),
            ),
          ],
        ),
      ),
    ),
  );
  return ok == true;
}

// =============================================================================
// 3. Subject Dialog
// =============================================================================
Future<bool> showSubjectDialog(
  BuildContext context, {
  SubjectModel? existing,
}) async {
  final api = context.read<SmsApiService>();
  final codeCtrl = TextEditingController(text: existing?.code ?? '');
  final nameCtrl = TextEditingController(text: existing?.name ?? '');
  final kmCtrl = TextEditingController(text: existing?.khmerName ?? '');
  final creditsCtrl = TextEditingController(
    text: (existing?.credits ?? 2.0).toString(),
  );
  final maxCtrl = TextEditingController(
    text: (existing?.maxScore ?? 100.0).toString(),
  );
  final passCtrl = TextEditingController(
    text: (existing?.passScore ?? 50.0).toString(),
  );
  var saving = false;
  String? errorText;

  final ok = await showDialog<bool>(
    context: context,
    barrierDismissible: false,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setState) => _AdminFormDialog(
        title: existing == null ? 'បន្ថែមមុខវិជ្ជាថ្មី' : 'កែប្រែមុខវិជ្ជា',
        saving: saving,
        errorText: errorText,
        onSave: () async {
          if (codeCtrl.text.trim().isEmpty || nameCtrl.text.trim().isEmpty) {
            setState(() => errorText = 'សូមបញ្ចូលកូដ និងឈ្មោះមុខវិជ្ជា');
            return;
          }
          setState(() {
            saving = true;
            errorText = null;
          });
          try {
            final credits = double.tryParse(creditsCtrl.text.trim()) ?? 1.0;
            final maxScore = double.tryParse(maxCtrl.text.trim()) ?? 100.0;
            final passScore = double.tryParse(passCtrl.text.trim()) ?? 50.0;
            if (existing == null) {
              await api.createSubject(
                code: codeCtrl.text.trim(),
                name: nameCtrl.text.trim(),
                khmerName: kmCtrl.text.trim().isEmpty
                    ? null
                    : kmCtrl.text.trim(),
                credits: credits,
                maxScore: maxScore,
                passScore: passScore,
              );
            } else {
              await api.updateSubject(
                existing.id,
                code: codeCtrl.text.trim(),
                name: nameCtrl.text.trim(),
                khmerName: kmCtrl.text.trim().isEmpty
                    ? null
                    : kmCtrl.text.trim(),
                credits: credits,
                maxScore: maxScore,
                passScore: passScore,
              );
            }
            if (ctx.mounted) Navigator.of(ctx).pop(true);
          } catch (e) {
            setState(() {
              saving = false;
              errorText = formatApiError(e);
            });
          }
        },
        child: Column(
          children: [
            TextField(
              controller: codeCtrl,
              decoration: const InputDecoration(
                labelText: 'កូដមុខវិជ្ជា (ឧ. MATH10)',
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: nameCtrl,
              decoration: const InputDecoration(labelText: 'ឈ្មោះជាភាសាអង់គ្លេស'),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: kmCtrl,
              decoration: const InputDecoration(labelText: 'ឈ្មោះជាភាសាខ្មែរ'),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: creditsCtrl,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(labelText: 'មេគុណ'),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: TextField(
                    controller: maxCtrl,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(labelText: 'ពិន្ទុអតិបរមា'),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: TextField(
                    controller: passCtrl,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(labelText: 'ពិន្ទុជាប់'),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    ),
  );
  return ok == true;
}

// =============================================================================
// 4. Student Dialog
// =============================================================================
Future<bool> showStudentDialog(
  BuildContext context, {
  StudentRecordModel? existing,
}) async {
  final api = context.read<SmsApiService>();
  final codeCtrl = TextEditingController(text: existing?.studentCode ?? '');
  final firstCtrl = TextEditingController(text: existing?.firstName ?? '');
  final lastCtrl = TextEditingController(text: existing?.lastName ?? '');
  final kmCtrl = TextEditingController(text: existing?.khmerName ?? '');
  final dobCtrl = TextEditingController(
    text: existing?.dateOfBirth ?? '2010-01-15',
  );
  final userCtrl = TextEditingController(text: existing?.username ?? '');
  final emailCtrl = TextEditingController(text: existing?.email ?? '');
  final passCtrl = TextEditingController();
  final phoneCtrl = TextEditingController(text: existing?.phone ?? '');
  var gender = existing?.gender ?? 'MALE';
  var saving = false;
  String? errorText;

  final ok = await showDialog<bool>(
    context: context,
    barrierDismissible: false,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setState) => _AdminFormDialog(
        title: existing == null ? 'បន្ថែមសិស្សថ្មី' : 'កែប្រែព័ត៌មានសិស្ស',
        saving: saving,
        errorText: errorText,
        onSave: () async {
          if (codeCtrl.text.trim().isEmpty ||
              firstCtrl.text.trim().isEmpty ||
              lastCtrl.text.trim().isEmpty) {
            setState(() => errorText = 'សូមបញ្ចូលកូដសិស្ស និងឈ្មោះសិស្ស');
            return;
          }
          if (existing == null &&
              (userCtrl.text.trim().isEmpty ||
                  emailCtrl.text.trim().isEmpty ||
                  passCtrl.text.length < 8)) {
            setState(
              () => errorText =
                  'សូមបញ្ចូល Username, Email និងពាក្យសម្ងាត់ (យ៉ាងតិច ៨ តួអក្សរ)',
            );
            return;
          }
          setState(() {
            saving = true;
            errorText = null;
          });
          try {
            if (existing == null) {
              await api.createStudent(
                username: userCtrl.text.trim(),
                email: emailCtrl.text.trim(),
                password: passCtrl.text,
                studentCode: codeCtrl.text.trim(),
                firstName: firstCtrl.text.trim(),
                lastName: lastCtrl.text.trim(),
                khmerName: kmCtrl.text.trim().isEmpty
                    ? null
                    : kmCtrl.text.trim(),
                gender: gender,
                dateOfBirth: dobCtrl.text.trim(),
                phone: phoneCtrl.text.trim().isEmpty
                    ? null
                    : phoneCtrl.text.trim(),
              );
            } else {
              await api.updateStudent(
                existing.id,
                studentCode: codeCtrl.text.trim(),
                firstName: firstCtrl.text.trim(),
                lastName: lastCtrl.text.trim(),
                khmerName: kmCtrl.text.trim().isEmpty
                    ? null
                    : kmCtrl.text.trim(),
                gender: gender,
                dateOfBirth: dobCtrl.text.trim(),
                phone: phoneCtrl.text.trim().isEmpty
                    ? null
                    : phoneCtrl.text.trim(),
                password: passCtrl.text.isEmpty ? null : passCtrl.text,
              );
            }
            if (ctx.mounted) Navigator.of(ctx).pop(true);
          } catch (e) {
            setState(() {
              saving = false;
              errorText = formatApiError(e);
            });
          }
        },
        child: Column(
          children: [
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: codeCtrl,
                    decoration: const InputDecoration(labelText: 'កូដសិស្ស (ឧ. STU-101)'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: gender,
                    decoration: const InputDecoration(labelText: 'ភេទ'),
                    items: const [
                      DropdownMenuItem(value: 'MALE', child: Text('ប្រុស')),
                      DropdownMenuItem(value: 'FEMALE', child: Text('ស្រី')),
                      DropdownMenuItem(value: 'OTHER', child: Text('ផ្សេងៗ')),
                    ],
                    onChanged: (v) {
                      if (v != null) setState(() => gender = v);
                    },
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: firstCtrl,
                    decoration: const InputDecoration(labelText: 'នាមខ្លួន (EN)'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: lastCtrl,
                    decoration: const InputDecoration(labelText: 'នាមត្រកូល (EN)'),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            TextField(
              controller: kmCtrl,
              decoration: const InputDecoration(labelText: 'ឈ្មោះជាភាសាខ្មែរ'),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: dobCtrl,
                    decoration: const InputDecoration(
                      labelText: 'ថ្ងៃកំណើត (YYYY-MM-DD)',
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: phoneCtrl,
                    decoration: const InputDecoration(labelText: 'លេខទូរស័ព្ទ'),
                  ),
                ),
              ],
            ),
            if (existing == null) ...[
              const SizedBox(height: 12),
              TextField(
                controller: userCtrl,
                decoration: const InputDecoration(labelText: 'ឈ្មោះគណនី (Username)'),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: emailCtrl,
                keyboardType: TextInputType.emailAddress,
                decoration: const InputDecoration(labelText: 'អ៊ីមែល (Email)'),
              ),
            ],
            const SizedBox(height: 12),
            TextField(
              controller: passCtrl,
              obscureText: true,
              decoration: InputDecoration(
                labelText: existing == null
                    ? 'ពាក្យសម្ងាត់ (យ៉ាងតិច ៨ តួ)'
                    : 'ប្តូរពាក្យសម្ងាត់ (ទុកទទេបើមិនប្តូរ)',
              ),
            ),
          ],
        ),
      ),
    ),
  );
  return ok == true;
}

// =============================================================================
// 5. Teacher Dialog
// =============================================================================
Future<bool> showTeacherDialog(
  BuildContext context, {
  TeacherRecordModel? existing,
}) async {
  final api = context.read<SmsApiService>();
  final codeCtrl = TextEditingController(text: existing?.teacherCode ?? '');
  final firstCtrl = TextEditingController(text: existing?.firstName ?? '');
  final lastCtrl = TextEditingController(text: existing?.lastName ?? '');
  final kmCtrl = TextEditingController(text: existing?.khmerName ?? '');
  final specCtrl = TextEditingController(text: existing?.specialization ?? '');
  final phoneCtrl = TextEditingController(text: existing?.phone ?? '');
  final userCtrl = TextEditingController(text: existing?.username ?? '');
  final emailCtrl = TextEditingController(text: existing?.email ?? '');
  final passCtrl = TextEditingController();
  var gender = existing?.gender ?? 'MALE';
  var saving = false;
  String? errorText;

  final ok = await showDialog<bool>(
    context: context,
    barrierDismissible: false,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setState) => _AdminFormDialog(
        title: existing == null ? 'បន្ថែមគ្រូបង្រៀនថ្មី' : 'កែប្រែព័ត៌មានគ្រូ',
        saving: saving,
        errorText: errorText,
        onSave: () async {
          if (codeCtrl.text.trim().isEmpty ||
              firstCtrl.text.trim().isEmpty ||
              lastCtrl.text.trim().isEmpty) {
            setState(() => errorText = 'សូមបញ្ចូលកូដគ្រូ និងឈ្មោះគ្រូ');
            return;
          }
          if (existing == null &&
              (userCtrl.text.trim().isEmpty ||
                  emailCtrl.text.trim().isEmpty ||
                  passCtrl.text.length < 8)) {
            setState(
              () => errorText =
                  'សូមបញ្ចូល Username, Email និងពាក្យសម្ងាត់ (យ៉ាងតិច ៨ តួអក្សរ)',
            );
            return;
          }
          setState(() {
            saving = true;
            errorText = null;
          });
          try {
            if (existing == null) {
              await api.createTeacher(
                username: userCtrl.text.trim(),
                email: emailCtrl.text.trim(),
                password: passCtrl.text,
                teacherCode: codeCtrl.text.trim(),
                firstName: firstCtrl.text.trim(),
                lastName: lastCtrl.text.trim(),
                khmerName: kmCtrl.text.trim().isEmpty
                    ? null
                    : kmCtrl.text.trim(),
                gender: gender,
                specialization: specCtrl.text.trim().isEmpty
                    ? null
                    : specCtrl.text.trim(),
                phone: phoneCtrl.text.trim().isEmpty
                    ? null
                    : phoneCtrl.text.trim(),
              );
            } else {
              await api.updateTeacher(
                existing.id,
                teacherCode: codeCtrl.text.trim(),
                firstName: firstCtrl.text.trim(),
                lastName: lastCtrl.text.trim(),
                khmerName: kmCtrl.text.trim().isEmpty
                    ? null
                    : kmCtrl.text.trim(),
                gender: gender,
                specialization: specCtrl.text.trim().isEmpty
                    ? null
                    : specCtrl.text.trim(),
                phone: phoneCtrl.text.trim().isEmpty
                    ? null
                    : phoneCtrl.text.trim(),
                password: passCtrl.text.isEmpty ? null : passCtrl.text,
              );
            }
            if (ctx.mounted) Navigator.of(ctx).pop(true);
          } catch (e) {
            setState(() {
              saving = false;
              errorText = formatApiError(e);
            });
          }
        },
        child: Column(
          children: [
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: codeCtrl,
                    decoration: const InputDecoration(labelText: 'កូដគ្រូ (ឧ. TCH-010)'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: gender,
                    decoration: const InputDecoration(labelText: 'ភេទ'),
                    items: const [
                      DropdownMenuItem(value: 'MALE', child: Text('ប្រុស')),
                      DropdownMenuItem(value: 'FEMALE', child: Text('ស្រី')),
                      DropdownMenuItem(value: 'OTHER', child: Text('ផ្សេងៗ')),
                    ],
                    onChanged: (v) {
                      if (v != null) setState(() => gender = v);
                    },
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: firstCtrl,
                    decoration: const InputDecoration(labelText: 'នាមខ្លួន (EN)'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: lastCtrl,
                    decoration: const InputDecoration(labelText: 'នាមត្រកូល (EN)'),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            TextField(
              controller: kmCtrl,
              decoration: const InputDecoration(labelText: 'ឈ្មោះជាភាសាខ្មែរ'),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: specCtrl,
                    decoration: const InputDecoration(labelText: 'ជំនាញឯកទេស'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: phoneCtrl,
                    decoration: const InputDecoration(labelText: 'លេខទូរស័ព្ទ'),
                  ),
                ),
              ],
            ),
            if (existing == null) ...[
              const SizedBox(height: 12),
              TextField(
                controller: userCtrl,
                decoration: const InputDecoration(labelText: 'ឈ្មោះគណនី (Username)'),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: emailCtrl,
                keyboardType: TextInputType.emailAddress,
                decoration: const InputDecoration(labelText: 'អ៊ីមែល (Email)'),
              ),
            ],
            const SizedBox(height: 12),
            TextField(
              controller: passCtrl,
              obscureText: true,
              decoration: InputDecoration(
                labelText: existing == null
                    ? 'ពាក្យសម្ងាត់ (យ៉ាងតិច ៨ តួ)'
                    : 'ប្តូរពាក្យសម្ងាត់ (ទុកទទេបើមិនប្តូរ)',
              ),
            ),
          ],
        ),
      ),
    ),
  );
  return ok == true;
}

// =============================================================================
// 6. Parent Dialog & Link Student Dialog
// =============================================================================
Future<bool> showParentDialog(
  BuildContext context, {
  ParentRecordModel? existing,
}) async {
  final api = context.read<SmsApiService>();
  final firstCtrl = TextEditingController(text: existing?.firstName ?? '');
  final lastCtrl = TextEditingController(text: existing?.lastName ?? '');
  final kmCtrl = TextEditingController(text: existing?.khmerName ?? '');
  final phoneCtrl = TextEditingController(text: existing?.phone ?? '');
  final occCtrl = TextEditingController(text: existing?.occupation ?? '');
  final userCtrl = TextEditingController(text: existing?.username ?? '');
  final emailCtrl = TextEditingController(text: existing?.email ?? '');
  final passCtrl = TextEditingController();
  var saving = false;
  String? errorText;

  final ok = await showDialog<bool>(
    context: context,
    barrierDismissible: false,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setState) => _AdminFormDialog(
        title: existing == null ? 'បន្ថែមអាណាព្យាបាលថ្មី' : 'កែប្រែអាណាព្យាបាល',
        saving: saving,
        errorText: errorText,
        onSave: () async {
          if (firstCtrl.text.trim().isEmpty ||
              lastCtrl.text.trim().isEmpty ||
              phoneCtrl.text.trim().isEmpty) {
            setState(() => errorText = 'សូមបញ្ចូលឈ្មោះ និងលេខទូរស័ព្ទ');
            return;
          }
          if (existing == null &&
              (userCtrl.text.trim().isEmpty ||
                  emailCtrl.text.trim().isEmpty ||
                  passCtrl.text.length < 8)) {
            setState(
              () => errorText =
                  'សូមបញ្ចូល Username, Email និងពាក្យសម្ងាត់ (យ៉ាងតិច ៨ តួអក្សរ)',
            );
            return;
          }
          setState(() {
            saving = true;
            errorText = null;
          });
          try {
            if (existing == null) {
              await api.createParent(
                username: userCtrl.text.trim(),
                email: emailCtrl.text.trim(),
                password: passCtrl.text,
                firstName: firstCtrl.text.trim(),
                lastName: lastCtrl.text.trim(),
                khmerName: kmCtrl.text.trim().isEmpty
                    ? null
                    : kmCtrl.text.trim(),
                phone: phoneCtrl.text.trim(),
                occupation: occCtrl.text.trim().isEmpty
                    ? null
                    : occCtrl.text.trim(),
              );
            } else {
              await api.updateParent(
                existing.id,
                firstName: firstCtrl.text.trim(),
                lastName: lastCtrl.text.trim(),
                khmerName: kmCtrl.text.trim().isEmpty
                    ? null
                    : kmCtrl.text.trim(),
                phone: phoneCtrl.text.trim(),
                occupation: occCtrl.text.trim().isEmpty
                    ? null
                    : occCtrl.text.trim(),
                password: passCtrl.text.isEmpty ? null : passCtrl.text,
              );
            }
            if (ctx.mounted) Navigator.of(ctx).pop(true);
          } catch (e) {
            setState(() {
              saving = false;
              errorText = formatApiError(e);
            });
          }
        },
        child: Column(
          children: [
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: firstCtrl,
                    decoration: const InputDecoration(labelText: 'នាមខ្លួន (EN)'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: lastCtrl,
                    decoration: const InputDecoration(labelText: 'នាមត្រកូល (EN)'),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            TextField(
              controller: kmCtrl,
              decoration: const InputDecoration(labelText: 'ឈ្មោះជាភាសាខ្មែរ'),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: phoneCtrl,
                    decoration: const InputDecoration(labelText: 'លេខទូរស័ព្ទ *'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: occCtrl,
                    decoration: const InputDecoration(labelText: 'មុខរបរ'),
                  ),
                ),
              ],
            ),
            if (existing == null) ...[
              const SizedBox(height: 12),
              TextField(
                controller: userCtrl,
                decoration: const InputDecoration(labelText: 'ឈ្មោះគណនី (Username)'),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: emailCtrl,
                keyboardType: TextInputType.emailAddress,
                decoration: const InputDecoration(labelText: 'អ៊ីមែល (Email)'),
              ),
            ],
            const SizedBox(height: 12),
            TextField(
              controller: passCtrl,
              obscureText: true,
              decoration: InputDecoration(
                labelText: existing == null
                    ? 'ពាក្យសម្ងាត់ (យ៉ាងតិច ៨ តួ)'
                    : 'ប្តូរពាក្យសម្ងាត់ (ទុកទទេបើមិនប្តូរ)',
              ),
            ),
          ],
        ),
      ),
    ),
  );
  return ok == true;
}

Future<bool> showLinkStudentToParentDialog(
  BuildContext context, {
  required ParentRecordModel parent,
}) async {
  final api = context.read<SmsApiService>();
  List<StudentRecordModel> students = const [];
  try {
    students = await api.fetchStudents();
  } catch (e) {
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(formatApiError(e))),
      );
    }
    return false;
  }
  if (!context.mounted || students.isEmpty) return false;

  int selectedStudentId = students.first.id;
  String relationship = 'FATHER';
  var saving = false;
  String? errorText;

  final ok = await showDialog<bool>(
    context: context,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setState) => _AdminFormDialog(
        title: 'ភ្ជាប់សិស្សទៅ ${parent.displayName}',
        saving: saving,
        errorText: errorText,
        saveLabel: 'ភ្ជាប់សិស្ស',
        onSave: () async {
          setState(() {
            saving = true;
            errorText = null;
          });
          try {
            await api.linkStudentParent(
              studentId: selectedStudentId,
              parentId: parent.id,
              relationship: relationship,
            );
            if (ctx.mounted) Navigator.of(ctx).pop(true);
          } catch (e) {
            setState(() {
              saving = false;
              errorText = formatApiError(e);
            });
          }
        },
        child: Column(
          children: [
            DropdownButtonFormField<int>(
              initialValue: selectedStudentId,
              decoration: const InputDecoration(labelText: 'ជ្រើសរើសសិស្ស'),
              items: students
                  .map(
                    (s) => DropdownMenuItem(
                      value: s.id,
                      child: Text('${s.displayName} (${s.studentCode})'),
                    ),
                  )
                  .toList(),
              onChanged: (v) {
                if (v != null) setState(() => selectedStudentId = v);
              },
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: relationship,
              decoration: const InputDecoration(labelText: 'ទំនាក់ទំនង'),
              items: RelationshipType.values
                  .map(
                    (r) => DropdownMenuItem(
                      value: r.code,
                      child: Text(r.labelKm),
                    ),
                  )
                  .toList(),
              onChanged: (v) {
                if (v != null) setState(() => relationship = v);
              },
            ),
          ],
        ),
      ),
    ),
  );
  return ok == true;
}

// =============================================================================
// 7. Enrollment Dialog (Single & Bulk)
// =============================================================================
Future<bool> showEnrollmentDialog(
  BuildContext context, {
  bool initialBulkMode = false,
}) async {
  final api = context.read<SmsApiService>();
  List<SchoolClassModel> classes = const [];
  List<StudentRecordModel> students = const [];
  try {
    final res = await Future.wait<dynamic>([
      api.fetchClasses(),
      api.fetchStudents(),
    ]);
    classes = res[0] as List<SchoolClassModel>;
    students = res[1] as List<StudentRecordModel>;
  } catch (e) {
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(formatApiError(e))),
      );
    }
    return false;
  }
  if (!context.mounted) return false;
  if (classes.isEmpty || students.isEmpty) {
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('ត្រូវមានថ្នាក់រៀន និងសិស្សជាមុនសិន')),
    );
    return false;
  }

  var bulkMode = initialBulkMode;
  int selectedClassId = classes.first.id;
  int selectedStudentId = students.first.id;
  final selectedStudentIds = <int>{};
  final rollCtrl = TextEditingController();
  var saving = false;
  String? errorText;

  final ok = await showDialog<bool>(
    context: context,
    barrierDismissible: false,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setState) => _AdminFormDialog(
        title: 'ចុះឈ្មោះសិស្សចូលថ្នាក់',
        saving: saving,
        errorText: errorText,
        saveLabel: bulkMode ? 'ចុះឈ្មោះជាក្រុម' : 'ចុះឈ្មោះសិស្ស',
        onSave: () async {
          if (bulkMode && selectedStudentIds.isEmpty) {
            setState(() => errorText = 'សូមជ្រើសរើសសិស្សយ៉ាងតិច ១ នាក់');
            return;
          }
          setState(() {
            saving = true;
            errorText = null;
          });
          try {
            if (bulkMode) {
              await api.bulkCreateEnrollments(
                classId: selectedClassId,
                studentIds: selectedStudentIds.toList(),
              );
            } else {
              await api.createEnrollment(
                studentId: selectedStudentId,
                classId: selectedClassId,
                rollNumber: rollCtrl.text.trim().isEmpty
                    ? null
                    : rollCtrl.text.trim(),
              );
            }
            if (ctx.mounted) Navigator.of(ctx).pop(true);
          } catch (e) {
            setState(() {
              saving = false;
              errorText = formatApiError(e);
            });
          }
        },
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            SegmentedButton<bool>(
              segments: const [
                ButtonSegment(value: false, label: Text('ម្នាក់ៗ')),
                ButtonSegment(value: true, label: Text('ចុះឈ្មោះជាក្រុម (Bulk)')),
              ],
              selected: {bulkMode},
              onSelectionChanged: (s) => setState(() => bulkMode = s.first),
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<int>(
              initialValue: selectedClassId,
              decoration: const InputDecoration(labelText: 'ជ្រើសរើសថ្នាក់រៀន'),
              items: classes
                  .map(
                    (c) => DropdownMenuItem(
                      value: c.id,
                      child: Text('${c.code} — ${c.name}'),
                    ),
                  )
                  .toList(),
              onChanged: (v) {
                if (v != null) setState(() => selectedClassId = v);
              },
            ),
            const SizedBox(height: 12),
            if (!bulkMode) ...[
              DropdownButtonFormField<int>(
                initialValue: selectedStudentId,
                decoration: const InputDecoration(labelText: 'ជ្រើសរើសសិស្ស'),
                items: students
                    .map(
                      (s) => DropdownMenuItem(
                        value: s.id,
                        child: Text('${s.displayName} (${s.studentCode})'),
                      ),
                    )
                    .toList(),
                onChanged: (v) {
                  if (v != null) setState(() => selectedStudentId = v);
                },
              ),
              const SizedBox(height: 12),
              TextField(
                controller: rollCtrl,
                decoration: const InputDecoration(
                  labelText: 'លេខរៀងក្នុងថ្នាក់ (ស្រេចចិត្ត)',
                ),
              ),
            ] else ...[
              Text(
                'ជ្រើសរើសសិស្ស (${selectedStudentIds.length} នាក់)',
                style: const TextStyle(fontWeight: FontWeight.w600),
              ),
              const SizedBox(height: 6),
              Container(
                constraints: const BoxConstraints(maxHeight: 220),
                decoration: BoxDecoration(
                  border: Border.all(color: AppTheme.border),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: ListView.builder(
                  shrinkWrap: true,
                  itemCount: students.length,
                  itemBuilder: (_, i) {
                    final s = students[i];
                    final checked = selectedStudentIds.contains(s.id);
                    return CheckboxListTile(
                      dense: true,
                      value: checked,
                      title: Text(s.displayName),
                      subtitle: Text(s.studentCode),
                      onChanged: (v) {
                        setState(() {
                          if (v == true) {
                            selectedStudentIds.add(s.id);
                          } else {
                            selectedStudentIds.remove(s.id);
                          }
                        });
                      },
                    );
                  },
                ),
              ),
            ],
          ],
        ),
      ),
    ),
  );
  return ok == true;
}

// =============================================================================
// 8. Schedule Dialog (with 422 SCHEDULE_CONFLICT feedback)
// =============================================================================
Future<bool> showScheduleDialog(
  BuildContext context, {
  ScheduleModel? existing,
}) async {
  final api = context.read<SmsApiService>();
  List<SchoolClassModel> classes = const [];
  List<SubjectModel> subjects = const [];
  List<TeacherRecordModel> teachers = const [];
  try {
    final res = await Future.wait<dynamic>([
      api.fetchClasses(),
      api.fetchSubjects(),
      api.fetchTeachers(),
    ]);
    classes = res[0] as List<SchoolClassModel>;
    subjects = res[1] as List<SubjectModel>;
    teachers = res[2] as List<TeacherRecordModel>;
  } catch (e) {
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(formatApiError(e))),
      );
    }
    return false;
  }
  if (!context.mounted) return false;
  if (classes.isEmpty || subjects.isEmpty || teachers.isEmpty) {
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('ត្រូវមានថ្នាក់រៀន មុខវិជ្ជា និងគ្រូបង្រៀនជាមុនសិន'),
      ),
    );
    return false;
  }

  int classId = existing?.classId ?? classes.first.id;
  int subjectId = existing?.subjectId ?? subjects.first.id;
  int teacherId = existing?.teacherId ?? teachers.first.id;
  int dayOfWeek = existing?.dayOfWeek ?? 1;
  final startCtrl = TextEditingController(
    text: (existing?.startTime ?? '07:30').substring(0, 5),
  );
  final endCtrl = TextEditingController(
    text: (existing?.endTime ?? '09:00').substring(0, 5),
  );
  final roomCtrl = TextEditingController(text: existing?.room ?? '');
  var saving = false;
  String? errorText;

  final ok = await showDialog<bool>(
    context: context,
    barrierDismissible: false,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setState) => _AdminFormDialog(
        title: existing == null ? 'បង្កើតកាលវិភាគសិក្សា' : 'កែប្រែកាលវិភាគសិក្សា',
        saving: saving,
        errorText: errorText,
        onSave: () async {
          setState(() {
            saving = true;
            errorText = null;
          });
          try {
            if (existing == null) {
              await api.createSchedule(
                classId: classId,
                subjectId: subjectId,
                teacherId: teacherId,
                dayOfWeek: dayOfWeek,
                startTime: startCtrl.text.trim(),
                endTime: endCtrl.text.trim(),
                room: roomCtrl.text.trim().isEmpty
                    ? null
                    : roomCtrl.text.trim(),
              );
            } else {
              await api.updateSchedule(
                existing.id,
                classId: classId,
                subjectId: subjectId,
                teacherId: teacherId,
                dayOfWeek: dayOfWeek,
                startTime: startCtrl.text.trim(),
                endTime: endCtrl.text.trim(),
                room: roomCtrl.text.trim().isEmpty
                    ? null
                    : roomCtrl.text.trim(),
              );
            }
            if (ctx.mounted) Navigator.of(ctx).pop(true);
          } on ApiException catch (e) {
            setState(() {
              saving = false;
              if (e.code == 'SCHEDULE_CONFLICT' || e.statusCode == 422) {
                errorText = 'ជាន់ម៉ោងសិក្សា (SCHEDULE_CONFLICT)៖ ${formatApiError(e)}';
              } else {
                errorText = formatApiError(e);
              }
            });
          } catch (e) {
            setState(() {
              saving = false;
              errorText = formatApiError(e);
            });
          }
        },
        child: Column(
          children: [
            DropdownButtonFormField<int>(
              initialValue: classes.any((c) => c.id == classId)
                  ? classId
                  : classes.first.id,
              decoration: const InputDecoration(labelText: 'ថ្នាក់រៀន'),
              items: classes
                  .map(
                    (c) => DropdownMenuItem(
                      value: c.id,
                      child: Text('${c.code} — ${c.name}'),
                    ),
                  )
                  .toList(),
              onChanged: (v) {
                if (v != null) setState(() => classId = v);
              },
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<int>(
              initialValue: subjects.any((s) => s.id == subjectId)
                  ? subjectId
                  : subjects.first.id,
              decoration: const InputDecoration(labelText: 'មុខវិជ្ជា'),
              items: subjects
                  .map(
                    (s) => DropdownMenuItem(
                      value: s.id,
                      child: Text('${s.displayName} (${s.code})'),
                    ),
                  )
                  .toList(),
              onChanged: (v) {
                if (v != null) setState(() => subjectId = v);
              },
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<int>(
              initialValue: teachers.any((t) => t.id == teacherId)
                  ? teacherId
                  : teachers.first.id,
              decoration: const InputDecoration(labelText: 'គ្រូបង្រៀន'),
              items: teachers
                  .map(
                    (t) => DropdownMenuItem(
                      value: t.id,
                      child: Text('${t.displayName} (${t.teacherCode})'),
                    ),
                  )
                  .toList(),
              onChanged: (v) {
                if (v != null) setState(() => teacherId = v);
              },
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<int>(
              initialValue: dayOfWeek,
              decoration: const InputDecoration(labelText: 'ថ្ងៃសិក្សា'),
              items: List.generate(
                7,
                (i) => DropdownMenuItem(
                  value: i + 1,
                  child: Text('ថ្ងៃ${dayOfWeekLabelKm(i + 1)}'),
                ),
              ),
              onChanged: (v) {
                if (v != null) setState(() => dayOfWeek = v);
              },
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: startCtrl,
                    decoration: const InputDecoration(
                      labelText: 'ម៉ោងចាប់ផ្តើម (HH:MM)',
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: endCtrl,
                    decoration: const InputDecoration(
                      labelText: 'ម៉ោងបញ្ចប់ (HH:MM)',
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            TextField(
              controller: roomCtrl,
              decoration: const InputDecoration(labelText: 'បន្ទប់ (ឧ. R101)'),
            ),
          ],
        ),
      ),
    ),
  );
  return ok == true;
}

// =============================================================================
// 9. Exam Session Dialog
// =============================================================================
Future<bool> showExamSessionDialog(
  BuildContext context, {
  ExamSessionModel? existing,
}) async {
  final api = context.read<SmsApiService>();
  List<SchoolClassModel> classes = const [];
  List<SubjectModel> subjects = const [];
  try {
    final res = await Future.wait<dynamic>([
      api.fetchClasses(),
      api.fetchSubjects(),
    ]);
    classes = res[0] as List<SchoolClassModel>;
    subjects = res[1] as List<SubjectModel>;
  } catch (e) {
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(formatApiError(e))),
      );
    }
    return false;
  }
  if (!context.mounted || classes.isEmpty || subjects.isEmpty) return false;

  int classId = existing?.classId ?? classes.first.id;
  int subjectId = existing?.subjectId ?? subjects.first.id;
  String term = existing?.term ?? 'TERM_1';
  final titleCtrl = TextEditingController(
    text: existing?.title ?? 'ប្រឡងពាក់កណ្តាលឆមាស',
  );
  final dateCtrl = TextEditingController(
    text: existing?.examDate ?? _daysFromNowIso(7),
  );
  final startCtrl = TextEditingController(
    text: (existing?.startTime ?? '08:00').substring(0, 5),
  );
  final endCtrl = TextEditingController(
    text: (existing?.endTime ?? '10:00').substring(0, 5),
  );
  final roomCtrl = TextEditingController(text: existing?.room ?? '');
  final maxCtrl = TextEditingController(
    text: (existing?.maxScore ?? 100).toString(),
  );
  var saving = false;
  String? errorText;

  final ok = await showDialog<bool>(
    context: context,
    barrierDismissible: false,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setState) => _AdminFormDialog(
        title: existing == null ? 'បង្កើតកាលវិភាគប្រឡង' : 'កែប្រែកាលវិភាគប្រឡង',
        saving: saving,
        errorText: errorText,
        onSave: () async {
          if (titleCtrl.text.trim().isEmpty) {
            setState(() => errorText = 'សូមបញ្ចូលចំណងជើងប្រឡង');
            return;
          }
          setState(() {
            saving = true;
            errorText = null;
          });
          try {
            final maxScore = double.tryParse(maxCtrl.text.trim()) ?? 100.0;
            if (existing == null) {
              await api.createExamSession(
                classId: classId,
                subjectId: subjectId,
                term: term,
                title: titleCtrl.text.trim(),
                examDate: dateCtrl.text.trim(),
                startTime: startCtrl.text.trim(),
                endTime: endCtrl.text.trim(),
                room: roomCtrl.text.trim().isEmpty
                    ? null
                    : roomCtrl.text.trim(),
                maxScore: maxScore,
              );
            } else {
              await api.updateExamSession(
                existing.id,
                classId: classId,
                subjectId: subjectId,
                term: term,
                title: titleCtrl.text.trim(),
                examDate: dateCtrl.text.trim(),
                startTime: startCtrl.text.trim(),
                endTime: endCtrl.text.trim(),
                room: roomCtrl.text.trim().isEmpty
                    ? null
                    : roomCtrl.text.trim(),
                maxScore: maxScore,
              );
            }
            if (ctx.mounted) Navigator.of(ctx).pop(true);
          } catch (e) {
            setState(() {
              saving = false;
              errorText = formatApiError(e);
            });
          }
        },
        child: Column(
          children: [
            TextField(
              controller: titleCtrl,
              decoration: const InputDecoration(labelText: 'ចំណងជើងការប្រឡង'),
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<int>(
              initialValue: classes.any((c) => c.id == classId)
                  ? classId
                  : classes.first.id,
              decoration: const InputDecoration(labelText: 'ថ្នាក់រៀន'),
              items: classes
                  .map(
                    (c) => DropdownMenuItem(
                      value: c.id,
                      child: Text('${c.code} — ${c.name}'),
                    ),
                  )
                  .toList(),
              onChanged: (v) {
                if (v != null) setState(() => classId = v);
              },
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<int>(
              initialValue: subjects.any((s) => s.id == subjectId)
                  ? subjectId
                  : subjects.first.id,
              decoration: const InputDecoration(labelText: 'មុខវិជ្ជា'),
              items: subjects
                  .map(
                    (s) => DropdownMenuItem(
                      value: s.id,
                      child: Text('${s.displayName} (${s.code})'),
                    ),
                  )
                  .toList(),
              onChanged: (v) {
                if (v != null) setState(() => subjectId = v);
              },
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: term,
              decoration: const InputDecoration(labelText: 'ឆមាស'),
              items: TermCode.values
                  .map(
                    (t) => DropdownMenuItem(
                      value: t.code,
                      child: Text(t.labelKm),
                    ),
                  )
                  .toList(),
              onChanged: (v) {
                if (v != null) setState(() => term = v);
              },
            ),
            const SizedBox(height: 12),
            TextField(
              controller: dateCtrl,
              decoration: const InputDecoration(
                labelText: 'ថ្ងៃប្រឡង (YYYY-MM-DD)',
              ),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: startCtrl,
                    decoration: const InputDecoration(labelText: 'ម៉ោងចាប់ផ្តើម'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: endCtrl,
                    decoration: const InputDecoration(labelText: 'ម៉ោងបញ្ចប់'),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: roomCtrl,
                    decoration: const InputDecoration(labelText: 'បន្ទប់'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: maxCtrl,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(labelText: 'ពិន្ទុអតិបរមា'),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    ),
  );
  return ok == true;
}

// =============================================================================
// 10. Issue Invoice Dialog (Single & Bulk by Class)
// =============================================================================
Future<bool> showIssueInvoiceDialog(
  BuildContext context, {
  bool initialBulkMode = false,
}) async {
  final api = context.read<SmsApiService>();
  List<AcademicYearModel> years = const [];
  List<SchoolClassModel> classes = const [];
  List<StudentRecordModel> students = const [];
  try {
    final res = await Future.wait<dynamic>([
      api.fetchAcademicYears(),
      api.fetchClasses(),
      api.fetchStudents(),
    ]);
    years = res[0] as List<AcademicYearModel>;
    classes = res[1] as List<SchoolClassModel>;
    students = res[2] as List<StudentRecordModel>;
  } catch (e) {
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(formatApiError(e))),
      );
    }
    return false;
  }
  if (!context.mounted) return false;
  if (years.isEmpty || (students.isEmpty && classes.isEmpty)) {
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('ត្រូវមានឆ្នាំសិក្សា និងសិស្ស/ថ្នាក់រៀនជាមុនសិន')),
    );
    return false;
  }

  var bulkMode = initialBulkMode;
  int yearId = years.firstWhere((y) => y.isCurrent, orElse: () => years.first).id;
  int? studentId = students.isNotEmpty ? students.first.id : null;
  int? classId = classes.isNotEmpty ? classes.first.id : null;
  final titleCtrl = TextEditingController(text: 'ថ្លៃសិក្សាប្រចាំខែ');
  final subtotalCtrl = TextEditingController(text: '120');
  final discountCtrl = TextEditingController(text: '0');
  final issueCtrl = TextEditingController(text: _todayIso());
  final dueCtrl = TextEditingController(text: _daysFromNowIso(15));
  var currency = 'USD';
  var saving = false;
  String? errorText;

  final ok = await showDialog<bool>(
    context: context,
    barrierDismissible: false,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setState) => _AdminFormDialog(
        title: 'ចេញវិក្កយបត្រថ្លៃសិក្សា',
        saving: saving,
        errorText: errorText,
        saveLabel: bulkMode ? 'ចេញវិក្កយបត្រទាំងថ្នាក់' : 'ចេញវិក្កយបត្រ',
        onSave: () async {
          final sub = double.tryParse(subtotalCtrl.text.trim()) ?? -1;
          final disc = double.tryParse(discountCtrl.text.trim()) ?? 0;
          if (titleCtrl.text.trim().isEmpty || sub < 0) {
            setState(() => errorText = 'សូមបញ្ចូលចំណងជើង និងទឹកប្រាក់ត្រឹមត្រូវ');
            return;
          }
          setState(() {
            saving = true;
            errorText = null;
          });
          try {
            if (bulkMode) {
              if (classId == null) {
                setState(() {
                  saving = false;
                  errorText = 'សូមជ្រើសរើសថ្នាក់រៀន';
                });
                return;
              }
              await api.bulkCreateInvoices(
                classId: classId!,
                academicYearId: yearId,
                title: titleCtrl.text.trim(),
                subtotal: sub,
                discount: disc,
                currency: currency,
                issueDate: issueCtrl.text.trim(),
                dueDate: dueCtrl.text.trim(),
              );
            } else {
              if (studentId == null) {
                setState(() {
                  saving = false;
                  errorText = 'សូមជ្រើសរើសសិស្ស';
                });
                return;
              }
              await api.createInvoice(
                studentId: studentId!,
                academicYearId: yearId,
                title: titleCtrl.text.trim(),
                subtotal: sub,
                discount: disc,
                currency: currency,
                issueDate: issueCtrl.text.trim(),
                dueDate: dueCtrl.text.trim(),
              );
            }
            if (ctx.mounted) Navigator.of(ctx).pop(true);
          } catch (e) {
            setState(() {
              saving = false;
              errorText = formatApiError(e);
            });
          }
        },
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            SegmentedButton<bool>(
              segments: const [
                ButtonSegment(value: false, label: Text('សិស្សម្នាក់')),
                ButtonSegment(value: true, label: Text('ទាំងថ្នាក់ (Bulk)')),
              ],
              selected: {bulkMode},
              onSelectionChanged: (s) => setState(() => bulkMode = s.first),
            ),
            const SizedBox(height: 12),
            if (!bulkMode && students.isNotEmpty)
              DropdownButtonFormField<int>(
                initialValue: studentId,
                decoration: const InputDecoration(labelText: 'ជ្រើសរើសសិស្ស'),
                items: students
                    .map(
                      (s) => DropdownMenuItem(
                        value: s.id,
                        child: Text('${s.displayName} (${s.studentCode})'),
                      ),
                    )
                    .toList(),
                onChanged: (v) => setState(() => studentId = v),
              ),
            if (bulkMode && classes.isNotEmpty)
              DropdownButtonFormField<int>(
                initialValue: classId,
                decoration: const InputDecoration(labelText: 'ជ្រើសរើសថ្នាក់រៀន'),
                items: classes
                    .map(
                      (c) => DropdownMenuItem(
                        value: c.id,
                        child: Text('${c.code} — ${c.name}'),
                      ),
                    )
                    .toList(),
                onChanged: (v) => setState(() => classId = v),
              ),
            const SizedBox(height: 12),
            TextField(
              controller: titleCtrl,
              decoration: const InputDecoration(labelText: 'ចំណងជើងវិក្កយបត្រ'),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: subtotalCtrl,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(labelText: 'ទឹកប្រាក់សរុប'),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: TextField(
                    controller: discountCtrl,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(labelText: 'បញ្ចុះតម្លៃ'),
                  ),
                ),
                const SizedBox(width: 8),
                SizedBox(
                  width: 96,
                  child: DropdownButtonFormField<String>(
                    initialValue: currency,
                    decoration: const InputDecoration(labelText: 'រូបិយប័ណ្ណ'),
                    items: const [
                      DropdownMenuItem(value: 'USD', child: Text('USD')),
                      DropdownMenuItem(value: 'KHR', child: Text('KHR')),
                    ],
                    onChanged: (v) {
                      if (v != null) setState(() => currency = v);
                    },
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: issueCtrl,
                    decoration: const InputDecoration(
                      labelText: 'ថ្ងៃចេញ (YYYY-MM-DD)',
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: dueCtrl,
                    decoration: const InputDecoration(
                      labelText: 'ថ្ងៃផុតកំណត់ (YYYY-MM-DD)',
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    ),
  );
  return ok == true;
}

// =============================================================================
// 11. Invoice Detail + Record Payment + Void Payment Dialog
// =============================================================================
Future<bool> showInvoicePaymentDialog(
  BuildContext context, {
  required int invoiceId,
}) async {
  final api = context.read<SmsApiService>();
  InvoiceModel invoice;
  try {
    invoice = await api.fetchInvoiceDetail(invoiceId);
  } catch (e) {
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(formatApiError(e))),
      );
    }
    return false;
  }
  if (!context.mounted) return false;

  final amountCtrl = TextEditingController(
    text: invoice.remainingAmount > 0
        ? invoice.remainingAmount.toStringAsFixed(2)
        : '',
  );
  final refCtrl = TextEditingController();
  var method = PaymentMethod.cash;
  var saving = false;
  var changed = false;
  String? errorText;

  await showDialog<void>(
    context: context,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setState) {
        final canPay =
            invoice.remainingAmount > 0 &&
            invoice.status != InvoiceStatus.cancelled &&
            invoice.status != InvoiceStatus.paid;
        final canCancel =
            invoice.status != InvoiceStatus.cancelled &&
            invoice.status != InvoiceStatus.paid &&
            invoice.paidAmount <= 0;

        return AlertDialog(
          title: Text(
            'វិក្កយបត្រ ${invoice.invoiceNumber}',
            style: const TextStyle(fontWeight: FontWeight.w700),
          ),
          content: SizedBox(
            width: 500,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    '${invoice.title} • ${invoice.studentName ?? ''}',
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    'សរុប ${invoice.currency.format(invoice.totalAmount)} • បានបង់ ${invoice.currency.format(invoice.paidAmount)} • នៅខ្វះ ${invoice.currency.format(invoice.remainingAmount)}',
                    style: const TextStyle(
                      fontSize: 13,
                      color: AppTheme.textSecondary,
                    ),
                  ),
                  if (errorText != null) ...[
                    const SizedBox(height: 10),
                    Text(
                      errorText!,
                      style: const TextStyle(
                        color: Color(0xFFBE123C),
                        fontSize: 12.5,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                  if (canPay) ...[
                    const Divider(height: 24),
                    const Text(
                      'កត់ត្រាការបង់ប្រាក់ថ្មី',
                      style: TextStyle(fontWeight: FontWeight.w700),
                    ),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: amountCtrl,
                            keyboardType: TextInputType.number,
                            decoration: const InputDecoration(
                              labelText: 'ទឹកប្រាក់បង់',
                            ),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: DropdownButtonFormField<PaymentMethod>(
                            initialValue: method,
                            decoration: const InputDecoration(
                              labelText: 'វិធីបង់ប្រាក់',
                            ),
                            items: const [
                              PaymentMethod.cash,
                              PaymentMethod.khqr,
                              PaymentMethod.bankTransfer,
                              PaymentMethod.card,
                            ]
                                .map(
                                  (m) => DropdownMenuItem(
                                    value: m,
                                    child: Text(m.labelKm),
                                  ),
                                )
                                .toList(),
                            onChanged: (v) {
                              if (v != null) setState(() => method = v);
                            },
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    TextField(
                      controller: refCtrl,
                      decoration: const InputDecoration(
                        labelText: 'លេខយោងប្រតិបត្តិការ (ស្រេចចិត្ត)',
                      ),
                    ),
                    const SizedBox(height: 12),
                    FilledButton.icon(
                      onPressed: saving
                          ? null
                          : () async {
                              final amt =
                                  double.tryParse(amountCtrl.text.trim()) ?? 0;
                              if (amt <= 0) {
                                setState(
                                  () => errorText = 'សូមបញ្ចូលទឹកប្រាក់ > 0',
                                );
                                return;
                              }
                              setState(() {
                                saving = true;
                                errorText = null;
                              });
                              try {
                                await api.recordPayment(
                                  invoiceId: invoice.id,
                                  amount: amt,
                                  method: method,
                                  referenceNo: refCtrl.text.trim(),
                                );
                                invoice = await api.fetchInvoiceDetail(
                                  invoice.id,
                                );
                                changed = true;
                                amountCtrl.text = invoice.remainingAmount > 0
                                    ? invoice.remainingAmount.toStringAsFixed(2)
                                    : '';
                                refCtrl.clear();
                                setState(() => saving = false);
                              } catch (e) {
                                setState(() {
                                  saving = false;
                                  errorText = formatApiError(e);
                                });
                              }
                            },
                      icon: const Icon(Icons.payments_outlined),
                      label: const Text('កត់ត្រាការបង់ប្រាក់'),
                    ),
                  ],
                  if (invoice.payments.isNotEmpty) ...[
                    const Divider(height: 24),
                    const Text(
                      'ប្រវត្តិការបង់ប្រាក់',
                      style: TextStyle(fontWeight: FontWeight.w700),
                    ),
                    const SizedBox(height: 8),
                    ...invoice.payments.map(
                      (p) => ListTile(
                        dense: true,
                        contentPadding: EdgeInsets.zero,
                        title: Text(
                          '${p.receiptNumber} • ${p.currency.format(p.amount)}',
                          style: const TextStyle(fontWeight: FontWeight.w600),
                        ),
                        subtitle: Text(
                          '${p.method.labelKm} • ${p.status.labelKm}${p.voidReason != null ? ' (${p.voidReason})' : ''}',
                        ),
                        trailing: p.status == PaymentStatus.completed
                            ? TextButton(
                                onPressed: saving
                                    ? null
                                    : () async {
                                        final reasonCtrl =
                                            TextEditingController(
                                              text: 'កត់ត្រាខុសចំនួន',
                                            );
                                        final confirm = await showDialog<bool>(
                                          context: ctx,
                                          builder: (c2) => AlertDialog(
                                            title: const Text('មោឃៈការបង់ប្រាក់'),
                                            content: TextField(
                                              controller: reasonCtrl,
                                              decoration: const InputDecoration(
                                                labelText: 'មូលហេតុមោឃៈ',
                                              ),
                                            ),
                                            actions: [
                                              TextButton(
                                                onPressed: () =>
                                                    Navigator.of(c2).pop(false),
                                                child: const Text('បោះបង់'),
                                              ),
                                              FilledButton(
                                                style: FilledButton.styleFrom(
                                                  backgroundColor:
                                                      const Color(0xFFBE123C),
                                                ),
                                                onPressed: () =>
                                                    Navigator.of(c2).pop(true),
                                                child: const Text('មោឃៈ'),
                                              ),
                                            ],
                                          ),
                                        );
                                        if (confirm != true) return;
                                        setState(() {
                                          saving = true;
                                          errorText = null;
                                        });
                                        try {
                                          await api.voidPayment(
                                            paymentId: p.id,
                                            voidReason: reasonCtrl.text.trim(),
                                          );
                                          invoice = await api.fetchInvoiceDetail(
                                            invoice.id,
                                          );
                                          changed = true;
                                          setState(() => saving = false);
                                        } catch (e) {
                                          setState(() {
                                            saving = false;
                                            errorText = formatApiError(e);
                                          });
                                        }
                                      },
                                child: const Text(
                                  'មោឃៈ',
                                  style: TextStyle(color: Color(0xFFBE123C)),
                                ),
                              )
                            : null,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ),
          actions: [
            if (canCancel)
              TextButton.icon(
                key: const Key('admin_cancel_invoice_button'),
                style: TextButton.styleFrom(
                  foregroundColor: const Color(0xFFBE123C),
                ),
                onPressed: saving
                    ? null
                    : () async {
                        final confirm = await showConfirmDeleteDialog(
                          ctx,
                          title: 'បោះបង់វិក្កយបត្រ',
                          message:
                              'តើអ្នកពិតជាចង់បោះបង់វិក្កយបត្រ ${invoice.invoiceNumber} មែនទេ?',
                        );
                        if (!confirm) return;
                        setState(() {
                          saving = true;
                          errorText = null;
                        });
                        try {
                          invoice = await api.cancelInvoice(invoice.id);
                          changed = true;
                          setState(() => saving = false);
                        } catch (e) {
                          setState(() {
                            saving = false;
                            errorText = formatApiError(e);
                          });
                        }
                      },
                icon: const Icon(Icons.cancel_outlined, size: 18),
                label: const Text('បោះបង់វិក្កយបត្រ'),
              ),
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(),
              child: const Text('បិទ'),
            ),
          ],
        );
      },
    ),
  );
  return changed;
}

// =============================================================================
// 12. Broadcast Notification Dialog
// =============================================================================
Future<bool> showBroadcastNotificationDialog(BuildContext context) async {
  final api = context.read<SmsApiService>();
  List<SchoolClassModel> classes = const [];
  try {
    classes = await api.fetchClasses();
  } catch (_) {}
  if (!context.mounted) return false;

  String targetType = 'ROLE';
  final selectedRoles = <String>{'STUDENT', 'PARENT'};
  int? selectedClassId = classes.isNotEmpty ? classes.first.id : null;
  final userIdCtrl = TextEditingController();
  final titleCtrl = TextEditingController();
  final bodyCtrl = TextEditingController();
  var includeParents = true;
  var saving = false;
  String? errorText;

  final ok = await showDialog<bool>(
    context: context,
    barrierDismissible: false,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setState) => _AdminFormDialog(
        title: 'ផ្ញើសារជូនដំណឹង (Broadcast)',
        saving: saving,
        errorText: errorText,
        saveLabel: 'ផ្ញើសារឥឡូវនេះ',
        onSave: () async {
          if (titleCtrl.text.trim().isEmpty || bodyCtrl.text.trim().isEmpty) {
            setState(() => errorText = 'សូមបញ្ចូលចំណងជើង និងខ្លឹមសារសារ');
            return;
          }
          List<dynamic> targetIds;
          if (targetType == 'ROLE') {
            if (selectedRoles.isEmpty) {
              setState(() => errorText = 'សូមជ្រើសរើសក្រុមគោលដៅយ៉ាងតិច ១');
              return;
            }
            targetIds = selectedRoles.toList();
          } else if (targetType == 'CLASS') {
            if (selectedClassId == null) {
              setState(() => errorText = 'សូមជ្រើសរើសថ្នាក់រៀន');
              return;
            }
            targetIds = [selectedClassId!];
          } else {
            final uid = int.tryParse(userIdCtrl.text.trim());
            if (uid == null) {
              setState(() => errorText = 'សូមបញ្ចូល User ID ត្រឹមត្រូវ');
              return;
            }
            targetIds = [uid];
          }

          setState(() {
            saving = true;
            errorText = null;
          });
          try {
            await api.broadcastNotification(
              targetType: targetType,
              targetIds: targetIds,
              includeParents: includeParents,
              title: titleCtrl.text.trim(),
              body: bodyCtrl.text.trim(),
            );
            if (ctx.mounted) Navigator.of(ctx).pop(true);
          } catch (e) {
            setState(() {
              saving = false;
              errorText = formatApiError(e);
            });
          }
        },
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            DropdownButtonFormField<String>(
              initialValue: targetType,
              decoration: const InputDecoration(labelText: 'គោលដៅផ្ញើសារ'),
              items: const [
                DropdownMenuItem(value: 'ROLE', child: Text('តាមតួនាទី (Role / All)')),
                DropdownMenuItem(value: 'CLASS', child: Text('តាមថ្នាក់រៀន (Class)')),
                DropdownMenuItem(value: 'USER', child: Text('អ្នកប្រើជាក់លាក់ (User ID)')),
              ],
              onChanged: (v) {
                if (v != null) setState(() => targetType = v);
              },
            ),
            const SizedBox(height: 12),
            if (targetType == 'ROLE')
              Wrap(
                spacing: 8,
                runSpacing: 6,
                children: const [
                  ('STUDENT', 'សិស្ស'),
                  ('PARENT', 'អាណាព្យាបាល'),
                  ('TEACHER', 'គ្រូបង្រៀន'),
                  ('ADMIN', 'អ្នកគ្រប់គ្រង'),
                ].map((pair) {
                  final selected = selectedRoles.contains(pair.$1);
                  return FilterChip(
                    label: Text(pair.$2),
                    selected: selected,
                    onSelected: (v) {
                      setState(() {
                        if (v) {
                          selectedRoles.add(pair.$1);
                        } else {
                          selectedRoles.remove(pair.$1);
                        }
                      });
                    },
                  );
                }).toList(),
              ),
            if (targetType == 'CLASS') ...[
              DropdownButtonFormField<int>(
                initialValue: selectedClassId,
                decoration: const InputDecoration(labelText: 'ជ្រើសរើសថ្នាក់រៀន'),
                items: classes
                    .map(
                      (c) => DropdownMenuItem(
                        value: c.id,
                        child: Text('${c.code} — ${c.name}'),
                      ),
                    )
                    .toList(),
                onChanged: (v) => setState(() => selectedClassId = v),
              ),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text('ផ្ញើទៅអាណាព្យាបាលផងដែរ'),
                value: includeParents,
                onChanged: (v) => setState(() => includeParents = v),
              ),
            ],
            if (targetType == 'USER')
              TextField(
                controller: userIdCtrl,
                keyboardType: TextInputType.number,
                decoration: const InputDecoration(labelText: 'User ID'),
              ),
            const SizedBox(height: 12),
            TextField(
              controller: titleCtrl,
              decoration: const InputDecoration(labelText: 'ចំណងជើងសារជូនដំណឹង'),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: bodyCtrl,
              maxLines: 3,
              decoration: const InputDecoration(labelText: 'ខ្លឹមសារសារជូនដំណឹង'),
            ),
          ],
        ),
      ),
    ),
  );
  return ok == true;
}
