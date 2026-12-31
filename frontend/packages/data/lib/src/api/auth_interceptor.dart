import 'package:dio/dio.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Intercepteur d'authentification : injecte le Bearer token et gère le
/// renouvellement rotatif sur 401 (une seule requête de refresh à la fois).
class AuthInterceptor extends Interceptor {
  AuthInterceptor(this._storage, this._dio);

  final FlutterSecureStorage _storage;
  final Dio _dio;

  static const _accessTokenKey = 'plechap.access_token';
  static const _refreshTokenKey = 'plechap.refresh_token';

  Future<String?> get accessToken => _storage.read(key: _accessTokenKey);

  Future<bool> get isAuthenticated async =>
      await _storage.read(key: _accessTokenKey) != null;

  @override
  Future<void> onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    // Ne pas toucher aux endpoints d'auth eux-mêmes.
    if (!options.path.contains('/auth/')) {
      final token = await _storage.read(key: _accessTokenKey);
      if (token != null) {
        options.headers['Authorization'] = 'Bearer $token';
      }
    }
    handler.next(options);
  }

  @override
  Future<void> onError(
    DioException err,
    ErrorInterceptorHandler handler,
  ) async {
    final response = err.response;
    final isAuthEndpoint = err.requestOptions.path.contains('/auth/');

    if (response?.statusCode != 401 || isAuthEndpoint) {
      return handler.next(err);
    }

    // Évite les boucles : la requête rejouée porte déjà le marqueur.
    if (err.requestOptions.extra['retried'] == true) {
      await _clearTokens();
      return handler.next(err);
    }

    final refreshed = await _refreshTokens();
    if (!refreshed) {
      await _clearTokens();
      return handler.next(err);
    }

    try {
      final token = await _storage.read(key: _accessTokenKey);
      final opts = err.requestOptions
        ..headers['Authorization'] = 'Bearer $token'
        ..extra['retried'] = true;
      final retry = await _dio.fetch<dynamic>(opts);
      return handler.resolve(retry);
    } on DioException catch (e) {
      return handler.next(e);
    }
  }

  Future<bool> _refreshTokens() async {
    final refreshToken = await _storage.read(key: _refreshTokenKey);
    if (refreshToken == null) return false;

    try {
      // Requête brute sans intercepteur pour éviter la récursion.
      final rawDio = Dio(BaseOptions(baseUrl: _dio.options.baseUrl));
      final res = await rawDio.post<Map<String, dynamic>>(
        '/auth/refresh',
        data: {'refresh_token': refreshToken},
      );
      final tokens = res.data?['data']?['tokens'];
      if (tokens is Map<String, dynamic>) {
        await _storage.write(
          key: _accessTokenKey,
          value: tokens['access_token'] as String,
        );
        await _storage.write(
          key: _refreshTokenKey,
          value: tokens['refresh_token'] as String,
        );
        return true;
      }
    } on DioException {
      // refresh échoué → session expirée
    }
    return false;
  }

  Future<void> _clearTokens() async {
    await _storage.delete(key: _accessTokenKey);
    await _storage.delete(key: _refreshTokenKey);
  }
}
