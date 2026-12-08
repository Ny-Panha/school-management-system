class AcademicYearModel {
  const AcademicYearModel({
    required this.id,
    required this.name,
    required this.startDate,
    required this.endDate,
    required this.isCurrent,
    this.classesCount,
    this.enrollmentsCount,
  });

  final int id;
  final String name;
  final String startDate;
  final String endDate;
  final bool isCurrent;
  final int? classesCount;
  final int? enrollmentsCount;

  factory AcademicYearModel.fromJson(Map<String, dynamic> json) {
    return AcademicYearModel(
      id: (json['id'] as num).toInt(),
      name: (json['name'] ?? '') as String,
      startDate: (json['startDate'] ?? '') as String,
      endDate: (json['endDate'] ?? '') as String,
      isCurrent: json['isCurrent'] == true,
      classesCount: (json['classesCount'] as num?)?.toInt(),
      enrollmentsCount: (json['enrollmentsCount'] as num?)?.toInt(),
    );
  }
}

class SubjectModel {
  const SubjectModel({
    required this.id,
    required this.code,
    required this.name,
    this.khmerName,
    required this.credits,
    required this.maxScore,
    required this.passScore,
    this.description,
  });

  final int id;
  final String code;
  final String name;
  final String? khmerName;
  final double credits;
  final double maxScore;
  final double passScore;
  final String? description;

  String get displayName =>
      (khmerName != null && khmerName!.trim().isNotEmpty) ? khmerName! : name;

  factory SubjectModel.fromJson(Map<String, dynamic> json) {
    return SubjectModel(
      id: (json['id'] as num).toInt(),
      code: (json['code'] ?? '') as String,
      name: (json['name'] ?? '') as String,
      khmerName: json['khmerName'] as String?,
      credits: (json['credits'] as num?)?.toDouble() ?? 1.0,
      maxScore: (json['maxScore'] as num?)?.toDouble() ?? 100.0,
      passScore: (json['passScore'] as num?)?.toDouble() ?? 50.0,
      description: json['description'] as String?,
    );
  }
}

class LinkedParentItem {
  const LinkedParentItem({
    required this.id,
    required this.firstName,
    required this.lastName,
    this.khmerName,
    this.phone,
    required this.relationship,
    this.relationshipLabelKm,
    this.isPrimary = false,
  });

  final int id;
  final String firstName;
  final String lastName;
  final String? khmerName;
  final String? phone;
  final String relationship;
  final String? relationshipLabelKm;
  final bool isPrimary;

  String get displayName {
    if (khmerName != null && khmerName!.trim().isNotEmpty) return khmerName!;
    return '$firstName $lastName'.trim();
  }

  factory LinkedParentItem.fromJson(Map<String, dynamic> json) {
    return LinkedParentItem(
      id: (json['id'] as num).toInt(),
      firstName: (json['firstName'] ?? '') as String,
      lastName: (json['lastName'] ?? '') as String,
      khmerName: json['khmerName'] as String?,
      phone: json['phone'] as String?,
      relationship: (json['relationship'] ?? 'GUARDIAN') as String,
      relationshipLabelKm: json['relationshipLabelKm'] as String?,
      isPrimary: json['isPrimary'] == true,
    );
  }
}

class StudentRecordModel {
  const StudentRecordModel({
    required this.id,
    required this.userId,
    required this.studentCode,
    required this.firstName,
    required this.lastName,
    this.khmerName,
    required this.gender,
    this.genderLabelKm,
    this.dateOfBirth,
    this.admissionDate,
    this.address,
    this.emergencyPhone,
    this.username,
    this.email,
    this.phone,
    this.status,
    this.parents = const [],
  });

  final int id;
  final int userId;
  final String studentCode;
  final String firstName;
  final String lastName;
  final String? khmerName;
  final String gender;
  final String? genderLabelKm;
  final String? dateOfBirth;
  final String? admissionDate;
  final String? address;
  final String? emergencyPhone;
  final String? username;
  final String? email;
  final String? phone;
  final String? status;
  final List<LinkedParentItem> parents;

  String get displayName {
    if (khmerName != null && khmerName!.trim().isNotEmpty) return khmerName!;
    return '$firstName $lastName'.trim();
  }

