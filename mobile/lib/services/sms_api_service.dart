import '../core/api_client.dart';
import '../core/khmer_enums.dart';
import '../models/academics.dart';
import '../models/admin_dashboard.dart';
import '../models/admin_entities.dart';
import '../models/attendance.dart';
import '../models/grade.dart';
import '../models/invoice.dart';
import '../models/notification.dart';
import '../models/schedule.dart';

class SmsApiService {
  SmsApiService(this._api);

  final ApiClient _api;

  // ---------------------------------------------------------------------------
  // Academic Years
  // ---------------------------------------------------------------------------

  Future<List<AcademicYearModel>> fetchAcademicYears() async {
    final json = await _api.get('/academic-years', query: {'limit': 50});
    final data = (json['data'] as List?) ?? const [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(AcademicYearModel.fromJson)
        .toList();
  }

  Future<AcademicYearModel> createAcademicYear({
    required String name,
    required String startDate,
    required String endDate,
    bool isCurrent = false,
  }) async {
    final json = await _api.post(
      '/academic-years',
      body: {
        'name': name,
        'start_date': startDate,
        'end_date': endDate,
        'is_current': isCurrent,
      },
    );
    return AcademicYearModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<AcademicYearModel> updateAcademicYear(
    int id, {
    required String name,
    required String startDate,
    required String endDate,
    bool? isCurrent,
  }) async {
    final json = await _api.patch(
      '/academic-years/$id',
      body: {
        'name': name,
        'start_date': startDate,
        'end_date': endDate,
        'is_current': ?isCurrent,
      },
    );
    return AcademicYearModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<AcademicYearModel> setCurrentAcademicYear(int id) async {
    final json = await _api.post('/academic-years/$id/set-current');
    return AcademicYearModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<void> deleteAcademicYear(int id) async {
    await _api.delete('/academic-years/$id');
  }

  // ---------------------------------------------------------------------------
  // Classes
  // ---------------------------------------------------------------------------

  Future<List<SchoolClassModel>> fetchClasses({
    String? search,
    int? academicYearId,
  }) async {
    final json = await _api.get(
      '/classes',
      query: {
        'limit': 100,
        'search': ?search,
        'academic_year_id': ?academicYearId,
      },
    );
    final data = (json['data'] as List?) ?? const [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(SchoolClassModel.fromJson)
        .toList();
  }

  Future<SchoolClassModel> createClass({
    required int academicYearId,
    int? homeroomTeacherId,
    required String code,
    required String name,
    required String gradeLevel,
    String? section,
    String? room,
    required int capacity,
  }) async {
    final json = await _api.post(
      '/classes',
      body: {
        'academic_year_id': academicYearId,
        'homeroom_teacher_id': homeroomTeacherId,
        'code': code,
        'name': name,
        'grade_level': gradeLevel,
        'section': section,
        'room': room,
        'capacity': capacity,
      },
    );
    return SchoolClassModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<SchoolClassModel> updateClass(
    int id, {
    int? academicYearId,
    int? homeroomTeacherId,
    required String code,
    required String name,
    required String gradeLevel,
    String? section,
    String? room,
    required int capacity,
  }) async {
    final json = await _api.patch(
      '/classes/$id',
      body: {
        'academic_year_id': ?academicYearId,
        'homeroom_teacher_id': homeroomTeacherId,
        'code': code,
        'name': name,
        'grade_level': gradeLevel,
        'section': section,
        'room': room,
        'capacity': capacity,
      },
    );
    return SchoolClassModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<void> deleteClass(int id) async {
    await _api.delete('/classes/$id');
  }

  // ---------------------------------------------------------------------------
  // Subjects
  // ---------------------------------------------------------------------------

  Future<List<SubjectModel>> fetchSubjects({String? search}) async {
    final json = await _api.get(
      '/subjects',
      query: {'limit': 100, 'search': ?search},
    );
    final data = (json['data'] as List?) ?? const [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(SubjectModel.fromJson)
        .toList();
  }

  Future<SubjectModel> createSubject({
    required String code,
    required String name,
    String? khmerName,
    required double credits,
    required double maxScore,
    required double passScore,
    String? description,
  }) async {
    final json = await _api.post(
      '/subjects',
      body: {
        'code': code,
        'name': name,
        'khmer_name': khmerName,
        'credits': credits,
        'max_score': maxScore,
        'pass_score': passScore,
        'description': description,
      },
    );
    return SubjectModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<SubjectModel> updateSubject(
    int id, {
    required String code,
    required String name,
    String? khmerName,
    required double credits,
    required double maxScore,
    required double passScore,
    String? description,
  }) async {
    final json = await _api.patch(
      '/subjects/$id',
      body: {
        'code': code,
        'name': name,
        'khmer_name': khmerName,
        'credits': credits,
        'max_score': maxScore,
        'pass_score': passScore,
        'description': description,
      },
    );
    return SubjectModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<void> deleteSubject(int id) async {
    await _api.delete('/subjects/$id');
  }

  // ---------------------------------------------------------------------------
  // Students
  // ---------------------------------------------------------------------------

  Future<List<StudentRecordModel>> fetchStudents({
    String? search,
    int? classId,
  }) async {
    final json = await _api.get(
      '/students',
      query: {'limit': 100, 'search': ?search, 'class_id': ?classId},
    );
    final data = (json['data'] as List?) ?? const [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(StudentRecordModel.fromJson)
        .toList();
  }

  Future<StudentRecordModel> createStudent({
    required String username,
    required String email,
    required String password,
    required String studentCode,
    required String firstName,
    required String lastName,
    String? khmerName,
    required String gender,
    required String dateOfBirth,
    String? phone,
    String? emergencyPhone,
    String? address,
  }) async {
    final json = await _api.post(
      '/students',
      body: {
        'username': username,
        'email': email,
        'password': password,
        'full_name': '$firstName $lastName'.trim(),
        'student_code': studentCode,
        'first_name': firstName,
        'last_name': lastName,
        'khmer_name': khmerName,
        'gender': gender,
        'date_of_birth': dateOfBirth,
        'phone': phone,
        'emergency_phone': emergencyPhone,
        'address': address,
      },
    );
    return StudentRecordModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<StudentRecordModel> updateStudent(
    int id, {
    required String studentCode,
    required String firstName,
    required String lastName,
    String? khmerName,
    required String gender,
    required String dateOfBirth,
    String? phone,
    String? emergencyPhone,
    String? address,
    String? password,
  }) async {
    final json = await _api.patch(
      '/students/$id',
      body: {
        'student_code': studentCode,
        'first_name': firstName,
        'last_name': lastName,
        'full_name': '$firstName $lastName'.trim(),
        'khmer_name': khmerName,
        'gender': gender,
        'date_of_birth': dateOfBirth,
        'phone': phone,
        'emergency_phone': emergencyPhone,
        'address': address,
        if (password != null && password.isNotEmpty) 'password': password,
      },
    );
    return StudentRecordModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<void> deleteStudent(int id) async {
    await _api.delete('/students/$id');
  }

  Future<void> linkStudentParent({
    required int studentId,
    required int parentId,
    required String relationship,
    bool isPrimary = true,
  }) async {
    await _api.post(
      '/students/$studentId/parents',
      body: {
        'parent_id': parentId,
        'relationship': relationship,
        'is_primary': isPrimary,
        'receive_alerts': true,
      },
    );
  }

  Future<void> unlinkStudentParent({
    required int studentId,
    required int parentId,
  }) async {
    await _api.delete('/students/$studentId/parents/$parentId');
  }

  // ---------------------------------------------------------------------------
  // Teachers
  // ---------------------------------------------------------------------------

  Future<List<TeacherRecordModel>> fetchTeachers({String? search}) async {
    final json = await _api.get(
      '/teachers',
      query: {'limit': 100, 'search': ?search},
    );
    final data = (json['data'] as List?) ?? const [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(TeacherRecordModel.fromJson)
        .toList();
  }

  Future<TeacherRecordModel> createTeacher({
    required String username,
    required String email,
    required String password,
    required String teacherCode,
    required String firstName,
    required String lastName,
    String? khmerName,
    required String gender,
    String? specialization,
    String? phone,
    String? address,
  }) async {
    final json = await _api.post(
      '/teachers',
      body: {
        'username': username,
        'email': email,
        'password': password,
        'full_name': '$firstName $lastName'.trim(),
        'teacher_code': teacherCode,
        'first_name': firstName,
        'last_name': lastName,
        'khmer_name': khmerName,
        'gender': gender,
        'specialization': specialization,
        'phone': phone,
        'address': address,
      },
    );
    return TeacherRecordModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<TeacherRecordModel> updateTeacher(
    int id, {
    required String teacherCode,
    required String firstName,
    required String lastName,
    String? khmerName,
    required String gender,
    String? specialization,
    String? phone,
    String? address,
    String? password,
  }) async {
    final json = await _api.patch(
      '/teachers/$id',
      body: {
        'teacher_code': teacherCode,
        'first_name': firstName,
        'last_name': lastName,
        'full_name': '$firstName $lastName'.trim(),
        'khmer_name': khmerName,
        'gender': gender,
        'specialization': specialization,
        'phone': phone,
        'address': address,
        if (password != null && password.isNotEmpty) 'password': password,
      },
    );
    return TeacherRecordModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<void> deleteTeacher(int id) async {
    await _api.delete('/teachers/$id');
  }

  // ---------------------------------------------------------------------------
  // Parents
  // ---------------------------------------------------------------------------

  Future<List<ParentRecordModel>> fetchParents({String? search}) async {
    final json = await _api.get(
      '/parents',
      query: {'limit': 100, 'search': ?search},
    );
    final data = (json['data'] as List?) ?? const [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(ParentRecordModel.fromJson)
        .toList();
  }

  Future<ParentRecordModel> createParent({
    required String username,
    required String email,
    required String password,
    required String firstName,
    required String lastName,
    String? khmerName,
    required String phone,
    String? occupation,
    String? address,
  }) async {
    final json = await _api.post(
      '/parents',
      body: {
        'username': username,
        'email': email,
        'password': password,
        'full_name': '$firstName $lastName'.trim(),
        'first_name': firstName,
        'last_name': lastName,
        'khmer_name': khmerName,
        'phone': phone,
        'occupation': occupation,
        'address': address,
      },
    );
    return ParentRecordModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<ParentRecordModel> updateParent(
    int id, {
    required String firstName,
    required String lastName,
    String? khmerName,
    required String phone,
    String? occupation,
    String? address,
    String? password,
  }) async {
    final json = await _api.patch(
      '/parents/$id',
      body: {
        'first_name': firstName,
        'last_name': lastName,
        'full_name': '$firstName $lastName'.trim(),
        'khmer_name': khmerName,
        'phone': phone,
        'occupation': occupation,
        'address': address,
        if (password != null && password.isNotEmpty) 'password': password,
      },
    );
    return ParentRecordModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<void> deleteParent(int id) async {
    await _api.delete('/parents/$id');
  }

  // ---------------------------------------------------------------------------
  // Enrollments
  // ---------------------------------------------------------------------------

  Future<List<EnrollmentRecordModel>> fetchEnrollments({
    int? classId,
    int? academicYearId,
    String? status,
  }) async {
    final json = await _api.get(
      '/enrollments',
      query: {
        'limit': 100,
        'class_id': ?classId,
        'academic_year_id': ?academicYearId,
        'status': ?status,
      },
    );
    final data = (json['data'] as List?) ?? const [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(EnrollmentRecordModel.fromJson)
        .toList();
  }

  Future<EnrollmentRecordModel> createEnrollment({
    required int studentId,
    required int classId,
    int? academicYearId,
    String? rollNumber,
  }) async {
    final json = await _api.post(
      '/enrollments',
      body: {
        'student_id': studentId,
        'class_id': classId,
        'academic_year_id': ?academicYearId,
        if (rollNumber != null && rollNumber.isNotEmpty)
          'roll_number': rollNumber,
      },
    );
    return EnrollmentRecordModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<int> bulkCreateEnrollments({
    required int classId,
    required List<int> studentIds,
    int? academicYearId,
  }) async {
    final json = await _api.post(
      '/enrollments/bulk',
      body: {
        'class_id': classId,
        'student_ids': studentIds,
        'academic_year_id': ?academicYearId,
      },
    );
    final data = json['data'];
    if (data is List) return data.length;
    if (data is Map<String, dynamic>) {
      return (data['createdCount'] as num?)?.toInt() ?? studentIds.length;
    }
    return studentIds.length;
  }

  Future<void> deleteEnrollment(int id) async {
    await _api.delete('/enrollments/$id');
  }

  // ---------------------------------------------------------------------------
  // Schedules
  // ---------------------------------------------------------------------------

  Future<List<ScheduleModel>> fetchSchedules({
    int? classId,
    int? studentId,
    int? dayOfWeek,
  }) async {
    final json = await _api.get(
      '/schedules',
      query: {
        'limit': 100,
        'class_id': ?classId,
        'student_id': ?studentId,
        'day_of_week': ?dayOfWeek,
      },
    );
    final data = (json['data'] as List?) ?? const [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(ScheduleModel.fromJson)
        .toList();
  }

  Future<ScheduleModel> createSchedule({
    required int classId,
    required int subjectId,
    required int teacherId,
    required int dayOfWeek,
    required String startTime,
    required String endTime,
    String? room,
  }) async {
    final json = await _api.post(
      '/schedules',
      body: {
        'class_id': classId,
        'subject_id': subjectId,
        'teacher_id': teacherId,
        'day_of_week': dayOfWeek,
        'start_time': startTime,
        'end_time': endTime,
        'room': room,
      },
    );
    return ScheduleModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<ScheduleModel> updateSchedule(
    int id, {
    required int classId,
    required int subjectId,
    required int teacherId,
    required int dayOfWeek,
    required String startTime,
    required String endTime,
    String? room,
  }) async {
    final json = await _api.patch(
      '/schedules/$id',
      body: {
        'class_id': classId,
        'subject_id': subjectId,
        'teacher_id': teacherId,
        'day_of_week': dayOfWeek,
        'start_time': startTime,
        'end_time': endTime,
        'room': room,
      },
    );
    return ScheduleModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<void> deleteSchedule(int id) async {
    await _api.delete('/schedules/$id');
  }

  // ---------------------------------------------------------------------------
  // Attendance & Grades
  // ---------------------------------------------------------------------------

  Future<List<AttendanceModel>> fetchAttendances({
    int? studentId,
    int? classId,
    String? status,
  }) async {
    final json = await _api.get(
      '/attendances',
      query: {
        'limit': 50,
        'student_id': ?studentId,
        'class_id': ?classId,
        'status': ?status,
      },
    );
    final data = (json['data'] as List?) ?? const [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(AttendanceModel.fromJson)
        .toList();
  }

  Future<AttendanceSummaryModel> fetchAttendanceSummary(int studentId) async {
    final json = await _api.get('/students/$studentId/attendance-summary');
    return AttendanceSummaryModel.fromJson(
      json['data'] as Map<String, dynamic>,
    );
  }

  Future<List<AttendanceRosterRow>> fetchAttendanceRoster({
    required int classId,
    required String date,
    int? scheduleId,
  }) async {
    final json = await _api.get(
      '/attendances/roster',
      query: {
        'class_id': classId,
        'date': date,
        'schedule_id': ?scheduleId,
      },
    );
    final data = json['data'] as Map<String, dynamic>;
    final records = (data['records'] as List?) ?? const [];
    return records
        .whereType<Map<String, dynamic>>()
        .map(AttendanceRosterRow.fromJson)
        .toList();
  }

  Future<int> submitAttendanceBatch({
    required int classId,
    required String attendanceDate,
    int? scheduleId,
    required List<AttendanceRosterRow> rows,
  }) async {
    final payloadRecords = rows
        .map(
          (row) => {
            'enrollmentId': row.enrollmentId,
            'status': (row.status ?? AttendanceStatus.present).code,
            if (row.note != null && row.note!.trim().isNotEmpty)
              'note': row.note!.trim(),
          },
        )
        .toList();

    final json = await _api.post(
      '/attendances/batch',
      body: {
        'classId': classId,
        'scheduleId': ?scheduleId,
        'attendanceDate': attendanceDate,
        'records': payloadRecords,
      },
    );
    final data = (json['data'] as List?) ?? const [];
    return data.length;
  }

  Future<TranscriptModel> fetchTranscript({
    required int studentId,
    TermCode? termCode,
  }) async {
    final json = await _api.get(
      '/students/$studentId/transcript',
      query: {if (termCode != null) 'term_code': termCode.code},
    );
    return TranscriptModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<List<InvoiceModel>> fetchInvoices({
    int? studentId,
    InvoiceStatus? status,
    String? search,
  }) async {
    final json = await _api.get(
      '/invoices',
      query: {
        'limit': 50,
        'student_id': ?studentId,
        if (status != null) 'status': status.code,
        'search': ?search,
      },
    );
    final data = (json['data'] as List?) ?? const [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(InvoiceModel.fromJson)
        .toList();
  }

  Future<InvoiceModel> fetchInvoiceDetail(int invoiceId) async {
    final json = await _api.get('/invoices/$invoiceId');
    return InvoiceModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<InvoiceModel> createInvoice({
    required int studentId,
    required int academicYearId,
    required String title,
    String? description,
    required double subtotal,
    double discount = 0,
    String currency = 'USD',
    String status = 'UNPAID',
    required String issueDate,
    required String dueDate,
  }) async {
    final json = await _api.post(
      '/invoices',
      body: {
        'student_id': studentId,
        'academic_year_id': academicYearId,
        'title': title,
        if (description != null && description.isNotEmpty)
          'description': description,
        'subtotal': subtotal,
        'discount': discount,
        'currency': currency,
        'status': status,
        'issue_date': issueDate,
        'due_date': dueDate,
      },
    );
    return InvoiceModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<int> bulkCreateInvoices({
    required int classId,
    int? academicYearId,
    required String title,
    String? description,
    required double subtotal,
    double discount = 0,
    String currency = 'USD',
    String status = 'UNPAID',
    required String issueDate,
    required String dueDate,
  }) async {
    final json = await _api.post(
      '/invoices/bulk',
      body: {
        'class_id': classId,
        'academic_year_id': ?academicYearId,
        'title': title,
        if (description != null && description.isNotEmpty)
          'description': description,
        'subtotal': subtotal,
        'discount': discount,
        'currency': currency,
        'status': status,
        'issue_date': issueDate,
        'due_date': dueDate,
      },
    );
    final data = json['data'];
    if (data is List) return data.length;
    if (data is Map<String, dynamic>) {
      return (data['createdCount'] as num?)?.toInt() ?? 0;
    }
    return 0;
  }

  Future<InvoiceModel> cancelInvoice(int invoiceId) async {
    final json = await _api.post('/invoices/$invoiceId/cancel');
    return InvoiceModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<PaymentModel> recordPayment({
    required int invoiceId,
    required double amount,
    required PaymentMethod method,
    String? referenceNo,
    String? note,
  }) async {
    final json = await _api.post(
      '/payments',
      body: {
        'invoice_id': invoiceId,
        'amount': amount,
        'method': method.code,
        if (referenceNo != null && referenceNo.isNotEmpty)
          'reference_no': referenceNo,
        if (note != null && note.isNotEmpty) 'note': note,
      },
    );
    return PaymentModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<PaymentModel> voidPayment({
    required int paymentId,
    required String voidReason,
    PaymentStatus status = PaymentStatus.voided,
  }) async {
    final json = await _api.post(
      '/payments/$paymentId/void',
      body: {
        'status': status.code,
        'void_reason': voidReason,
      },
    );
    return PaymentModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<PaginatedResponse<NotificationModel>> fetchNotifications({
    bool? isRead,
  }) async {
    final json = await _api.get(
      '/notifications',
      query: {
        'limit': 50,
        if (isRead != null) 'is_read': isRead ? '1' : '0',
      },
    );
    final rawItems = (json['data'] as List?) ?? const [];
    final meta = (json['meta'] as Map<String, dynamic>?) ?? const {};
    final unread =
        (json['unreadCount'] as num?)?.toInt() ??
        (meta['unreadCount'] as num?)?.toInt() ??
        0;

    return PaginatedResponse<NotificationModel>(
      items: rawItems
          .whereType<Map<String, dynamic>>()
          .map(NotificationModel.fromJson)
          .toList(),
      page: (meta['page'] as num?)?.toInt() ?? 1,
      limit: (meta['limit'] as num?)?.toInt() ?? 50,
      total: (meta['total'] as num?)?.toInt() ?? rawItems.length,
      totalPages: (meta['totalPages'] as num?)?.toInt() ?? 1,
      unreadCount: unread,
    );
  }

  Future<NotificationModel> markNotificationRead(int notificationId) async {
    final json = await _api.patch('/notifications/$notificationId/read');
    return NotificationModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<int> markAllNotificationsRead() async {
    final json = await _api.post('/notifications/read-all');
    final data = (json['data'] as Map<String, dynamic>?) ?? const {};
    return (data['updatedCount'] as num?)?.toInt() ?? 0;
  }

  Future<int> broadcastNotification({
    required String targetType, // 'ROLE' | 'CLASS' | 'USER'
    required List<dynamic> targetIds,
    bool includeParents = true,
    NotificationType type = NotificationType.announcement,
    required String title,
    required String body,
  }) async {
    final json = await _api.post(
      '/notifications',
      body: {
        'target_type': targetType,
        'target_ids': targetIds,
        'include_parents': includeParents,
        'type': type.code,
        'title': title,
        'body': body,
      },
    );
    final data = (json['data'] as Map<String, dynamic>?) ?? const {};
    return (data['sentCount'] as num?)?.toInt() ??
        (data['count'] as num?)?.toInt() ??
        0;
  }

  Future<AdminDashboardModel> fetchAdminDashboard() async {
    final json = await _api.get('/admin/dashboard');
    return AdminDashboardModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<List<ExamSessionModel>> fetchExamSessions({
    int? classId,
    String? status,
  }) async {
    final json = await _api.get(
      '/exam-sessions',
      query: {
        'limit': 50,
        'class_id': ?classId,
        'status': ?status,
      },
    );
    final data = (json['data'] as List?) ?? const [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(ExamSessionModel.fromJson)
        .toList();
  }

  Future<ExamSessionModel> createExamSession({
    int? academicYearId,
    required int classId,
    required int subjectId,
    required String term,
    required String title,
    required String examDate,
    required String startTime,
    required String endTime,
    String? room,
    double maxScore = 100,
  }) async {
    final json = await _api.post(
      '/exam-sessions',
      body: {
        'academic_year_id': ?academicYearId,
        'class_id': classId,
        'subject_id': subjectId,
        'term': term,
        'title': title,
        'exam_date': examDate,
        'start_time': startTime,
        'end_time': endTime,
        'room': room,
        'max_score': maxScore,
      },
    );
    return ExamSessionModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<ExamSessionModel> updateExamSession(
    int id, {
    int? academicYearId,
    required int classId,
    required int subjectId,
    required String term,
    required String title,
    required String examDate,
    required String startTime,
    required String endTime,
    String? room,
    double maxScore = 100,
  }) async {
    final json = await _api.patch(
      '/exam-sessions/$id',
      body: {
        'academic_year_id': ?academicYearId,
        'class_id': classId,
        'subject_id': subjectId,
        'term': term,
        'title': title,
        'exam_date': examDate,
        'start_time': startTime,
        'end_time': endTime,
        'room': room,
        'max_score': maxScore,
      },
    );
    return ExamSessionModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<void> deleteExamSession(int id) async {
    await _api.delete('/exam-sessions/$id');
  }

  Future<List<AssignmentModel>> fetchAssignments({
    int? classId,
    int? studentId,
    String? status,
  }) async {
    final json = await _api.get(
      '/assignments',
      query: {
        'limit': 50,
        'class_id': ?classId,
        'student_id': ?studentId,
        'status': ?status,
      },
    );
    final data = (json['data'] as List?) ?? const [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(AssignmentModel.fromJson)
        .toList();
  }

  Future<SubmissionModel> submitAssignment({
    required int assignmentId,
    required String content,
  }) async {
    final json = await _api.post(
      '/assignments/$assignmentId/submit',
      body: {'content': content},
    );
    return SubmissionModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  // ---------------------------------------------------------------------------
  // User Security & Self-Service Profile
  // ---------------------------------------------------------------------------

  Future<List<UserAccountModel>> fetchUsers({
    String? search,
    String? role,
    String? status,
  }) async {
    final json = await _api.get(
      '/users',
      query: {
        'limit': 100,
        'search': ?search,
        'role': ?role,
        'status': ?status,
      },
    );
    final data = (json['data'] as List?) ?? const [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(UserAccountModel.fromJson)
        .toList();
  }

  Future<int> resetUserPassword({
    required int userId,
    required String newPassword,
  }) async {
    final json = await _api.post(
      '/users/$userId/reset-password',
      body: {'new_password': newPassword},
    );
    final data = (json['data'] as Map<String, dynamic>?) ?? const {};
    return (data['revokedTokens'] as num?)?.toInt() ?? 0;
  }

  Future<UserAccountModel> updateUserStatus({
    required int userId,
    required String status,
  }) async {
    final json = await _api.patch(
      '/users/$userId/status',
      body: {'status': status},
    );
    return UserAccountModel.fromJson(json['data'] as Map<String, dynamic>);
  }

  Future<ParentRecordModel> updateOwnParentContact({
    required int parentId,
    required String phone,
    String? occupation,
    String? address,
  }) async {
    final json = await _api.patch(
      '/parents/$parentId',
      body: {
        'phone': phone,
        'occupation': occupation,
        'address': address,
      },
    );
    return ParentRecordModel.fromJson(json['data'] as Map<String, dynamic>);
  }
}
