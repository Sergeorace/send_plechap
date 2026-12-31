import 'package:dio/dio.dart';

import '../api/api_exception.dart';
import '../api/envelope.dart';
import '../models/account_models.dart';
import '../models/address_models.dart';
import '../models/auth_models.dart';

/// Compte client : profil, adresses, notifications, avis, support.
class AccountRepository {
  const AccountRepository(this._dio);

  final Dio _dio;

  // ------------------------------------------------------------------
  // Profil
  // ------------------------------------------------------------------

  /// GET /me — profil courant.
  Future<AuthUser> me() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/me');
      final parsed = envelopeData(res, AuthUser.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// PATCH /me — mise à jour du profil.
  Future<AuthUser> updateMe({String? name, String? email, String? locale}) async {
    try {
      final res = await _dio.patch<Map<String, dynamic>>(
        '/me',
        data: {
          if (name != null) 'name': name,
          if (email != null) 'email': email,
          if (locale != null) 'preferred_locale': locale,
        }..removeWhere((_, v) => v == null),
      );
      final parsed = envelopeData(res, AuthUser.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// PUT /me/pin — définit le code PIN de confirmation.
  Future<void> setPin(String pin) async {
    try {
      await _dio.put<void>('/me/pin', data: {'pin': pin});
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /me/roles — rôles disponibles (client, commerçant, livreur…).
  Future<List<AuthRole>> roles() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/me/roles');
      final parsed = envelopeData(
        res,
        (json) => [
          for (final r in (json as List? ?? const []))
            if (r is Map<String, dynamic>) AuthRole.fromJson(r),
        ],
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// POST /me/roles/{role} — bascule vers un rôle (ex. devenir livreur).
  Future<void> switchRole(String roleSlug) async {
    try {
      await _dio.post<void>('/me/roles/$roleSlug');
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /me/devices — appareils connectés.
  Future<List<Map<String, dynamic>>> devices() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/me/devices');
      final parsed = envelopeData(
        res,
        (json) => [
          for (final d in (json as List? ?? const []))
            if (d is Map<String, dynamic>) d,
        ],
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// DELETE /me/devices/{id} — révoque un appareil.
  Future<void> revokeDevice(int deviceId) async {
    try {
      await _dio.delete<void>('/me/devices/$deviceId');
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// DELETE /me — suppression du compte (RGPD).
  Future<void> deleteAccount() async {
    try {
      await _dio.delete<void>('/me');
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  // ------------------------------------------------------------------
  // Adresses
  // ------------------------------------------------------------------

  /// GET /addresses — carnet d'adresses.
  Future<List<UserAddress>> addresses() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/addresses');
      final parsed = envelopeData(
        res,
        (json) => [
          for (final a in (json as List? ?? const []))
            if (a is Map<String, dynamic>) UserAddress.fromJson(a),
        ],
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// POST /addresses — crée une adresse.
  Future<UserAddress> createAddress(AddressPayload payload) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/addresses',
        data: payload.toJson(),
      );
      final parsed = envelopeData(res, UserAddress.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// PATCH /addresses/{id} — met à jour une adresse.
  Future<UserAddress> updateAddress(
    int id,
    Map<String, dynamic> fields,
  ) async {
    try {
      final res = await _dio.patch<Map<String, dynamic>>(
        '/addresses/$id',
        data: fields,
      );
      final parsed = envelopeData(res, UserAddress.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// DELETE /addresses/{id}.
  Future<void> deleteAddress(int id) async {
    try {
      await _dio.delete<void>('/addresses/$id');
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  // ------------------------------------------------------------------
  // Notifications
  // ------------------------------------------------------------------

  /// GET /notifications — centre de notifications (paginé).
  Future<PageResult<AppNotification>> notifications({
    bool unreadOnly = false,
    int page = 1,
    int perPage = 30,
  }) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>(
        '/notifications',
        queryParameters: {
          'unread_only': unreadOnly,
          'page': page,
          'per_page': perPage,
        },
      );
      final parsed = envelopeData(
        res,
        (json) => PageResult.parse(json, AppNotification.fromJson),
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// POST /notifications/{id}/read.
  Future<void> markNotificationRead(int id) async {
    try {
      await _dio.post<void>('/notifications/$id/read');
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// POST /notifications/read-all.
  Future<void> markAllNotificationsRead() async {
    try {
      await _dio.post<void>('/notifications/read-all');
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /notifications/preferences.
  Future<NotificationPreferences> notificationPreferences() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>(
        '/notifications/preferences',
      );
      final parsed = envelopeData(res, NotificationPreferences.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// PUT /notifications/preferences.
  Future<NotificationPreferences> updateNotificationPreferences(
    Map<String, dynamic> preferences,
  ) async {
    try {
      final res = await _dio.put<Map<String, dynamic>>(
        '/notifications/preferences',
        data: preferences,
      );
      final parsed = envelopeData(res, NotificationPreferences.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  // ------------------------------------------------------------------
  // Avis
  // ------------------------------------------------------------------

  /// GET /reviews/mine — avis déposés par l'utilisateur.
  Future<List<Review>> myReviews() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/reviews/mine');
      final parsed = envelopeData(
        res,
        (json) => [
          for (final r in (json as List? ?? const []))
            if (r is Map<String, dynamic>) Review.fromJson(r),
        ],
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /products/{id}/reviews — avis publics d'un produit.
  Future<List<Review>> productReviews(int productId) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>(
        '/products/$productId/reviews',
      );
      final parsed = envelopeData(
        res,
        (json) => [
          for (final r in (json as List? ?? const []))
            if (r is Map<String, dynamic>) Review.fromJson(r),
        ],
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// POST /orders/{id}/reviews — avis post-achat (livraison + produits).
  Future<void> reviewOrder(
    int orderId, {
    int? courierRating,
    int? shopRating,
    String? courierComment,
    String? shopComment,
    List<Map<String, dynamic>> productReviews = const [],
  }) async {
    try {
      await _dio.post<void>(
        '/orders/$orderId/reviews',
        data: {
          if (courierRating != null) 'courier_rating': courierRating,
          if (shopRating != null) 'shop_rating': shopRating,
          if (courierComment != null) 'courier_comment': courierComment,
          if (shopComment != null) 'shop_comment': shopComment,
          if (productReviews.isNotEmpty) 'product_reviews': productReviews,
        }..removeWhere((_, v) => v == null),
      );
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  // ------------------------------------------------------------------
  // Support
  // ------------------------------------------------------------------

  /// GET /support/faq — FAQ par profil.
  Future<List<Map<String, dynamic>>> faq({String? profile}) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>(
        '/support/faq',
        queryParameters: {if (profile != null) 'profile': profile},
      );
      final parsed = envelopeData(
        res,
        (json) => [
          for (final f in (json as List? ?? const []))
            if (f is Map<String, dynamic>) f,
        ],
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /support/tickets — mes tickets.
  Future<List<SupportTicket>> tickets() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/support/tickets');
      final parsed = envelopeData(
        res,
        (json) => [
          for (final t in (json as List? ?? const []))
            if (t is Map<String, dynamic>) SupportTicket.fromJson(t),
        ],
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// POST /support/tickets — ouvre un ticket.
  Future<SupportTicket> createTicket({
    required String subject,
    required String message,
    String? category,
    String? priority,
  }) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/support/tickets',
        data: {
          'subject': subject,
          'message': message,
          if (category != null) 'category': category,
          if (priority != null) 'priority': priority,
        }..removeWhere((_, v) => v == null),
      );
      final parsed = envelopeData(res, SupportTicket.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// POST /support/tickets/{id}/messages — réponse à un ticket.
  Future<void> replyTicket(int ticketId, String message) async {
    try {
      await _dio.post<void>(
        '/support/tickets/$ticketId/messages',
        data: {'message': message},
      );
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }
}
