import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';

import 'core/api_client.dart';
import 'core/app_theme.dart';
import 'core/router.dart';
import 'providers/auth_provider.dart';
import 'services/auth_service.dart';
import 'services/sms_api_service.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();

  final apiClient = ApiClient();
  final authService = AuthService(apiClient);
  final smsApiService = SmsApiService(apiClient);
  final authProvider = AuthProvider(
    authService: authService,
    apiService: smsApiService,
    apiClient: apiClient,
  )..initialize();

  runApp(
    SmsMobileApp(
      apiClient: apiClient,
      smsApiService: smsApiService,
      authProvider: authProvider,
    ),
  );
}

class SmsMobileApp extends StatefulWidget {
  const SmsMobileApp({
    super.key,
    required this.apiClient,
    required this.smsApiService,
    required this.authProvider,
  });

  final ApiClient apiClient;
  final SmsApiService smsApiService;
  final AuthProvider authProvider;

  @override
  State<SmsMobileApp> createState() => _SmsMobileAppState();
}

class _SmsMobileAppState extends State<SmsMobileApp> {
  late final GoRouter _router;

  @override
  void initState() {
    super.initState();
    _router = createAppRouter(widget.authProvider);
  }

  @override
  void dispose() {
    _router.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return MultiProvider(
      providers: [
        Provider<ApiClient>.value(value: widget.apiClient),
        Provider<SmsApiService>.value(value: widget.smsApiService),
        ChangeNotifierProvider<AuthProvider>.value(value: widget.authProvider),
      ],
      child: MaterialApp.router(
        title: 'ប្រព័ន្ធគ្រប់គ្រងសាលា',
        debugShowCheckedModeBanner: false,
        theme: AppTheme.lightTheme,
        routerConfig: _router,
      ),
    );
  }
}
