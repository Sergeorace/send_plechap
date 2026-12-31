import 'package:dio/dio.dart';

import '../api/api_exception.dart';
import '../api/envelope.dart';
import '../models/auth_models.dart';

/// Authentification : OTP téléphone, tokens rotatifs, session.
class AuthRepository {
  const AuthRepository(this._dio);

  final Dio _dio;

  /// POST /auth/otp/request — envoie le code OTP (SMS).
  Future<OtpRequestResult> requestOtp(String phone, {String purpose = 'login'}) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/auth/otp/request',
        data: {'phone': phone, 'purpose': purpose},
      );
      final parsed = envelopeData(res, OtpRequestResult.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// POST /auth/otp/verify — vérifie le code, connecte ou crée le compte.
  Future<AuthSession> verifyOtp({
    required String phone,
    required String code,
    String? name,
    String? email,
    String? deviceId,
    String? deviceName,
    String? platform,
    String? fcmToken,
  }) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/auth/otp/verify',
        data: {
          'phone': phone,
          'code': code,
          if (name != null) 'name': name,
          if (email != null) 'email': email,
          if (deviceId != null) 'device_id': deviceId,
          if (deviceName != null) 'device_name': deviceName,
          if (platform != null) 'platform': platform,
          if (fcmToken != null) 'fcm_token': fcmToken,
        }..removeWhere((_, v) => v == null),
      );
      return envelopeData(res, (json) {
        final map = json as Map<String, dynamic>;
        return AuthSession(
          user: AuthUser.fromJson(map['user'] as Map<String, dynamic>),
          tokens: TokenPair.fromJson(map['tokens'] as Map<String, dynamic>),
          accountCreated: map['account_created'] as bool? ?? false,
        );
      });
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// POST /auth/logout — révoque l'access token courant.
  Future<void> logout() async {
    try {
      await _dio.post<void>('/auth/logout');
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// POST /auth/logout-all — déconnecte tous les appareils.
  Future<void> logoutAll() async {
    try {
      await _dio.post<void>('/auth/logout-all');
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }
}