  factory StudentRecordModel.fromJson(Map<String, dynamic> json) {
    final user = json['user'] as Map<String, dynamic>?;
    final rawParents = (json['parents'] as List?) ?? const [];
    return StudentRecordModel(
      id: (json['id'] as num).toInt(),
      userId: (json['userId'] as num?)?.toInt() ?? 0,
      studentCode: (json['studentCode'] ?? '') as String,
      firstName: (json['firstName'] ?? '') as String,
      lastName: (json['lastName'] ?? '') as String,
      khmerName: json['khmerName'] as String?,
      gender: (json['gender'] ?? 'MALE') as String,
      genderLabelKm: json['genderLabelKm'] as String?,
      dateOfBirth: json['dateOfBirth'] as String?,
      admissionDate: json['admissionDate'] as String?,
      address: json['address'] as String?,
      emergencyPhone: json['emergencyPhone'] as String?,
      username: user?['username'] as String?,
      email: user?['email'] as String?,
      phone: user?['phone'] as String?,
      status: user?['status'] as String?,
      parents: rawParents
          .whereType<Map<String, dynamic>>()
          .map(LinkedParentItem.fromJson)
          .toList(),
    );
  }
}

class TeacherRecordModel {
  const TeacherRecordModel({
    required this.id,
    required this.userId,
    required this.teacherCode,
    required this.firstName,
    required this.lastName,
    this.khmerName,
    required this.gender,
    this.genderLabelKm,
    this.specialization,
    this.hireDate,
    this.address,
    this.username,
    this.email,
    this.phone,
    this.status,
    this.homeroomClassesCount,
  });

  final int id;
  final int userId;
  final String teacherCode;
  final String firstName;
  final String lastName;
  final String? khmerName;
  final String gender;
  final String? genderLabelKm;
  final String? specialization;
  final String? hireDate;
  final String? address;
  final String? username;
  final String? email;
  final String? phone;
  final String? status;
  final int? homeroomClassesCount;

  String get displayName {
    if (khmerName != null && khmerName!.trim().isNotEmpty) return khmerName!;
    return '$firstName $lastName'.trim();
  }

  factory TeacherRecordModel.fromJson(Map<String, dynamic> json) {
    final user = json['user'] as Map<String, dynamic>?;
    return TeacherRecordModel(
      id: (json['id'] as num).toInt(),
      userId: (json['userId'] as num?)?.toInt() ?? 0,
      teacherCode: (json['teacherCode'] ?? '') as String,
      firstName: (json['firstName'] ?? '') as String,
      lastName: (json['lastName'] ?? '') as String,
      khmerName: json['khmerName'] as String?,
      gender: (json['gender'] ?? 'MALE') as String,
      genderLabelKm: json['genderLabelKm'] as String?,
      specialization: json['specialization'] as String?,
      hireDate: json['hireDate'] as String?,
      address: json['address'] as String?,
      username: user?['username'] as String?,
      email: user?['email'] as String?,
      phone: user?['phone'] as String?,
      status: user?['status'] as String?,
      homeroomClassesCount: (json['homeroomClassesCount'] as num?)?.toInt(),
    );
  }
}

class LinkedChildItem {
  const LinkedChildItem({
    required this.id,
    required this.studentCode,
    required this.firstName,
    required this.lastName,
    this.khmerName,
    required this.relationship,
    this.relationshipLabelKm,
  });

  final int id;
  final String studentCode;
  final String firstName;
  final String lastName;
  final String? khmerName;
  final String relationship;
  final String? relationshipLabelKm;

  String get displayName {
    if (khmerName != null && khmerName!.trim().isNotEmpty) return khmerName!;
    return '$firstName $lastName'.trim();
  }

  factory LinkedChildItem.fromJson(Map<String, dynamic> json) {
    return LinkedChildItem(
      id: (json['id'] as num).toInt(),
      studentCode: (json['studentCode'] ?? '') as String,
      firstName: (json['firstName'] ?? '') as String,
      lastName: (json['lastName'] ?? '') as String,
      khmerName: json['khmerName'] as String?,
      relationship: (json['relationship'] ?? 'GUARDIAN') as String,
      relationshipLabelKm: json['relationshipLabelKm'] as String?,
    );
  }
}

class ParentRecordModel {
  const ParentRecordModel({
    required this.id,
    required this.userId,
    required this.firstName,
    required this.lastName,
    this.khmerName,
    this.occupation,
    this.phone,
    this.address,
    this.username,
    this.email,
    this.status,
    this.children = const [],
  });

