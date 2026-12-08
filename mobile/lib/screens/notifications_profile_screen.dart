import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_theme.dart';
import '../core/khmer_enums.dart';
import '../models/notification.dart';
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
                    const SizedBox(height: 12),
                    SizedBox(
                      width: double.infinity,
                      child: OutlinedButton.icon(
                        onPressed: () => auth.logout(),
                        icon: const Icon(Icons.logout_rounded, size: 18),
                        label: const Text('ចាកចេញពីប្រព័ន្ធ'),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: const Color(0xFFBE123C),
                          side: const BorderSide(color: Color(0xFFFECDD3)),
                        ),
                      ),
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
