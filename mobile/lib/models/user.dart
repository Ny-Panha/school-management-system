import '../core/khmer_enums.dart';

class ChildSummary {
  const ChildSummary({
    required this.id,
    required this.studentCode,
    required this.firstName,
    required this.lastName,
    this.khmerName,
    this.relationship,
    this.isPrimary = false,
    this.receiveAlerts = true,
  });

  final int id;
  final String studentCode;
  final String firstName;
  final String lastName;
  final String? khmerName;
  final RelationshipType? relationship;
  final bool isPrimary;
  final bool receiveAlerts;

  String get displayName {
    final km = khmerName?.trim();
    if (km != null && km.isNotEmpty) return km;
    return '$firstName $lastName'.trim();
  }

  factory ChildSummary.fromJson(Map<String, dynamic> json) {
    return ChildSummary(
      id: (json['id'] as num).toInt(),
      studentCode: (json['studentCode'] ?? '') as String,
      firstName: (json['firstName'] ?? '') as String,
      lastName: (json['lastName'] ?? '') as String,
      khmerName: json['khmerName'] as String?,
      relationship: json['relationship'] != null
          ? RelationshipType.fromCode(json['relationship'] as String)
          : null,
      isPrimary: json['isPrimary'] == true,
      receiveAlerts: json['receiveAlerts'] != false,
    );
  }
}

class AuthUser {
  const AuthUser({
    required this.id,
    required this.username,
    required this.email,
    required this.fullName,
    required this.role,
    required this.status,
    this.phone,
    this.studentId,
    this.teacherId,
    this.profileCode,
    this.children = const [],
  });

  final int id;
  final String username;
  final String email;
  final String fullName;
  final String? phone;
  final UserRole role;
  final UserStatus status;
  final int? studentId;
  final int? teacherId;
  final String? profileCode;
  final List<ChildSummary> children;

  factory AuthUser.fromJson(Map<String, dynamic> json) {
    final role = UserRole.fromCode(json['role'] as String?);
    final profile = json['profile'] as Map<String, dynamic>?;

    int? studentId;
    int? teacherId;
    String? profileCode;
    var children = <ChildSummary>[];

    if (role == UserRole.student && profile != null) {
      studentId = (profile['id'] as num?)?.toInt();
      profileCode = profile['studentCode'] as String?;
    } else if (role == UserRole.teacher && profile != null) {
      teacherId = (profile['id'] as num?)?.toInt();
      profileCode = profile['teacherCode'] as String?;
    } else if (role == UserRole.parent && profile != null) {
      final rawChildren = profile['children'];
      if (rawChildren is List) {
        children = rawChildren
            .whereType<Map<String, dynamic>>()
            .map(ChildSummary.fromJson)
            .toList();
      }
    }

    return AuthUser(
      id: (json['id'] as num).toInt(),
      username: (json['username'] ?? '') as String,
      email: (json['email'] ?? '') as String,
      fullName: (json['fullName'] ?? '') as String,
      phone: json['phone'] as String?,
      role: role,
      status: UserStatus.fromCode(json['status'] as String?),
      studentId: studentId,
      teacherId: teacherId,
      profileCode: profileCode,
      children: children,
    );
  }
}
