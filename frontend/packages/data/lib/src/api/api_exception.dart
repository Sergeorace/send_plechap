/// Erreur API normalisée — code + message du serveur.
library;

import 'package:dio/dio.dart';

class ApiException implements Exception {
  const ApiException({
    required this.code,
    required this.message,
    this.statusCode,
    this.details,
  });

  final String code;
  final String message;
  final int? statusCode;
  final Map<String, dynamic>? details;

  bool get isUnauthorized => statusCode == 401;
  bool get isForbidden => statusCode == 403;
  bool get isNotFound => statusCode == 404;
  bool get isValidation => statusCode == 422;
  bool get isNetwork => code == 'network_error';

  factory ApiException.fromDioException(DioException e) {
    final response = e.response;
    if (response == null) {
      return ApiException(
        code: 'network_error',
        message: 'Impossible de joindre le serveur. Vérifiez votre connexion.',
        statusCode: null,
      );
    }

    final body = response.data;
    if (body is Map<String, dynamic>) {
      final error = body['error'];
      if (error is Map<String, dynamic>) {
        return ApiException(
          code: error['code'] as String? ?? 'unknown',
          message: error['message'] as String? ?? 'Erreur serveur.',
          statusCode: response.statusCode,
          details: (error['details'] as Map?)?.cast<String, dynamic>(),
        );
      }
      // Erreurs de validation Laravel : { message, errors }
      if (body['errors'] is Map) {
        return ApiException(
          code: 'validation_failed',
          message: body['message'] as String? ?? 'Données invalides.',
          statusCode: response.statusCode,
          details: (body['errors'] as Map).cast<String, dynamic>(),
        );
      }
    }

    return ApiException(
      code: 'http_${response.statusCode}',
      message: 'Erreur ${response.statusCode}.',
      statusCode: response.statusCode,
    );
  }

  @override
  String toString() => 'ApiException($code, $statusCode): $message';
}
