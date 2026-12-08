import '../core/khmer_enums.dart';

class SchoolClassModel {
  const SchoolClassModel({
    required this.id,
    required this.code,
    required this.name,
    this.academicYearId,
    this.homeroomTeacherId,
    this.gradeLevel,
    this.section,
    this.room,
    this.capacity,
    this.activeEnrollmentsCount,
    this.academicYearName,
    this.homeroomTeacherName,
  });

  final int id;
  final String code;
  final String name;
  final int? academicYearId;
  final int? homeroomTeacherId;
  final String? gradeLevel;
  final String? section;
  final String? room;
  final int? capacity;
  final int? activeEnrollmentsCount;
  final String? academicYearName;
  final String? homeroomTeacherName;

  factory SchoolClassModel.fromJson(Map<String, dynamic> json) {
    final year = json['academicYear'] as Map<String, dynamic>?;
    final teacher = json['homeroomTeacher'] as Map<String, dynamic>?;
    final teacherKm = (teacher?['khmerName'] as String?)?.trim();
    final teacherFull = (teacher?['fullName'] as String?)?.trim() ??
        '${teacher?['firstName'] ?? ''} ${teacher?['lastName'] ?? ''}'.trim();
    return SchoolClassModel(
      id: (json['id'] as num).toInt(),
      code: (json['code'] ?? '') as String,
      name: (json['name'] ?? '') as String,
      academicYearId: (json['academicYearId'] as num?)?.toInt(),
      homeroomTeacherId: (json['homeroomTeacherId'] as num?)?.toInt(),
      gradeLevel: json['gradeLevel'] as String?,
      section: json['section'] as String?,
      room: json['room'] as String?,
      capacity: (json['capacity'] as num?)?.toInt(),
      activeEnrollmentsCount: (json['activeEnrollmentsCount'] as num?)?.toInt(),
      academicYearName: year?['name'] as String?,
      homeroomTeacherName: (teacherKm != null && teacherKm.isNotEmpty)
          ? teacherKm
          : (teacherFull.isNotEmpty ? teacherFull : null),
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
