import 'package:dio/dio.dart';

import '../api/api_exception.dart';
import '../api/envelope.dart';
import '../models/cart_models.dart';

/// Panier multi-boutiques — public (invité via X-Guest-Token) ou compte.
class CartRepository {
  const CartRepository(this._dio);

  final Dio _dio;

  /// GET /cart — contenu du panier courant.
  Future<Cart> show() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/cart');
      final parsed = envelopeData(res, Cart.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// POST /cart/items — ajout (product_id, variant_id?, quantity).
  Future<Cart> addItem({
    required int productId,
    int? variantId,
    required int quantity,
  }) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/cart/items',
        data: {
          'product_id': productId,
          'variant_id': variantId,
          'quantity': quantity,
        }..removeWhere((_, v) => v == null),
      );
      final parsed = envelopeData(res, Cart.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// PATCH /cart/items/{item} — modifier la quantité.
  Future<Cart> updateItem(int itemId, int quantity) async {
    try {
      final res = await _dio.patch<Map<String, dynamic>>(
        '/cart/items/$itemId',
        data: {'quantity': quantity},
      );
      final parsed = envelopeData(res, Cart.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// DELETE /cart/items/{item} — retirer une ligne.
  Future<Cart> removeItem(int itemId) async {
    try {
      final res = await _dio.delete<Map<String, dynamic>>(
        '/cart/items/$itemId',
      );
      final parsed = envelopeData(res, Cart.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// DELETE /cart — vider le panier.
  Future<void> clear() async {
    try {
      await _dio.delete<void>('/cart');
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }
}
