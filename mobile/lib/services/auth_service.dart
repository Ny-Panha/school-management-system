import '../core/api_client.dart';
import '../models/user.dart';

class AuthService {
  AuthService(this._api);

  final ApiClient _api;

  Future<AuthUser> login({
    required String identifier,
    required String password,
    String deviceName = 'sms_mobile',
  }) async {
    final json = await _api.post(
      '/auth/login',
      body: {
        'identifier': identifier.trim(),
        'password': password,
        'deviceName': deviceName,
      },
      skipAuthClearOn401: true,
    );

    final data = json['data'] as Map<String, dynamic>;
    final token = (data['token'] ?? '') as String;
    if (token.isEmpty) {
      throw ApiException(message: 'មិនទទួលបាន Token ចូលប្រព័ន្ធទេ');
    }

    await _api.tokenStore.saveToken(token);
    return AuthUser.fromJson(data['user'] as Map<String, dynamic>);
  }

  Future<AuthUser?> restoreSession() async {
    final token = await _api.tokenStore.readToken();
    if (token == null || token.isEmpty) {
      return null;
    }

    final json = await _api.get('/auth/me');
    final data = json['data'] as Map<String, dynamic>;
    return AuthUser.fromJson(data);
  }

  Future<int> changePassword({
    required String currentPassword,
    required String newPassword,
    required String confirmPassword,
  }) async {
    final json = await _api.post(
      '/auth/change-password',
      body: {
        'current_password': currentPassword,
        'new_password': newPassword,
        'new_password_confirmation': confirmPassword,
      },
    );
    final data = (json['data'] as Map<String, dynamic>?) ?? const {};
    return (data['revokedOtherTokens'] as num?)?.toInt() ?? 0;
  }

  Future<void> logout() async {
    try {
      await _api.post('/auth/logout', skipAuthClearOn401: true);
    } catch (_) {
      // Ignore network/401 errors while logging out locally.
    } finally {
      await _api.tokenStore.clearToken();
    }
  }
}
