/// Commandes, livraisons et checkout.
library;

class OrderItem {
  const OrderItem({
    required this.id,
    required this.title,
    required this.quantity,
    required this.unitPriceXof,
    required this.totalXof,
    this.variant,
  });

  final int id;
  final String title;
  final int quantity;
  final int unitPriceXof;
  final int totalXof;
  final Map<String, dynamic>? variant;

  factory OrderItem.fromJson(Map<String, dynamic> json) => OrderItem(
    id: json['id'] as int? ?? 0,
    title: json['title'] as String? ?? '',
    quantity: json['quantity'] as int? ?? 1,
    unitPriceXof: json['unit_price_xof'] as int? ?? 0,
    totalXof: json['total_xof'] as int? ?? 0,
    variant: (json['variant'] as Map?)?.cast<String, dynamic>() ??
        (json['variant_snapshot'] as Map?)?.cast<String, dynamic>(),
  );
}

class OrderStatusHistory {
  const OrderStatusHistory({
    this.fromStatus,
    required this.toStatus,
    this.actorType,
    this.note,
    this.createdAt,
  });

  final String? fromStatus;
  final String toStatus;
  final String? actorType;
  final String? note;
  final DateTime? createdAt;

  factory OrderStatusHistory.fromJson(Map<String, dynamic> json) =>
      OrderStatusHistory(
        fromStatus: json['from_status'] as String?,
        toStatus: json['to_status'] as String? ?? '',
        actorType: json['actor_type'] as String?,
        note: json['note'] as String?,
        createdAt: json['created_at'] != null
            ? DateTime.tryParse(json['created_at'] as String)
            : null,
      );
}

class Order {
  const Order({
    required this.id,
    required this.orderNumber,
    required this.status,
    this.paymentMethod,
    this.paymentStatus,
    this.subtotalXof = 0,
    this.deliveryFeeXof = 0,
    this.discountXof = 0,
    this.totalXof = 0,
    this.deliverySlot,
    this.deliveryMethod,
    this.notes,
    this.merchantConfirmDeadline,
    this.shopId,
    this.shopName,
    this.shopSlug,
    this.items = const [],
    this.deliveryAddress,
    this.statusHistory = const [],
    this.createdAt,
  });

  final int id;
  final String orderNumber;
  final String status;
  final String? paymentMethod;
  final String? paymentStatus;
  final int subtotalXof;
  final int deliveryFeeXof;
  final int discountXof;
  final int totalXof;
  final String? deliverySlot;
  final String? deliveryMethod;
  final String? notes;
  final DateTime? merchantConfirmDeadline;
  final int? shopId;
  final String? shopName;
  final String? shopSlug;
  final List<OrderItem> items;
  final Map<String, dynamic>? deliveryAddress;
  final List<OrderStatusHistory> statusHistory;
  final DateTime? createdAt;

  bool get isCancellable => const [
    'pending_merchant',
    'confirmed',
    'preparing',
  ].contains(status);

  factory Order.fromJson(Map<String, dynamic> json) => Order(
    id: json['id'] as int,
    orderNumber: json['order_number'] as String? ?? '',
    status: json['status'] as String? ?? 'pending_merchant',
    paymentMethod: json['payment_method'] as String?,
    paymentStatus: json['payment_status'] as String?,
    subtotalXof: json['subtotal_xof'] as int? ?? 0,
    deliveryFeeXof: json['delivery_fee_xof'] as int? ?? 0,
    discountXof: json['discount_xof'] as int? ?? 0,
    totalXof: json['total_xof'] as int? ?? 0,
    deliverySlot: json['delivery_slot'] as String?,
    deliveryMethod: json['delivery_method'] as String?,
    notes: json['notes'] as String?,
    merchantConfirmDeadline: json['merchant_confirm_deadline'] != null
        ? DateTime.tryParse(json['merchant_confirm_deadline'] as String)
        : null,
    shopId: json['shop'] is Map<String, dynamic>
        ? json['shop']['id'] as int?
        : null,
    shopName: json['shop'] is Map<String, dynamic>
        ? json['shop']['name'] as String?
        : null,
    shopSlug: json['shop'] is Map<String, dynamic>
        ? json['shop']['slug'] as String?
        : null,
    items: [
      for (final i in (json['items'] as List? ?? const []))
        if (i is Map<String, dynamic>) OrderItem.fromJson(i),
    ],
    deliveryAddress:
        (json['delivery_address'] as Map?)?.cast<String, dynamic>(),
    statusHistory: [
      for (final h in (json['status_history'] as List? ?? const []))
        if (h is Map<String, dynamic>) OrderStatusHistory.fromJson(h),
    ],
    createdAt: json['created_at'] != null
        ? DateTime.tryParse(json['created_at'] as String)
        : null,
  );
}

