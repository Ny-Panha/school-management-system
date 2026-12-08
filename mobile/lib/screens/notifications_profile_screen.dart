import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_theme.dart';
import '../core/khmer_enums.dart';
import '../models/notification.dart';
import '../models/user.dart';
import '../providers/auth_provider.dart';
import '../services/sms_api_service.dart';
import '../widgets/admin_crud_modals.dart';
import '../widgets/empty_state.dart';
import '../widgets/error_state.dart';
import '../widgets/loading_state.dart';
import '../widgets/notification_item.dart';
import '../widgets/status_badge.dart';

class NotificationsProfileScreen extends StatefulWidget {
  const NotificationsProfileScreen({super.key});

  @override
  State<NotificationsProfileScreen> createState() =>
      _NotificationsProfileScreenState();
}

class _NotificationsProfileScreenState
    extends State<NotificationsProfileScreen> {
  bool _loading = true;
  bool _onlyUnread = false;
  String? _error;
  List<NotificationModel> _items = const [];

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    final api = context.read<SmsApiService>();
    final auth = context.read<AuthProvider>();

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final res = await api.fetchNotifications(
        isRead: _onlyUnread ? false : null,
      );
      if (mounted) {
        auth.setUnreadNotifications(res.unreadCount ?? 0);
        setState(() {
          _items = res.items;
          _loading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = e.toString();
          _loading = false;
        });
      }
    }
  }

  Future<void> _markRead(int id) async {
    final index = _items.indexWhere((n) => n.id == id);
    if (index == -1 || _items[index].isRead) return;

    final api = context.read<SmsApiService>();
    final auth = context.read<AuthProvider>();
    final previous = _items[index];

    setState(() {
      final updated = List<NotificationModel>.from(_items);
      updated[index] = previous.copyWith(isRead: true, readAt: DateTime.now());
      _items = updated;
    });
    auth.setUnreadNotifications(auth.unreadNotifications - 1);

    try {
      await api.markNotificationRead(id);
    } catch (_) {
      if (!mounted) return;
      setState(() {
        final rollback = List<NotificationModel>.from(_items);
        rollback[index] = previous;
        _items = rollback;
      });
      auth.setUnreadNotifications(auth.unreadNotifications + 1);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('មិនអាចសម្គាល់ថាបានអានបានទេ')),
      );
    }
  }

  Future<void> _markAllRead() async {
    final api = context.read<SmsApiService>();
    final auth = context.read<AuthProvider>();

    try {
      await api.markAllNotificationsRead();
      if (!mounted) return;
      auth.setUnreadNotifications(0);
      await _load();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.toString())),
        );
      }
    }
  }

  Future<void> _openChangePasswordDialog() async {
    final auth = context.read<AuthProvider>();
    final currentCtrl = TextEditingController();
    final newCtrl = TextEditingController();
    final confirmCtrl = TextEditingController();
    var saving = false;
    String? errorText;

    final ok = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: const Text(
            'ប្តូរពាក្យសម្ងាត់',
            style: TextStyle(fontWeight: FontWeight.w700),
          ),
          content: SizedBox(
            width: 420,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  if (errorText != null) ...[
                    Container(
                      padding: const EdgeInsets.all(10),
                      margin: const EdgeInsets.only(bottom: 12),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFFF1F2),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: const Color(0xFFFECDD3)),
                      ),
                      child: Text(
                        errorText!,
                        style: const TextStyle(
                          color: Color(0xFFBE123C),
                          fontSize: 12.5,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ],
                  TextField(
                    key: const Key('change_password_current_field'),
                    controller: currentCtrl,
                    obscureText: true,
                    decoration: const InputDecoration(
                      labelText: 'ពាក្យសម្ងាត់បច្ចុប្បន្ន *',
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    key: const Key('change_password_new_field'),
                    controller: newCtrl,
                    obscureText: true,
                    decoration: const InputDecoration(
                      labelText: 'ពាក្យសម្ងាត់ថ្មី (យ៉ាងតិច ៨ តួ) *',
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    key: const Key('change_password_confirm_field'),
                    controller: confirmCtrl,
                    obscureText: true,
                    decoration: const InputDecoration(
                      labelText: 'បញ្ជាក់ពាក្យសម្ងាត់ថ្មី *',
                    ),
                  ),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(
              onPressed: saving ? null : () => Navigator.of(ctx).pop(false),
              child: const Text('បោះបង់'),
            ),
            FilledButton(
              key: const Key('change_password_submit_button'),
              onPressed: saving
                  ? null
                  : () async {
                      if (currentCtrl.text.isEmpty) {
                        setDialogState(
                          () => errorText = 'សូមបញ្ចូលពាក្យសម្ងាត់បច្ចុប្បន្ន',
                        );
                        return;
                      }
                      if (newCtrl.text.length < 8) {
                        setDialogState(
                          () => errorText =
                              'ពាក្យសម្ងាត់ថ្មីត្រូវមានយ៉ាងតិច ៨ តួអក្សរ',
                        );
                        return;
                      }
                      if (newCtrl.text != confirmCtrl.text) {
                        setDialogState(
                          () => errorText = 'ការបញ្ជាក់ពាក្យសម្ងាត់ថ្មីមិនត្រូវគ្នាទេ',
                        );
                        return;
                      }
                      setDialogState(() {
                        saving = true;
                        errorText = null;
                      });
                      try {
                        await auth.authService.changePassword(
                          currentPassword: currentCtrl.text,
                          newPassword: newCtrl.text,
                          confirmPassword: confirmCtrl.text,
                        );
                        if (ctx.mounted) Navigator.of(ctx).pop(true);
                      } catch (e) {
                        setDialogState(() {
                          saving = false;
                          errorText = formatApiError(e);
                        });
                      }
                    },
              child: saving
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : const Text('រក្សាទុក'),
            ),
          ],
        ),
      ),
    );

    currentCtrl.dispose();
    newCtrl.dispose();
    confirmCtrl.dispose();

    if (ok == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('បានប្តូរពាក្យសម្ងាត់ដោយជោគជ័យ!'),
        ),
      );
    }
  }

  Future<void> _openEditParentContactDialog(AuthUser user) async {
    final parentId = user.parentId;
    if (parentId == null) return;

    final api = context.read<SmsApiService>();
    final auth = context.read<AuthProvider>();
    final phoneCtrl = TextEditingController(text: user.phone ?? '');
    final occCtrl = TextEditingController(text: user.occupation ?? '');
    final addrCtrl = TextEditingController(text: user.address ?? '');
    var saving = false;
    String? errorText;

    final ok = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: const Text(
            'កែព័ត៌មានទំនាក់ទំនង',
            style: TextStyle(fontWeight: FontWeight.w700),
          ),
          content: SizedBox(
            width: 420,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  if (errorText != null) ...[
                    Container(
                      padding: const EdgeInsets.all(10),
                      margin: const EdgeInsets.only(bottom: 12),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFFF1F2),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: const Color(0xFFFECDD3)),
                      ),
                      child: Text(
                        errorText!,
                        style: const TextStyle(
                          color: Color(0xFFBE123C),
                          fontSize: 12.5,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ],
                  TextField(
                    key: const Key('parent_contact_phone_field'),
                    controller: phoneCtrl,
                    keyboardType: TextInputType.phone,
                    decoration: const InputDecoration(
                      labelText: 'លេខទូរស័ព្ទ *',
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: occCtrl,
                    decoration: const InputDecoration(
                      labelText: 'មុខរបរ',
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    key: const Key('parent_contact_address_field'),
                    controller: addrCtrl,
                    maxLines: 2,
                    decoration: const InputDecoration(
                      labelText: 'អាសយដ្ឋាន',
                    ),
                  ),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(
              onPressed: saving ? null : () => Navigator.of(ctx).pop(false),
              child: const Text('បោះបង់'),
            ),
            FilledButton(
              key: const Key('parent_contact_save_button'),
              onPressed: saving
                  ? null
                  : () async {
                      if (phoneCtrl.text.trim().isEmpty) {
                        setDialogState(
                          () => errorText = 'សូមបញ្ចូលលេខទូរស័ព្ទ',
                        );
                        return;
                      }
                      setDialogState(() {
                        saving = true;
                        errorText = null;
                      });
                      try {
                        await api.updateOwnParentContact(
                          parentId: parentId,
                          phone: phoneCtrl.text.trim(),
                          occupation: occCtrl.text.trim().isEmpty
                              ? null
                              : occCtrl.text.trim(),
                          address: addrCtrl.text.trim().isEmpty
                              ? null
                              : addrCtrl.text.trim(),
                        );
                        await auth.refreshProfile();
                        if (ctx.mounted) Navigator.of(ctx).pop(true);
                      } catch (e) {
                        setDialogState(() {
                          saving = false;
                          errorText = formatApiError(e);
                        });
                      }
                    },
              child: saving
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : const Text('រក្សាទុក'),
            ),
          ],
        ),
      ),
    );

    phoneCtrl.dispose();
    occCtrl.dispose();
    addrCtrl.dispose();

    if (ok == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('បានកែប្រែព័ត៌មានទំនាក់ទំនងដោយជោគជ័យ!'),
        ),
      );
    }
  }

  Widget _infoRow(IconData icon, String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(top: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 16, color: AppTheme.textSecondary),
          const SizedBox(width: 8),
          Text(
            '$label៖ ',
            style: const TextStyle(
              fontSize: 12.5,
              color: AppTheme.textSecondary,
              fontWeight: FontWeight.w500,
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: const TextStyle(
                fontSize: 12.5,
                color: AppTheme.textPrimary,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final user = auth.user;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (user != null)
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        CircleAvatar(
                          radius: 22,
                          backgroundColor: AppTheme.primarySoft,
                          child: Text(
                            user.fullName.isNotEmpty
                                ? user.fullName[0].toUpperCase()
                                : 'U',
                            style: const TextStyle(
                              fontWeight: FontWeight.w800,
                              color: AppTheme.primary,
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                user.fullName,
                                style: Theme.of(context).textTheme.titleMedium,
                              ),
                              Text(
                                user.email,
                                style: Theme.of(context).textTheme.bodySmall,
                              ),
                            ],
                          ),
                        ),
                        StatusBadge(
                          label: user.role.labelKm,
                          tone: user.role.tone,
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    if (user.role == UserRole.student) ...[
                      const Divider(height: 18),
                      if (user.profileCode != null &&
                          user.profileCode!.isNotEmpty)
                        _infoRow(
                          Icons.badge_outlined,
                          'លេខកូដសិស្ស',
                          user.profileCode!,
                        ),
                      if (user.currentClass != null) ...[
                        _infoRow(
                          Icons.class_outlined,
                          'ថ្នាក់បច្ចុប្បន្ន',
                          '${user.currentClass!.code} — ${user.currentClass!.name}'
                              '${user.currentClass!.room != null ? ' (បន្ទប់ ${user.currentClass!.room})' : ''}'
                              '${user.currentClass!.rollNumber != null ? ' • លេខរៀង ${user.currentClass!.rollNumber}' : ''}',
                        ),
                        if (user.currentClass!.homeroomTeacherName != null)
                          _infoRow(
                            Icons.person_outline,
                            'គ្រូបន្ទុកថ្នាក់',
                            '${user.currentClass!.homeroomTeacherName}'
                                '${user.currentClass!.homeroomTeacherPhone != null ? ' (${user.currentClass!.homeroomTeacherPhone})' : ''}',
                          ),
                      ] else
                        _infoRow(
                          Icons.class_outlined,
                          'ថ្នាក់បច្ចុប្បន្ន',
                          'មិនទាន់បានចុះឈ្មោះចូលថ្នាក់ទេ',
                        ),
                      const SizedBox(height: 10),
                    ],
                    if (user.role == UserRole.parent) ...[
                      const Divider(height: 18),
                      _infoRow(
                        Icons.phone_outlined,
                        'លេខទូរស័ព្ទ',
                        (user.phone?.trim().isNotEmpty ?? false)
                            ? user.phone!
                            : '—',
                      ),
                      if (user.occupation != null &&
                          user.occupation!.trim().isNotEmpty)
                        _infoRow(
                          Icons.work_outline,
                          'មុខរបរ',
                          user.occupation!,
                        ),
                      _infoRow(
                        Icons.location_on_outlined,
                        'អាសយដ្ឋាន',
                        (user.address?.trim().isNotEmpty ?? false)
                            ? user.address!
                            : '—',
                      ),
                      const SizedBox(height: 10),
                      if (user.parentId != null)
                        SizedBox(
                          width: double.infinity,
                          child: OutlinedButton.icon(
                            key: const Key('parent_edit_contact_button'),
                            onPressed: () =>
                                _openEditParentContactDialog(user),
                            icon: const Icon(Icons.edit_outlined, size: 18),
                            label: const Text('កែព័ត៌មានទំនាក់ទំនង'),
                          ),
                        ),
                      const SizedBox(height: 8),
                    ],
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton.icon(
                            key: const Key('profile_change_password_button'),
                            onPressed: _openChangePasswordDialog,
                            icon: const Icon(Icons.lock_reset_rounded, size: 18),
                            label: const Text('ប្តូរពាក្យសម្ងាត់'),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: () => auth.logout(),
                            icon: const Icon(Icons.logout_rounded, size: 18),
                            label: const Text('ចាកចេញ'),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: const Color(0xFFBE123C),
                              side: const BorderSide(color: Color(0xFFFECDD3)),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          const SizedBox(height: 16),
          if (user != null &&
              (user.role == UserRole.admin || user.role == UserRole.teacher)) ...[
            SizedBox(
              width: double.infinity,
              child: FilledButton.icon(
                key: const Key('admin_broadcast_button'),
                onPressed: () async {
                  final messenger = ScaffoldMessenger.of(context);
                  final ok = await showBroadcastNotificationDialog(context);
                  if (ok && mounted) {
                    messenger.showSnackBar(
                      const SnackBar(
                        content: Text('បានផ្ញើសារជូនដំណឹង (Broadcast) ជោគជ័យ'),
                      ),
                    );
                    await _load();
                  }
                },
                icon: const Icon(Icons.campaign_rounded),
                label: const Text('+ ផ្ញើសារជូនដំណឹង (Broadcast)'),
              ),
            ),
            const SizedBox(height: 14),
          ],
          Row(
            children: [
              ChoiceChip(
                label: const Text('ទាំងអស់'),
                selected: !_onlyUnread,
                onSelected: (_) {
                  setState(() => _onlyUnread = false);
                  _load();
                },
              ),
              const SizedBox(width: 8),
              ChoiceChip(
                label: Text('មិនទាន់អាន (${auth.unreadNotifications})'),
                selected: _onlyUnread,
                onSelected: (_) {
                  setState(() => _onlyUnread = true);
                  _load();
                },
              ),
              const Spacer(),
              if (auth.unreadNotifications > 0)
                TextButton(
                  onPressed: _markAllRead,
                  child: const Text('អានទាំងអស់'),
                ),
            ],
          ),
          const SizedBox(height: 10),
          if (_loading)
            const SizedBox(
              height: 220,
              child: LoadingState(variant: LoadingVariant.spinner),
            )
          else if (_error != null)
            ErrorState(message: _error, onRetry: _load)
          else if (_items.isEmpty)
            const EmptyState(
              icon: Icons.notifications_none_rounded,
              title: 'មិនមានសារជូនដំណឹងថ្មីទេ',
            )
          else
            ..._items.map(
              (item) => Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: NotificationItem(
                  id: item.id,
                  type: item.type,
                  title: item.title,
                  body: item.body,
                  createdAt: item.createdAt,
                  isRead: item.isRead,
                  onTap: _markRead,
                ),
              ),
            ),
        ],
      ),
    );
  }
}
