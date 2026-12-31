import 'package:dio/dio.dart';

import '../api/api_exception.dart';
import '../api/envelope.dart';
import '../models/order_models.dart';

/// Commandes client : checkout, historique, détail, annulation,
/// relance de commande, paiement, reçu.
class OrderRepository {
  const OrderRepository(this._dio);

  final Dio _dio;

  /// POST /orders/checkout — finalise le panier en commandes (1/boutique).
  /// Retourne les commandes créées + les paiements initiés.
  Future<CheckoutResult> checkout(CheckoutPayload payload) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/orders/checkout',
        data: payload.toJson(),
      );
      final parsed = envelopeData(res, CheckoutResult.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /orders — historique paginé (optionnel : filtre `status`).
  Future<PageResult<Order>> orders({
    String? status,
    int page = 1,
    int perPage = 15,
  }) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>(
        '/orders',
        queryParameters: {
          if (status != null) 'status': status,
          'page': page,
          'per_page': perPage,
        },
      );
      final parsed = envelopeData(
        res,
        (json) => PageResult.parse(json, Order.fromJson),
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /orders/{id} — détail complet avec historique de statuts.
  Future<Order> order(int id) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/orders/$id');
      final parsed = envelopeData(res, Order.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// POST /orders/{id}/cancel — annulation (payload optionnel : reason).
  Future<Order> cancel(int id, {String? reason}) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/orders/$id/cancel',
        data: {if (reason != null) 'reason': reason},
      );
      final parsed = envelopeData(res, Order.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// POST /orders/{id}/reorder — recrée le panier depuis la commande.
  Future<CheckoutResult> reorder(int id) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/orders/$id/reorder',
      );
      return envelopeData(res, (json) {
        final map = json as Map<String, dynamic>;
        return CheckoutResult(
          orders: [
            for (final o in (map['orders'] as List? ?? const []))
              if (o is Map<String, dynamic>) Order.fromJson(o),
          ],
          ordersCount: map['orders_count'] as int? ?? 0,
        );
      });
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// POST /orders/{id}/pay — (ré)initie le paiement d'une commande.
  Future<InitiatedPayment> initiatePayment(int orderId) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/orders/$orderId/pay',
      );
      return envelopeData(res, (json) {
        final map = json as Map<String, dynamic>;
        final payment = map['payment'] ?? map['data'] ?? map;
        return InitiatedPayment.fromJson(
          payment is Map<String, dynamic> ? payment : const {},
        );
      });
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /orders/{id}/payment — statut du paiement.
  Future<Map<String, dynamic>> paymentStatus(int orderId) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>(
        '/orders/$orderId/payment',
      );
      final parsed = envelopeData(res, (json) => json as Map<String, dynamic>);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /orders/{id}/receipt — reçu de commande.
  Future<Map<String, dynamic>> receipt(int orderId) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>(
        '/orders/$orderId/receipt',
      );
      final parsed = envelopeData(res, (json) => json as Map<String, dynamic>);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }
}
