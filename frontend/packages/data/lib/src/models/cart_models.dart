/// Panier multi-boutiques.
library;

import 'catalog_models.dart';

class CartItem {
  const CartItem({
    required this.id,
    required this.productId,
    this.variantId,
    this.title,
    this.variant,
    this.photo,
    required this.quantity,
    required this.unitPriceXof,
    required this.totalXof,
    this.availableStock,
  });

  final int id;
  final int productId;
  final int? variantId;
  final String? title;
  final Map<String, dynamic>? variant;
  final String? photo;
  final int quantity;
  final int unitPriceXof;
  final int totalXof;
  final int? availableStock;

  String get variantLabel {
    final name = variant?['name'];
    if (name is String && name.isNotEmpty) return name;
    final attrs = variant?['attributes'];
    if (attrs is Map) return attrs.values.join(' / ');
    return '';
  }

  factory CartItem.fromJson(Map<String, dynamic> json) => CartItem(
    id: json['id'] as int,
    productId: json['product_id'] as int? ?? 0,
    variantId: json['variant_id'] as int?,
    title: json['title'] as String?,
    variant: (json['variant'] as Map?)?.cast<String, dynamic>(),
    photo: json['photo'] as String?,
    quantity: json['quantity'] as int? ?? 1,
    unitPriceXof: json['unit_price_xof'] as int? ?? 0,
    totalXof: json['total_xof'] as int? ?? 0,
    availableStock: json['available_stock'] as int?,
  );
}

class CartGroup {
  const CartGroup({
    this.shop,
    this.items = const [],
    this.subtotalXof = 0,
  });

  final ProductShop? shop;
  final List<CartItem> items;
  final int subtotalXof;

  factory CartGroup.fromJson(Map<String, dynamic> json) => CartGroup(
    shop: json['shop'] is Map<String, dynamic>
        ? ProductShop.fromJson(json['shop'] as Map<String, dynamic>)
        : null,
    items: [
      for (final i in (json['items'] as List? ?? const []))
        if (i is Map<String, dynamic>) CartItem.fromJson(i),
    ],
    subtotalXof: json['subtotal_xof'] as int? ?? 0,
  );
}

class Cart {
  const Cart({
    this.cartId,
    this.guest = true,
    this.groups = const [],
    this.itemsCount = 0,
    this.totalXof = 0,
  });

  final int? cartId;
  final bool guest;
  final List<CartGroup> groups;
  final int itemsCount;
  final int totalXof;

  bool get isEmpty => itemsCount == 0;

  factory Cart.fromJson(Map<String, dynamic> json) => Cart(
    cartId: json['cart_id'] as int?,
    guest: json['guest'] as bool? ?? true,
    groups: [
      for (final g in (json['groups'] as List? ?? const []))
        if (g is Map<String, dynamic>) CartGroup.fromJson(g),
    ],
    itemsCount: json['items_count'] as int? ?? 0,
    totalXof: json['total_xof'] as int? ?? 0,
  );
}