class InitiatedPayment {
  const InitiatedPayment({
    required this.provider,
    required this.status,
    required this.amountXof,
    this.reference,
    this.checkoutUrl,
  });

  final String provider;
  final String status;
  final int amountXof;
  final String? reference;
  final String? checkoutUrl;

  factory InitiatedPayment.fromJson(Map<String, dynamic> json) =>
      InitiatedPayment(
        provider: json['provider'] as String? ?? '',
        status: json['status'] as String? ?? 'pending',
        amountXof: json['amount_xof'] as int? ?? 0,
        reference: json['reference'] as String?,
        checkoutUrl: json['checkout_url'] as String? ??
            json['payment_url'] as String?,
      );
}

class CheckoutResult {
  const CheckoutResult({
    required this.orders,
    this.ordersCount = 0,
    this.payments = const [],
  });

  final List<Order> orders;
  final int ordersCount;
  final List<InitiatedPayment> payments;

  factory CheckoutResult.fromJson(Map<String, dynamic> json) =>
      CheckoutResult(
        orders: [
          for (final o in (json['orders'] as List? ?? const []))
            if (o is Map<String, dynamic>) Order.fromJson(o),
        ],
        ordersCount: json['orders_count'] as int? ?? 0,
        payments: [
          for (final p in (json['payments'] as List? ?? const []))
            if (p is Map<String, dynamic>) InitiatedPayment.fromJson(p),
        ],
      );
}

/// Payload de checkout — voir `CheckoutPayload` dans openapi.yaml.
class CheckoutPayload {
  const CheckoutPayload({
    this.addressId,
    this.cityId,
    this.neighborhoodId,
    this.landmark,
    this.details,
    this.latitude,
    this.longitude,
    this.placeCode,
    this.positionConfirmed,
    this.guestPhone,
    this.deliverySlot,
    this.deliveryMethod = 'standard',
    required this.paymentMethod,
    this.promoCode,
    this.notes,
    this.source = 'app',
    this.idempotencyKey,
  });

  final int? addressId;
  final int? cityId;
  final int? neighborhoodId;
  final String? landmark;
  final String? details;
  final double? latitude;
  final double? longitude;
  final String? placeCode;
  final bool? positionConfirmed;
  final String? guestPhone;
  final String? deliverySlot;
  final String deliveryMethod;
  final String paymentMethod;
  final String? promoCode;
  final String? notes;
  final String source;
  final String? idempotencyKey;

  Map<String, dynamic> toJson() => {
    'address_id': addressId,
    'city_id': cityId,
    'neighborhood_id': neighborhoodId,
    'landmark': landmark,
    'details': details,
    'latitude': latitude,
    'longitude': longitude,
    'place_code': placeCode,
    'position_confirmed': positionConfirmed,
    'guest_phone': guestPhone,
    'delivery_slot': deliverySlot,
    'delivery_method': deliveryMethod,
    'payment_method': paymentMethod,
    'promo_code': promoCode,
    'notes': notes,
    'source': source,
    'idempotency_key': idempotencyKey,
  }..removeWhere((_, v) => v == null);
}
