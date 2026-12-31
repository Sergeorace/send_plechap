/// Catalogue : catégories, produits, boutiques, bannières.
library;

class Category {
  const Category({
    required this.id,
    required this.name,
    required this.slug,
    this.parentId,
    this.icon,
    this.imagePath,
    this.isActive = true,
    this.position = 0,
  });

  final int id;
  final String name;
  final String slug;
  final int? parentId;
  final String? icon;
  final String? imagePath;
  final bool isActive;
  final int position;

  factory Category.fromJson(Map<String, dynamic> json) => Category(
    id: json['id'] as int,
    name: json['name'] as String,
    slug: json['slug'] as String,
    parentId: json['parent_id'] as int?,
    icon: json['icon'] as String?,
    imagePath: json['image_path'] as String?,
    isActive: json['is_active'] as bool? ?? true,
    position: json['position'] as int? ?? 0,
  );
}

class Tag {
  const Tag({required this.id, required this.name, required this.slug});

  final int id;
  final String name;
  final String slug;

  factory Tag.fromJson(Map<String, dynamic> json) => Tag(
    id: json['id'] as int,
    name: json['name'] as String,
    slug: json['slug'] as String,
  );
}

class ProductPhoto {
  const ProductPhoto({required this.id, required this.url, this.isPrimary = false});

  final int id;
  final String url;
  final bool isPrimary;

  factory ProductPhoto.fromJson(Map<String, dynamic> json) => ProductPhoto(
    id: json['id'] as int,
    url: json['url'] as String? ?? json['path'] as String? ?? '',
    isPrimary: json['is_primary'] as bool? ?? false,
  );
}

class ProductVariant {
  const ProductVariant({
    required this.id,
    required this.name,
    this.attributes = const {},
    this.priceXof,
    this.stock = 0,
    this.photo,
  });

  final int id;
  final String name;
  final Map<String, dynamic> attributes;
  final int? priceXof;
  final int stock;
  final String? photo;

  factory ProductVariant.fromJson(Map<String, dynamic> json) => ProductVariant(
    id: json['id'] as int,
    name: json['name'] as String? ?? '',
    attributes:
        (json['attributes'] as Map?)?.cast<String, dynamic>() ?? const {},
    priceXof: json['price_xof'] as int?,
    stock: json['stock'] as int? ?? 0,
    photo: json['photo'] as String?,
  );
}

class ProductShop {
  const ProductShop({
    required this.id,
    required this.name,
    required this.slug,
    this.logo,
    this.isVerified = false,
  });

  final int id;
  final String name;
  final String slug;
  final String? logo;
  final bool isVerified;

  factory ProductShop.fromJson(Map<String, dynamic> json) => ProductShop(
    id: json['id'] as int,
    name: json['name'] as String? ?? '',
    slug: json['slug'] as String? ?? '',
    logo: json['logo'] as String?,
    isVerified: json['is_verified'] as bool? ?? false,
  );
}

class ProductCategoryRef {
  const ProductCategoryRef({
    required this.id,
    required this.name,
    required this.slug,
  });

  final int id;
  final String name;
  final String slug;

  factory ProductCategoryRef.fromJson(Map<String, dynamic> json) =>
      ProductCategoryRef(
        id: json['id'] as int,
        name: json['name'] as String? ?? '',
        slug: json['slug'] as String? ?? '',
      );
}

class Product {
  const Product({
    required this.id,
    required this.title,
    this.description,
    required this.priceXof,
    this.promoPriceXof,
    this.effectivePriceXof,
    this.promoActive = false,
    this.condition,
    this.packageSize,
    this.status = 'published',
    this.stock = 0,
    this.photos = const [],
    this.primaryPhoto,
    this.variants = const [],
    this.category,
    this.shop,
    this.tags = const [],
    this.ratingAverage,
    this.reviewsCount,
    this.createdAt,
  });

