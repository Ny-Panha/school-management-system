import 'package:flutter/foundation.dart';

import '../core/api_client.dart';
import '../core/khmer_enums.dart';
import '../models/user.dart';
import '../services/auth_service.dart';
import '../services/sms_api_service.dart';

enum AuthStateStatus { initializing, authenticated, unauthenticated }

class AuthProvider extends ChangeNotifier {
  AuthProvider({
    required this.authService,
    required this.apiService,
    required ApiClient apiClient,
  }) {
    apiClient.onUnauthorized = handleUnauthorized;
  }

  final AuthService authService;
  final SmsApiService apiService;

  AuthStateStatus _status = AuthStateStatus.initializing;
  AuthUser? _user;
  int? _selectedChildId;
  int _unreadNotifications = 0;
  String? _errorMessage;

  AuthStateStatus get status => _status;
  AuthUser? get user => _user;
  bool get isAuthenticated =>
      _status == AuthStateStatus.authenticated && _user != null;
  bool get isInitializing => _status == AuthStateStatus.initializing;
  int? get selectedChildId => _selectedChildId;
  int get unreadNotifications => _unreadNotifications;
  String? get errorMessage => _errorMessage;

  ChildSummary? get selectedChild {
    final children = _user?.children ?? const [];
    if (children.isEmpty) return null;
    for (final child in children) {
      if (child.id == _selectedChildId) return child;
    }
    return children.first;
  }

  /// Resolves the target studentId for STUDENT (own id) or PARENT (selected child).
  int? get activeStudentId {
    if (_user == null) return null;
    if (_user!.role == UserRole.student) return _user!.studentId;
    if (_user!.role == UserRole.parent) return selectedChild?.id;
    return null;
  }

  Future<void> initialize() async {
    _status = AuthStateStatus.initializing;
    notifyListeners();

    try {
      final restored = await authService.restoreSession();
      if (restored != null) {
        _setAuthenticatedUser(restored);
        await refreshUnreadCount();
      } else {
        _status = AuthStateStatus.unauthenticated;
        notifyListeners();
      }
    } catch (_) {
      _user = null;
      _selectedChildId = null;
      _status = AuthStateStatus.unauthenticated;
      notifyListeners();
    }
  }

  Future<bool> login({
    required String identifier,
    required String password,
  }) async {
    _errorMessage = null;
    notifyListeners();

    try {
      final loggedInUser = await authService.login(
        identifier: identifier,
        password: password,
      );
      _setAuthenticatedUser(loggedInUser);
      await refreshUnreadCount();
      return true;
    } on ApiException catch (e) {
      _errorMessage = e.message;
      notifyListeners();
      return false;
    } catch (_) {
      _errorMessage = 'មិនអាចចូលប្រព័ន្ធបានទេ សូមសាកល្បងម្តងទៀត';
      notifyListeners();
      return false;
    }
  }

  Future<void> logout() async {
    await authService.logout();
    _user = null;
    _selectedChildId = null;
    _unreadNotifications = 0;
    _errorMessage = null;
    _status = AuthStateStatus.unauthenticated;
    notifyListeners();
  }

  Future<void> handleUnauthorized() async {
    if (_status == AuthStateStatus.unauthenticated) return;
    _user = null;
    _selectedChildId = null;
    _unreadNotifications = 0;
    _status = AuthStateStatus.unauthenticated;
    notifyListeners();
  }

  void selectChild(int studentId) {
    if (_selectedChildId == studentId) return;
    _selectedChildId = studentId;
    notifyListeners();
  }

  void setUnreadNotifications(int count) {
    final safe = count < 0 ? 0 : count;
    if (_unreadNotifications == safe) return;
    _unreadNotifications = safe;
    notifyListeners();
  }

  Future<void> refreshProfile() async {
    if (!isAuthenticated) return;
    try {
      final fresh = await authService.restoreSession();
      if (fresh != null) {
        final previousChildId = _selectedChildId;
        _setAuthenticatedUser(fresh);
        if (previousChildId != null &&
            fresh.children.any((c) => c.id == previousChildId)) {
          _selectedChildId = previousChildId;
          notifyListeners();
        }
      }
    } catch (_) {
      // Non-fatal profile refresh failure.
    }
  }

  Future<void> refreshUnreadCount() async {
    if (!isAuthenticated) return;
    try {
      final res = await apiService.fetchNotifications(isRead: false);
      setUnreadNotifications(res.unreadCount ?? res.items.length);
    } catch (_) {
      // Non-fatal badge refresh failure.
    }
  }

  void _setAuthenticatedUser(AuthUser user) {
    _user = user;
    if (user.role == UserRole.parent && user.children.isNotEmpty) {
      final primary = user.children.firstWhere(
        (c) => c.isPrimary,
        orElse: () => user.children.first,
      );
      _selectedChildId = primary.id;
    } else {
      _selectedChildId = null;
    }
    _status = AuthStateStatus.authenticated;
    notifyListeners();
  }
}
