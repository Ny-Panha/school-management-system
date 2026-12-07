import '../core/khmer_enums.dart';

class SchoolClassModel {
  const SchoolClassModel({
    required this.id,
    required this.code,
    required this.name,
    this.gradeLevel,
    this.room,
    this.academicYearName,
  });

  final int id;
  final String code;
  final String name;
  final String? gradeLevel;
  final String? room;
  final String? academicYearName;

  factory SchoolClassModel.fromJson(Map<String, dynamic> json) {
    final year = json['academicYear'] as Map<String, dynamic>?;
    return SchoolClassModel(
      id: (json['id'] as num).toInt(),
      code: (json['code'] ?? '') as String,
      name: (json['name'] ?? '') as String,
      gradeLevel: json['gradeLevel'] as String?,
      room: json['room'] as String?,
      academicYearName: year?['name'] as String?,
    );
  }
}

class ScheduleModel {
  const ScheduleModel({
    required this.id,
    required this.classId,
    required this.subjectId,
    required this.teacherId,
    required this.dayOfWeek,
    required this.startTime,
    required this.endTime,
    required this.subjectName,
    required this.className,
    required this.teacherName,
    this.room,
    this.subjectCode,
    this.classCode,
  });

  final int id;
  final int classId;
  final int subjectId;
  final int teacherId;
  final int dayOfWeek;
  final String startTime;
  final String endTime;
  final String? room;
  final String subjectName;
  final String? subjectCode;
  final String className;
  final String? classCode;
  final String teacherName;

  String get dayLabelKm => dayOfWeekLabelKm(dayOfWeek);

  factory ScheduleModel.fromJson(Map<String, dynamic> json) {
    final cls = json['class'] as Map<String, dynamic>?;
    final subj = json['subject'] as Map<String, dynamic>?;
    final teacher = json['teacher'] as Map<String, dynamic>?;

    final subjectKm = (subj?['khmerName'] as String?)?.trim();
    final subjectEn = (subj?['name'] as String?)?.trim() ?? '';
    final teacherKm = (teacher?['khmerName'] as String?)?.trim();
    final teacherFull = (teacher?['fullName'] as String?)?.trim() ??
        '${teacher?['firstName'] ?? ''} ${teacher?['lastName'] ?? ''}'.trim();

    return ScheduleModel(
      id: (json['id'] as num).toInt(),
      classId: (json['classId'] as num).toInt(),
      subjectId: (json['subjectId'] as num).toInt(),
      teacherId: (json['teacherId'] as num).toInt(),
      dayOfWeek: (json['dayOfWeek'] as num).toInt(),
      startTime: (json['startTime'] ?? '') as String,
      endTime: (json['endTime'] ?? '') as String,
      room: json['room'] as String?,
      subjectName: (subjectKm != null && subjectKm.isNotEmpty)
          ? subjectKm
          : subjectEn,
      subjectCode: subj?['code'] as String?,
      className: (cls?['name'] ?? cls?['code'] ?? '') as String,
      classCode: cls?['code'] as String?,
      teacherName: (teacherKm != null && teacherKm.isNotEmpty)
          ? teacherKm
          : teacherFull,
    );
  }
}