  final int id;
  final String title;
  final String? description;
  final int priceXof;
  final int? promoPriceXof;
  final int? effectivePriceXof;
  final bool promoActive;
  final String? condition;
  final String? packageSize;
  final String status;
  final int stock;
  final List<ProductPhoto> photos;
  final String? primaryPhoto;
  final List<ProductVariant> variants;
  final ProductCategoryRef? category;
  final ProductShop? shop;
  final List<Tag> tags;
  final double? ratingAverage;
  final int? reviewsCount;
  final DateTime? createdAt;

  bool get hasVariants => variants.isNotEmpty;

  int get displayPrice => effectivePriceXof ?? promoPriceXof ?? priceXof;

  factory Product.fromJson(Map<String, dynamic> json) => Product(
    id: json['id'] as int,
    title: json['title'] as String? ?? '',
    description: json['description'] as String?,
    priceXof: json['price_xof'] as int? ?? 0,
    promoPriceXof: json['promo_price_xof'] as int?,
    effectivePriceXof: json['effective_price_xof'] as int?,
    promoActive: json['promo_active'] as bool? ?? false,
    condition: json['condition'] as String?,
    packageSize: json['package_size'] as String?,
    status: json['status'] as String? ?? 'published',
    stock: json['stock'] as int? ?? 0,
    photos: [
      for (final p in (json['photos'] as List? ?? const []))
        if (p is Map<String, dynamic>) ProductPhoto.fromJson(p),
    ],
    primaryPhoto: json['primary_photo'] as String?,
    variants: [
      for (final v in (json['variants'] as List? ?? const []))
        if (v is Map<String, dynamic>) ProductVariant.fromJson(v),
    ],
    category: json['category'] is Map<String, dynamic>
        ? ProductCategoryRef.fromJson(json['category'] as Map<String, dynamic>)
        : null,
    shop: json['shop'] is Map<String, dynamic>
        ? ProductShop.fromJson(json['shop'] as Map<String, dynamic>)
        : null,
    tags: [
      for (final t in (json['tags'] as List? ?? const []))
        if (t is Map<String, dynamic>) Tag.fromJson(t),
    ],
    ratingAverage: (json['rating_average'] as num?)?.toDouble(),
    reviewsCount: json['reviews_count'] as int?,
    createdAt: json['created_at'] != null
        ? DateTime.tryParse(json['created_at'] as String)
        : null,
  );
}

class Shop {
  const Shop({
    required this.id,
    required this.name,
    required this.slug,
    this.description,
    this.logo,
    this.banner,
    this.phone,
    this.whatsapp,
    this.status = 'active',
    this.isVerified = false,
    this.isOpen,
    this.pickupAddress,
    this.pickupLandmark,
    this.city,
    this.neighborhood,
    this.ratingAverage,
    this.productsCount,
    this.welcomeMessage,
    this.socialLinks,
    this.createdAt,
  });

  final int id;
  final String name;
  final String slug;
  final String? description;
  final String? logo;
  final String? banner;
  final String? phone;
  final String? whatsapp;
  final String status;
  final bool isVerified;
  final bool? isOpen;
  final String? pickupAddress;
  final String? pickupLandmark;
  final String? city;
  final String? neighborhood;
  final double? ratingAverage;
  final int? productsCount;
  final String? welcomeMessage;
  final Map<String, dynamic>? socialLinks;
  final DateTime? createdAt;

  factory Shop.fromJson(Map<String, dynamic> json) => Shop(
    id: json['id'] as int,
    name: json['name'] as String? ?? '',
    slug: json['slug'] as String? ?? '',
    description: json['description'] as String?,
    logo: json['logo'] as String?,
    banner: json['banner'] as String?,
    phone: json['phone'] as String?,
    whatsapp: json['whatsapp'] as String?,
    status: json['status'] as String? ?? 'active',
    isVerified: json['is_verified'] as bool? ?? false,
    isOpen: json['is_open'] as bool?,
    pickupAddress: json['pickup_address'] as String?,
    pickupLandmark: json['pickup_landmark'] as String?,
    city: json['city'] as String?,
    neighborhood: json['neighborhood'] as String?,
    ratingAverage: (json['rating_average'] as num?)?.toDouble(),
    productsCount: json['products_count'] as int?,
    welcomeMessage: json['welcome_message'] as String?,
    socialLinks:
        (json['social_links'] as Map?)?.cast<String, dynamic>(),
    createdAt: json['created_at'] != null
        ? DateTime.tryParse(json['created_at'] as String)
        : null,
  );
}

