import '../core/khmer_enums.dart';

class NotificationModel {
  const NotificationModel({
    required this.id,
    required this.recipientUserId,
    required this.type,
    required this.title,
    required this.body,
    required this.isRead,
    required this.createdAt,
    this.senderName,
    this.referenceType,
    this.referenceId,
    this.readAt,
  });

  final int id;
  final int recipientUserId;
  final String? senderName;
  final NotificationType type;
  final String title;
  final String body;
  final String? referenceType;
  final int? referenceId;
  final bool isRead;
  final DateTime? readAt;
  final DateTime createdAt;

  NotificationModel copyWith({bool? isRead, DateTime? readAt}) {
    return NotificationModel(
      id: id,
      recipientUserId: recipientUserId,
      senderName: senderName,
      type: type,
      title: title,
      body: body,
      referenceType: referenceType,
      referenceId: referenceId,
      isRead: isRead ?? this.isRead,
      readAt: readAt ?? this.readAt,
      createdAt: createdAt,
    );
  }

  factory NotificationModel.fromJson(Map<String, dynamic> json) {
    final sender = json['sender'] as Map<String, dynamic>?;

    return NotificationModel(
      id: (json['id'] as num).toInt(),
      recipientUserId: (json['recipientUserId'] as num?)?.toInt() ?? 0,
      senderName: sender?['fullName'] as String?,
      type: NotificationType.fromCode(json['type'] as String?),
      title: (json['title'] ?? '') as String,
      body: (json['body'] ?? '') as String,
      referenceType: json['referenceType'] as String?,
      referenceId: (json['referenceId'] as num?)?.toInt(),
      isRead: json['isRead'] == true,
      readAt: json['readAt'] != null
          ? DateTime.tryParse(json['readAt'] as String)
          : null,
      createdAt:
          DateTime.tryParse((json['createdAt'] ?? '') as String) ??
          DateTime.now(),
    );
  }
}
