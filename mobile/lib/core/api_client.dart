import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

import 'config.dart';

class ApiException implements Exception {
  ApiException({
    required this.message,
    this.statusCode,
    this.code,
    this.details = const [],
  });

  final String message;
  final int? statusCode;
  final String? code;
  final List<Map<String, dynamic>> details;

  @override
  String toString() => message;
}

class PaginatedResponse<T> {
  const PaginatedResponse({
    required this.items,
    required this.page,
    required this.limit,
    required this.total,
    required this.totalPages,
    this.unreadCount,
  });

  final List<T> items;
  final int page;
  final int limit;
  final int total;
  final int totalPages;
  final int? unreadCount;
}

/// Abstract token store so unit/widget tests can inject an in-memory store.
abstract class TokenStore {
  Future<String?> readToken();
  Future<void> saveToken(String token);
  Future<void> clearToken();
}

class SecureTokenStore implements TokenStore {
  SecureTokenStore([FlutterSecureStorage? storage])
    : _storage = storage ?? const FlutterSecureStorage();

  static const String _tokenKey = 'sms_sanctum_token';
  final FlutterSecureStorage _storage;

  @override
  Future<String?> readToken() => _storage.read(key: _tokenKey);

  @override
  Future<void> saveToken(String token) =>
      _storage.write(key: _tokenKey, value: token);

  @override
  Future<void> clearToken() => _storage.delete(key: _tokenKey);
}

/// Central HTTP client talking to Laravel `/api/v1` endpoints.
///
/// Automatically attaches `Accept: application/json` and
/// `Authorization: Bearer <token>`, parses `{ success, data, meta, error }`
/// envelopes, and clears the stored session on HTTP `401`.
class ApiClient {
  ApiClient({
    String? baseUrl,
    http.Client? httpClient,
    TokenStore? tokenStore,
    this.onUnauthorized,
  }) : baseUrl = (baseUrl ?? AppConfig.apiBaseUrl).replaceAll(RegExp(r'/+$'), ''),
       _http = httpClient ?? http.Client(),
       tokenStore = tokenStore ?? SecureTokenStore();

  final String baseUrl;
  final http.Client _http;
  final TokenStore tokenStore;
  Future<void> Function()? onUnauthorized;

  Uri _buildUri(String path, [Map<String, dynamic>? query]) {
    final normalizedPath = path.startsWith('/') ? path : '/$path';
    final uri = Uri.parse('$baseUrl$normalizedPath');
    if (query == null || query.isEmpty) return uri;

    final cleanQuery = <String, String>{};
    query.forEach((key, value) {
      if (value != null && value.toString().trim().isNotEmpty) {
        cleanQuery[key] = value.toString();
      }
    });

    return uri.replace(queryParameters: cleanQuery.isEmpty ? null : cleanQuery);
  }

  Future<Map<String, String>> _headers() async {
    final token = await tokenStore.readToken();
    return {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (token != null && token.isNotEmpty) 'Authorization': 'Bearer $token',
    };
  }

  Future<Map<String, dynamic>> get(
    String path, {
    Map<String, dynamic>? query,
  }) async {
    return _send(
      () async => _http
          .get(_buildUri(path, query), headers: await _headers())
          .timeout(AppConfig.receiveTimeout),
    );
  }

  Future<Map<String, dynamic>> post(
    String path, {
    Map<String, dynamic>? body,
    bool skipAuthClearOn401 = false,
  }) async {
    return _send(
      () async => _http
          .post(
            _buildUri(path),
            headers: await _headers(),
            body: body == null ? null : jsonEncode(body),
          )
          .timeout(AppConfig.receiveTimeout),
      skipAuthClearOn401: skipAuthClearOn401,
    );
  }

  Future<Map<String, dynamic>> patch(
    String path, {
    Map<String, dynamic>? body,
  }) async {
    return _send(
      () async => _http
          .patch(
            _buildUri(path),
            headers: await _headers(),
            body: body == null ? null : jsonEncode(body),
          )
          .timeout(AppConfig.receiveTimeout),
    );
  }

  Future<Map<String, dynamic>> delete(
    String path, {
    Map<String, dynamic>? body,
  }) async {
    return _send(
      () async => _http
          .delete(
            _buildUri(path),
            headers: await _headers(),
            body: body == null ? null : jsonEncode(body),
          )
          .timeout(AppConfig.receiveTimeout),
    );
  }

  Future<Map<String, dynamic>> _send(
    Future<http.Response> Function() request, {
    bool skipAuthClearOn401 = false,
  }) async {
    http.Response response;
    try {
      response = await request();
    } on SocketException {
      throw ApiException(
        code: 'NETWORK_ERROR',
        message: 'គ្មានការតភ្ជាប់អ៊ីនធឺណិត ឬមិនអាចភ្ជាប់ទៅម៉ាស៊ីនមេបានទេ',
      );
    } on TimeoutException {
      throw ApiException(
        code: 'TIMEOUT',
        message: 'ការតភ្ជាប់អស់ពេលកំណត់ សូមសាកល្បងម្តងទៀត',
      );
    } catch (_) {
      throw ApiException(
        code: 'NETWORK_ERROR',
        message: 'មិនអាចតភ្ជាប់ទៅម៉ាស៊ីនមេបានទេ សូមសាកល្បងម្តងទៀត',
      );
    }

    Map<String, dynamic> decoded = {};
    if (response.bodyBytes.isNotEmpty) {
      try {
        final rawBody = utf8.decode(response.bodyBytes, allowMalformed: true);
        final raw = jsonDecode(rawBody);
        if (raw is Map<String, dynamic>) {
          decoded = raw;
        }
      } catch (_) {
        // Non-JSON error body handled below.
      }
    }

    if (response.statusCode == 401 && !skipAuthClearOn401) {
      await tokenStore.clearToken();
      if (onUnauthorized != null) {
        await onUnauthorized!();
      }
    }

    if (response.statusCode >= 200 &&
        response.statusCode < 300 &&
        decoded['success'] != false) {
      return decoded;
    }

    final errorObj = decoded['error'];
    String errorMessage = 'មានបញ្ហាបច្ចេកទេស សូមសាកល្បងម្តងទៀត';
    String? errorCode;
    var details = <Map<String, dynamic>>[];

    if (errorObj is Map<String, dynamic>) {
      if (errorObj['message'] is String &&
          (errorObj['message'] as String).isNotEmpty) {
        errorMessage = errorObj['message'] as String;
      }
      if (errorObj['code'] is String) {
        errorCode = errorObj['code'] as String;
      }
      if (errorObj['details'] is List) {
        details = (errorObj['details'] as List)
            .whereType<Map<String, dynamic>>()
            .toList();
      }
    } else if (decoded['message'] is String &&
        (decoded['message'] as String).isNotEmpty) {
      errorMessage = decoded['message'] as String;
    }

    throw ApiException(
      statusCode: response.statusCode,
      code: errorCode,
      message: errorMessage,
      details: details,
    );
  }
}
