import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import 'api_config.dart';
import 'auth_interceptor.dart';
import 'guest_token_storage.dart';

const _storage = FlutterSecureStorage();

final secureStorageProvider = Provider<FlutterSecureStorage>((ref) => _storage);

final guestTokenStorageProvider = Provider<GuestTokenStorage>(
  (ref) => GuestTokenStorage(_storage),
);

/// Dio partagé : en-têtes JSON, Bearer token + refresh rotatif sur 401,
/// jeton invité (X-Guest-Token) pour le panier/checkout sans compte.
final dioProvider = Provider<Dio>((ref) {
  final dio = Dio(
    BaseOptions(
      baseUrl: ApiConfig.baseUrl,
      connectTimeout: ApiConfig.connectTimeout,
      receiveTimeout: ApiConfig.receiveTimeout,
      headers: const {'Accept': 'application/json'},
    ),
  );

  final auth = AuthInterceptor(_storage, dio);
  dio.interceptors.add(auth);

  // Jeton invité pour les endpoints panier/checkout sans compte.
  dio.interceptors.add(
    InterceptorsWrapper(
      onRequest: (options, handler) async {
        final isAuth = options.path.contains('/auth/');
        if (!isAuth && !await auth.isAuthenticated) {
          options.headers['X-Guest-Token'] =
              await ref.read(guestTokenStorageProvider).token();
        }
        handler.next(options);
      },
    ),
  );

  ref.onDispose(dio.close);
  return dio;
});
