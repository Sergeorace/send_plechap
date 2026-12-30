import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'api_config.dart';

/// Shared Dio instance configured with the Pléchap base URL and timeouts.
/// Auth token injection is handled by the authentication feature once
/// implemented (interceptor on the `dioProvider` instance).
final dioProvider = Provider<Dio>((ref) {
  final dio = Dio(
    BaseOptions(
      baseUrl: ApiConfig.baseUrl,
      connectTimeout: ApiConfig.connectTimeout,
      receiveTimeout: ApiConfig.receiveTimeout,
      headers: const {'Accept': 'application/json'},
    ),
  );

  ref.onDispose(dio.close);
  return dio;
});