  final int id;
  final int userId;
  final String firstName;
  final String lastName;
  final String? khmerName;
  final String? occupation;
  final String? phone;
  final String? address;
  final String? username;
  final String? email;
  final String? status;
  final List<LinkedChildItem> children;

  String get displayName {
    if (khmerName != null && khmerName!.trim().isNotEmpty) return khmerName!;
    return '$firstName $lastName'.trim();
  }

  factory ParentRecordModel.fromJson(Map<String, dynamic> json) {
    final user = json['user'] as Map<String, dynamic>?;
    final rawChildren = (json['children'] as List?) ?? const [];
    return ParentRecordModel(
      id: (json['id'] as num).toInt(),
      userId: (json['userId'] as num?)?.toInt() ?? 0,
      firstName: (json['firstName'] ?? '') as String,
      lastName: (json['lastName'] ?? '') as String,
      khmerName: json['khmerName'] as String?,
      occupation: json['occupation'] as String?,
      phone: (json['phone'] as String?) ?? (user?['phone'] as String?),
      address: json['address'] as String?,
      username: user?['username'] as String?,
      email: user?['email'] as String?,
      status: user?['status'] as String?,
      children: rawChildren
          .whereType<Map<String, dynamic>>()
          .map(LinkedChildItem.fromJson)
          .toList(),
    );
  }
}

class EnrollmentRecordModel {
  const EnrollmentRecordModel({
    required this.id,
    required this.studentId,
    required this.classId,
    required this.academicYearId,
    this.rollNumber,
    required this.status,
    this.statusLabelKm,
    this.enrolledAt,
    required this.studentName,
    required this.studentCode,
    required this.classCode,
    required this.className,
    this.academicYearName,
  });

  final int id;
  final int studentId;
  final int classId;
  final int academicYearId;
  final String? rollNumber;
  final String status;
  final String? statusLabelKm;
  final String? enrolledAt;
  final String studentName;
  final String studentCode;
  final String classCode;
  final String className;
  final String? academicYearName;

  factory EnrollmentRecordModel.fromJson(Map<String, dynamic> json) {
    final stu = json['student'] as Map<String, dynamic>?;
    final cls = json['class'] as Map<String, dynamic>?;
    final year = json['academicYear'] as Map<String, dynamic>?;
    final km = (stu?['khmerName'] as String?)?.trim();
    final en = '${stu?['firstName'] ?? ''} ${stu?['lastName'] ?? ''}'.trim();

    return EnrollmentRecordModel(
      id: (json['id'] as num).toInt(),
      studentId: (json['studentId'] as num).toInt(),
      classId: (json['classId'] as num).toInt(),
      academicYearId: (json['academicYearId'] as num).toInt(),
      rollNumber: json['rollNumber'] as String?,
      status: (json['status'] ?? 'ACTIVE') as String,
      statusLabelKm: json['statusLabelKm'] as String?,
      enrolledAt: json['enrolledAt'] as String?,
      studentName: (km != null && km.isNotEmpty) ? km : en,
      studentCode: (stu?['studentCode'] ?? '') as String,
      classCode: (cls?['code'] ?? '') as String,
      className: (cls?['name'] ?? '') as String,
      academicYearName: year?['name'] as String?,
    );
  }
}

class UserAccountModel {
  const UserAccountModel({
    required this.id,
    required this.username,
    required this.email,
    required this.fullName,
    required this.role,
    required this.status,
    this.phone,
    this.roleLabelKm,
    this.lastLoginAt,
  });

  final int id;
  final String username;
  final String email;
  final String fullName;
  final String? phone;
  final String role;
  final String? roleLabelKm;
  final String status;
  final String? lastLoginAt;

  bool get isActive => status == 'ACTIVE';

  factory UserAccountModel.fromJson(Map<String, dynamic> json) {
    return UserAccountModel(
      id: (json['id'] as num).toInt(),
      username: (json['username'] ?? '') as String,
      email: (json['email'] ?? '') as String,
      fullName: (json['fullName'] ?? '') as String,
      phone: json['phone'] as String?,
      role: (json['role'] ?? 'STUDENT') as String,
      roleLabelKm: json['roleLabelKm'] as String?,
      status: (json['status'] ?? 'ACTIVE') as String,
      lastLoginAt: json['lastLoginAt'] as String?,
    );
  }
}
