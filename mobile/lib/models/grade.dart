import '../core/khmer_enums.dart';

class TranscriptAssessment {
  const TranscriptAssessment({
    required this.id,
    required this.termCode,
    required this.assessmentType,
    required this.score,
    required this.maxScore,
    required this.weight,
    this.assessmentLabel,
    this.letterGrade,
  });

  final int id;
  final TermCode termCode;
  final AssessmentType assessmentType;
  final String? assessmentLabel;
  final double score;
  final double maxScore;
  final double weight;
  final String? letterGrade;

  factory TranscriptAssessment.fromJson(Map<String, dynamic> json) {
    return TranscriptAssessment(
      id: (json['id'] as num).toInt(),
      termCode: TermCode.fromCode(json['termCode'] as String?),
      assessmentType: AssessmentType.fromCode(json['assessmentType'] as String?),
      assessmentLabel: json['assessmentLabel'] as String?,
      score: (json['score'] as num?)?.toDouble() ?? 0,
      maxScore: (json['maxScore'] as num?)?.toDouble() ?? 100,
      weight: (json['weight'] as num?)?.toDouble() ?? 100,
      letterGrade: json['letterGrade'] as String?,
    );
  }
}

class TranscriptSubject {
  const TranscriptSubject({
    required this.subjectId,
    required this.code,
    required this.name,
    required this.credits,
    required this.weightedAverage,
    required this.letterGrade,
    required this.gpaPoint,
    required this.labelKm,
    required this.passed,
    this.khmerName,
    this.assessments = const [],
  });

  final int subjectId;
  final String code;
  final String name;
  final String? khmerName;
  final double credits;
  final double weightedAverage;
  final String letterGrade;
  final double gpaPoint;
  final String labelKm;
  final bool passed;
  final List<TranscriptAssessment> assessments;

  String get displayName {
    final km = khmerName?.trim();
    if (km != null && km.isNotEmpty) return km;
    return name;
  }

  factory TranscriptSubject.fromJson(Map<String, dynamic> json) {
    final rawAssessments = json['assessments'];
    return TranscriptSubject(
      subjectId: (json['subjectId'] as num).toInt(),
      code: (json['code'] ?? '') as String,
      name: (json['name'] ?? '') as String,
      khmerName: json['khmerName'] as String?,
      credits: (json['credits'] as num?)?.toDouble() ?? 1,
      weightedAverage: (json['weightedAverage'] as num?)?.toDouble() ?? 0,
      letterGrade: (json['letterGrade'] ?? 'F') as String,
      gpaPoint: (json['gpaPoint'] as num?)?.toDouble() ?? 0,
      labelKm: (json['labelKm'] ?? '') as String,
      passed: json['passed'] == true,
      assessments: rawAssessments is List
          ? rawAssessments
                .whereType<Map<String, dynamic>>()
                .map(TranscriptAssessment.fromJson)
                .toList()
          : const [],
    );
  }
}

class TranscriptModel {
  const TranscriptModel({
    required this.studentId,
    required this.academicYearId,
    required this.subjects,
    required this.overallWeightedAverage,
    required this.gpa,
    required this.letterGrade,
    required this.labelKm,
    required this.passed,
    this.academicYearName,
    this.termCode,
    this.className,
  });

  final int studentId;
  final int academicYearId;
  final String? academicYearName;
  final String? termCode;
  final String? className;
  final List<TranscriptSubject> subjects;
  final double overallWeightedAverage;
  final double gpa;
  final String letterGrade;
  final String labelKm;
  final bool passed;

  factory TranscriptModel.fromJson(Map<String, dynamic> json) {
    final cls = json['class'] as Map<String, dynamic>?;
    final rawSubjects = json['subjects'];

    return TranscriptModel(
      studentId: (json['studentId'] as num).toInt(),
      academicYearId: (json['academicYearId'] as num?)?.toInt() ?? 0,
      academicYearName: json['academicYearName'] as String?,
      termCode: json['termCode'] as String?,
      className: cls?['name'] as String?,
      subjects: rawSubjects is List
          ? rawSubjects
                .whereType<Map<String, dynamic>>()
                .map(TranscriptSubject.fromJson)
                .toList()
          : const [],
      overallWeightedAverage:
          (json['overallWeightedAverage'] as num?)?.toDouble() ?? 0,
      gpa: (json['gpa'] as num?)?.toDouble() ?? 0,
      letterGrade: (json['letterGrade'] ?? 'F') as String,
      labelKm: (json['labelKm'] ?? '') as String,
      passed: json['passed'] == true,
    );
  }
}
