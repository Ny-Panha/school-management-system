class ExamSessionModel {
  const ExamSessionModel({
    required this.id,
    required this.title,
    required this.examDate,
    required this.startTime,
    required this.endTime,
    this.academicYearId,
    this.classId,
    this.subjectId,
    this.term,
    this.room,
    this.classCode,
    this.className,
    this.subjectName,
    this.termLabelKm,
    this.status,
    this.statusLabelKm,
    this.maxScore = 100,
  });

  final int id;
  final String title;
  final String examDate;
  final String startTime;
  final String endTime;
  final int? academicYearId;
  final int? classId;
  final int? subjectId;
  final String? term;
  final String? room;
  final String? classCode;
  final String? className;
  final String? subjectName;
  final String? termLabelKm;
  final String? status;
  final String? statusLabelKm;
  final double maxScore;

  factory ExamSessionModel.fromJson(Map<String, dynamic> json) {
    final cls = json['class'] as Map<String, dynamic>?;
    final subj = json['subject'] as Map<String, dynamic>?;
    return ExamSessionModel(
      id: (json['id'] as num).toInt(),
      title: (json['title'] ?? '') as String,
      examDate: (json['examDate'] ?? '') as String,
      startTime: (json['startTime'] ?? '') as String,
      endTime: (json['endTime'] ?? '') as String,
      academicYearId: (json['academicYearId'] as num?)?.toInt(),
      classId: (json['classId'] as num?)?.toInt(),
      subjectId: (json['subjectId'] as num?)?.toInt(),
      term: json['term'] as String?,
      room: json['room'] as String?,
      classCode: cls?['code'] as String?,
      className: cls?['name'] as String?,
      subjectName:
          (subj?['khmerName'] as String?) ?? (subj?['name'] as String?),
      termLabelKm: json['termLabelKm'] as String?,
      status: json['status'] as String?,
      statusLabelKm: json['statusLabelKm'] as String?,
      maxScore: (json['maxScore'] as num?)?.toDouble() ?? 100.0,
    );
  }
}

class SubmissionModel {
  const SubmissionModel({
    required this.id,
    required this.status,
    this.statusLabelKm,
    this.content,
    this.score,
    this.feedback,
    this.submittedAt,
  });

  final int id;
  final String status;
  final String? statusLabelKm;
  final String? content;
  final double? score;
  final String? feedback;
  final String? submittedAt;

  factory SubmissionModel.fromJson(Map<String, dynamic> json) {
    return SubmissionModel(
      id: (json['id'] as num).toInt(),
      status: (json['status'] ?? 'SUBMITTED') as String,
      statusLabelKm: json['statusLabelKm'] as String?,
      content: json['content'] as String?,
      score: (json['score'] as num?)?.toDouble(),
      feedback: json['feedback'] as String?,
      submittedAt: json['submittedAt'] as String?,
    );
  }
}

class AssignmentModel {
  const AssignmentModel({
    required this.id,
    required this.title,
    this.description,
    this.dueAt,
    this.maxScore = 100,
    required this.status,
    this.statusLabelKm,
    this.classCode,
    this.subjectName,
    this.teacherName,
    this.mySubmission,
  });

  final int id;
  final String title;
  final String? description;
  final String? dueAt;
  final double maxScore;
  final String status;
  final String? statusLabelKm;
  final String? classCode;
  final String? subjectName;
  final String? teacherName;
  final SubmissionModel? mySubmission;

  bool get isSubmitted => mySubmission != null;

  factory AssignmentModel.fromJson(Map<String, dynamic> json) {
    final cls = json['class'] as Map<String, dynamic>?;
    final subj = json['subject'] as Map<String, dynamic>?;
    final teacher = json['teacher'] as Map<String, dynamic>?;
    final sub = json['mySubmission'] as Map<String, dynamic>?;

    return AssignmentModel(
      id: (json['id'] as num).toInt(),
      title: (json['title'] ?? '') as String,
      description: json['description'] as String?,
      dueAt: json['dueAt'] as String?,
      maxScore: (json['maxScore'] as num?)?.toDouble() ?? 100.0,
      status: (json['status'] ?? 'PUBLISHED') as String,
      statusLabelKm: json['statusLabelKm'] as String?,
      classCode: cls?['code'] as String?,
      subjectName:
          (subj?['khmerName'] as String?) ?? (subj?['name'] as String?),
      teacherName:
          (teacher?['khmerName'] as String?) ??
          (teacher?['fullName'] as String?),
      mySubmission: sub != null ? SubmissionModel.fromJson(sub) : null,
    );
  }
}
