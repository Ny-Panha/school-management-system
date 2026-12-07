import 'package:flutter/foundation.dart';

/// Application runtime configuration.
///
/// Override at build/run time with:
/// `flutter run --dart-define=API_BASE_URL=http://192.168.1.10:8000/api/v1`
class AppConfig {
  AppConfig._();

  static const String _definedApiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: '',
  );

  static const String webAdminUrl = String.fromEnvironment(
    'WEB_ADMIN_URL',
    defaultValue: 'http://127.0.0.1:8000',
  );

  static String get apiBaseUrl {
    if (_definedApiBaseUrl.trim().isNotEmpty) {
      return _definedApiBaseUrl.trim().replaceAll(RegExp(r'/+$'), '');
    }

    if (!kIsWeb && defaultTargetPlatform == TargetPlatform.android) {
      return 'http://10.0.2.2:8000/api/v1';
    }

    return 'http://127.0.0.1:8000/api/v1';
  }

  static const Duration connectTimeout = Duration(seconds: 15);
  static const Duration receiveTimeout = Duration(seconds: 20);
}
