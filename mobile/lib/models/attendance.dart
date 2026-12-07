import '../core/khmer_enums.dart';

class AttendanceModel {
  const AttendanceModel({
    required this.id,
    required this.enrollmentId,
    required this.attendanceDate,
    required this.status,
    this.scheduleId,
    this.note,
    this.studentName,
    this.studentCode,
    this.className,
    this.subjectName,
    this.markerName,
  });

  final int id;
  final int enrollmentId;
  final int? scheduleId;
  final String attendanceDate;
  final AttendanceStatus status;
  final String? note;
  final String? studentName;
  final String? studentCode;
  final String? className;
  final String? subjectName;
  final String? markerName;

  factory AttendanceModel.fromJson(Map<String, dynamic> json) {
    final enrollment = json['enrollment'] as Map<String, dynamic>?;
    final student = enrollment?['student'] as Map<String, dynamic>?;
    final cls = enrollment?['class'] as Map<String, dynamic>?;
    final schedule = json['schedule'] as Map<String, dynamic>?;
    final marker = json['marker'] as Map<String, dynamic>?;

    final kmName = (student?['khmerName'] as String?)?.trim();
    final enName =
        '${student?['firstName'] ?? ''} ${student?['lastName'] ?? ''}'.trim();

    return AttendanceModel(
      id: (json['id'] as num).toInt(),
      enrollmentId: (json['enrollmentId'] as num).toInt(),
      scheduleId: (json['scheduleId'] as num?)?.toInt(),
      attendanceDate: (json['attendanceDate'] ?? '') as String,
      status: AttendanceStatus.fromCode(json['status'] as String?),
      note: json['note'] as String?,
      studentName: (kmName != null && kmName.isNotEmpty) ? kmName : enName,
      studentCode: student?['studentCode'] as String?,
      className: cls?['name'] as String?,
      subjectName: schedule?['subjectName'] as String?,
      markerName: marker?['fullName'] as String?,
    );
  }
}

class AttendanceSummaryModel {
  const AttendanceSummaryModel({
    required this.studentId,
    required this.total,
    required this.present,
    required this.absent,
    required this.late,
    required this.excused,
    required this.ratePercent,
  });

  final int studentId;
  final int total;
  final int present;
  final int absent;
  final int late;
  final int excused;
  final double ratePercent;

  factory AttendanceSummaryModel.fromJson(Map<String, dynamic> json) {
    return AttendanceSummaryModel(
      studentId: (json['studentId'] as num).toInt(),
      total: (json['total'] as num?)?.toInt() ?? 0,
      present: (json['present'] as num?)?.toInt() ?? 0,
      absent: (json['absent'] as num?)?.toInt() ?? 0,
      late: (json['late'] as num?)?.toInt() ?? 0,
      excused: (json['excused'] as num?)?.toInt() ?? 0,
      ratePercent: (json['ratePercent'] as num?)?.toDouble() ?? 100.0,
    );
  }
}

class AttendanceRosterRow {
  AttendanceRosterRow({
    required this.enrollmentId,
    required this.studentId,
    required this.studentCode,
    required this.studentName,
    this.rollNumber,
    this.attendanceId,
    this.status,
    this.note,
  });

  final int enrollmentId;
  final int studentId;
  final String studentCode;
  final String studentName;
  final String? rollNumber;
  final int? attendanceId;
  AttendanceStatus? status;
  String? note;

  factory AttendanceRosterRow.fromJson(Map<String, dynamic> json) {
    final student = json['student'] as Map<String, dynamic>?;
    final kmName = (student?['khmerName'] as String?)?.trim();
    final enName =
        '${student?['firstName'] ?? ''} ${student?['lastName'] ?? ''}'.trim();

    return AttendanceRosterRow(
      enrollmentId: (json['enrollmentId'] as num).toInt(),
      rollNumber: json['rollNumber'] as String?,
      studentId: (student?['id'] as num?)?.toInt() ?? 0,
      studentCode: (student?['studentCode'] ?? '') as String,
      studentName: (kmName != null && kmName.isNotEmpty) ? kmName : enName,
      attendanceId: (json['attendanceId'] as num?)?.toInt(),
      status: AttendanceStatus.tryFromCode(json['status'] as String?),
      note: json['note'] as String?,
    );
  }
}
