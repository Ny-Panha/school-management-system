import '../core/api_client.dart';
import '../core/khmer_enums.dart';
import '../models/academics.dart';
import '../models/admin_dashboard.dart';
import '../models/attendance.dart';
import '../models/grade.dart';
import '../models/invoice.dart';
import '../models/notification.dart';
import '../models/schedule.dart';

class SmsApiService {
  SmsApiService(this._api);

  final ApiClient _api;

  Future<List<SchoolClassModel>> fetchClasses() async {
    final json = await _api.get('/classes', query: {'limit': 50});
    final data = (json['data'] as List?) ?? const [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(SchoolClassModel.fromJson)
        .toList();
  }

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
  }) async {
    final json = await _api.get(
      '/invoices',
      query: {
        'limit': 50,
        'student_id': ?studentId,
        if (status != null) 'status': status.code,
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

  Future<List<AssignmentModel>> fetchAssignments({
    int? classId,
    String? status,
  }) async {
    final json = await _api.get(
      '/assignments',
      query: {
        'limit': 50,
        'class_id': ?classId,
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
}