class Banner {
  const Banner({
    required this.id,
    required this.title,
    this.imagePath,
    this.link,
    this.position = 'home_hero',
    this.positionOrder = 0,
  });

  final int id;
  final String title;
  final String? imagePath;
  final String? link;
  final String position;
  final int positionOrder;

  factory Banner.fromJson(Map<String, dynamic> json) => Banner(
    id: json['id'] as int,
    title: json['title'] as String? ?? '',
    imagePath: json['image_path'] as String?,
    link: json['link'] as String?,
    position: json['position'] as String? ?? 'home_hero',
    positionOrder: json['position_order'] as int? ?? 0,
  );
}

class DeliveryTariff {
  const DeliveryTariff({
    required this.id,
    this.zoneId,
    this.method = 'standard',
    required this.feeXof,
    this.freeDeliveryThresholdXof,
    this.feePayer = 'client',
    this.zoneName,
    this.zoneSlug,
  });

  final int id;
  final int? zoneId;
  final String method;
  final int feeXof;
  final int? freeDeliveryThresholdXof;
  final String feePayer;
  final String? zoneName;
  final String? zoneSlug;

  factory DeliveryTariff.fromJson(Map<String, dynamic> json) => DeliveryTariff(
    id: json['id'] as int,
    zoneId: json['zone_id'] as int?,
    method: json['method'] as String? ?? 'standard',
    feeXof: json['fee_xof'] as int? ?? 0,
    freeDeliveryThresholdXof: json['free_delivery_threshold_xof'] as int?,
    feePayer: json['fee_payer'] as String? ?? 'client',
    zoneName: json['zone'] is Map<String, dynamic>
        ? (json['zone']['name'] as String?)
        : null,
    zoneSlug: json['zone'] is Map<String, dynamic>
        ? (json['zone']['slug'] as String?)
        : null,
  );
}

class HomeData {
  const HomeData({
    this.banners = const [],
    this.categories = const [],
    this.featuredProducts = const [],
    this.newShops = const [],
    this.availableCouriersCount = 0,
    this.deliveryTariffs = const [],
  });

  final List<Banner> banners;
  final List<Category> categories;
  final List<Product> featuredProducts;
  final List<Shop> newShops;
  final int availableCouriersCount;
  final List<DeliveryTariff> deliveryTariffs;

  factory HomeData.fromJson(Map<String, dynamic> json) => HomeData(
    banners: [
      for (final b in (json['banners'] as List? ?? const []))
        if (b is Map<String, dynamic>) Banner.fromJson(b),
    ],
    categories: [
      for (final c in (json['categories'] as List? ?? const []))
        if (c is Map<String, dynamic>) Category.fromJson(c),
    ],
    featuredProducts: [
      for (final p in (json['featured_products'] as List? ?? const []))
        if (p is Map<String, dynamic>) Product.fromJson(p),
    ],
    newShops: [
      for (final s in (json['new_shops'] as List? ?? const []))
        if (s is Map<String, dynamic>) Shop.fromJson(s),
    ],
    availableCouriersCount: json['available_couriers_count'] as int? ?? 0,
    deliveryTariffs: [
      for (final t in (json['delivery_tariffs'] as List? ?? const []))
        if (t is Map<String, dynamic>) DeliveryTariff.fromJson(t),
    ],
  );
}

class InfoPageRef {
  const InfoPageRef({
    required this.slug,
    required this.title,
    this.type,
    this.locale,
  });

  final String slug;
  final String title;
  final String? type;
  final String? locale;

  factory InfoPageRef.fromJson(Map<String, dynamic> json) => InfoPageRef(
    slug: json['slug'] as String,
    title: json['title'] as String? ?? '',
    type: json['type'] as String?,
    locale: json['locale'] as String?,
  );
}
