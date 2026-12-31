import 'dart:convert';

import 'package:http/http.dart' as http;

class ApiException implements Exception {
  ApiException(this.statusCode, this.message);

  final int statusCode;
  final String message;

  @override
  String toString() => 'ApiException($statusCode): $message';
}

class ApiClient {
  ApiClient({http.Client? client})
      : _client = client ?? http.Client(),
        _baseUrl = const String.fromEnvironment(
          'API_BASE',
          defaultValue: 'http://127.0.0.1:8000/api/v1',
        );

  final http.Client _client;
  final String _baseUrl;

  Future<Map<String, dynamic>> _get(String path, {Map<String, String>? query}) async {
    final uri = Uri.parse('$_baseUrl$path').replace(queryParameters: query);
    final response = await _client.get(uri).timeout(const Duration(seconds: 15));
    return _handle(response);
  }

  Future<Map<String, dynamic>> _post(String path, Map<String, dynamic> body) async {
    final response = await _client
        .post(
          Uri.parse('$_baseUrl$path'),
          headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
          body: jsonEncode(body),
        )
        .timeout(const Duration(seconds: 15));
    return _handle(response);
  }

  Map<String, dynamic> _handle(http.Response response) {
    final decoded = _decode(response.body);
    if (response.statusCode >= 400) {
      throw ApiException(response.statusCode, _message(decoded));
    }
    final data = decoded['data'];
    if (data is Map<String, dynamic>) return data;
    if (data is Map) return Map<String, dynamic>.from(data);
    return const {};
  }

  Future<Map<String, dynamic>> requestOtp(String phone) =>
      _post('/auth/otp/request', {'phone': phone});

  Future<Map<String, dynamic>> verifyOtp(String phone, String code, {String? name}) => _post('/auth/otp/verify', {
        'phone': phone,
        'code': code,
        if (name != null && name.isNotEmpty) 'name': name,
      });

  Future<Home> home() async => Home.fromJson(await _get('/home'));

  Future<List<Product>> products({
    String? q,
    String? category,
    String? shop,
    int perPage = 30,
  }) async {
    final query = <String, String>{'per_page': '$perPage'};
    if (q != null && q.isNotEmpty) {
      query['q'] = q;
    }
    if (category != null && category.isNotEmpty) {
      query['category'] = category;
    }
    if (shop != null && shop.isNotEmpty) {
      query['shop'] = shop;
    }

    final data = await _get('/catalog/products', query: query);
    final items = data['items'] as List<dynamic>? ?? data['data'] as List<dynamic>? ?? const [];
    return items
        .whereType<Map<String, dynamic>>()
        .map(Product.fromJson)
        .toList();
  }

  Future<Product> product(int id) async => Product.fromJson(await _get('/catalog/products/$id'));

  Future<Tracking> tracking(String code) async => Tracking.fromJson(await _get('/track/$code'));

  Map<String, dynamic> _decode(String body) {
    try {
      return jsonDecode(body) as Map<String, dynamic>;
    } catch (_) {
      return {'data': <String, dynamic>{}, 'message': 'Réponse invalide du serveur'};
    }
  }

  String _message(Map<String, dynamic> decoded) {
    final message = decoded['message'];
    if (message is String && message.isNotEmpty) return message;
    return 'Erreur réseau';
  }
}

class Home {
  Home({
    required this.banners,
    required this.categories,
    required this.featuredProducts,
    required this.newShops,
    required this.availableCouriersCount,
  });

  final List<PromoBanner> banners;
  final List<Category> categories;
  final List<Product> featuredProducts;
  final List<Shop> newShops;
  final int availableCouriersCount;

  factory Home.fromJson(Map<String, dynamic> json) {
    return Home(
      banners: (json['banners'] as List<dynamic>? ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(PromoBanner.fromJson)
          .toList(),
      categories: (json['categories'] as List<dynamic>? ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(Category.fromJson)
          .toList(),
      featuredProducts: (json['featured_products'] as List<dynamic>? ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(Product.fromJson)
          .toList(),
      newShops: (json['new_shops'] as List<dynamic>? ?? const [])
          .whereType<Map<String, dynamic>>()
          .map(Shop.fromJson)
          .toList(),
      availableCouriersCount: (json['available_couriers_count'] as num?)?.toInt() ?? 0,
    );
  }
}

class PromoBanner {
  PromoBanner({required this.title, required this.link});

  final String title;
  final String? link;

  factory PromoBanner.fromJson(Map<String, dynamic> json) => PromoBanner(
        title: (json['title'] as String?) ?? 'Pléchap',
        link: json['link'] is String ? json['link'] as String : null,
      );
}

class Category {
  Category({required this.id, required this.name, required this.slug});

  final int id;
  final String name;
  final String slug;

  factory Category.fromJson(Map<String, dynamic> json) => Category(
        id: (json['id'] as num?)?.toInt() ?? 0,
        name: (json['name'] as String?) ?? 'Catégorie',
        slug: (json['slug'] as String?) ?? '',
      );
}

class Shop {
  Shop({
    required this.id,
    required this.name,
    required this.slug,
    required this.description,
    required this.productsCount,
  });

  final int id;
  final String name;
  final String slug;
  final String description;
  final int productsCount;

  factory Shop.fromJson(Map<String, dynamic> json) => Shop(
        id: (json['id'] as num?)?.toInt() ?? 0,
        name: (json['name'] as String?) ?? 'Boutique',
        slug: (json['slug'] as String?) ?? '',
        description: (json['description'] as String?) ?? '',
        productsCount: (json['products_count'] as num?)?.toInt() ?? 0,
      );
}

class Product {
  Product({
    required this.id,
    required this.title,
    required this.description,
    required this.price,
    required this.stock,
    required this.categoryName,
    required this.shopName,
    required this.shopSlug,
    required this.condition,
    this.imageUrl,
  });

  final String condition;

  String get conditionLabel => condition == 'new' ? 'Neuf' : 'Occasion';

  final int id;
  final String title;
  final String description;
  final int price;
  final int stock;
  final String categoryName;
  final String shopName;
  final String shopSlug;
  final String? imageUrl;

  factory Product.fromJson(Map<String, dynamic> json) {
    final shop = json['shop'];
    final category = json['category'];
    return Product(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] as String?) ?? 'Produit',
      description: (json['description'] as String?) ?? '',
      price: (json['effective_price_xof'] as num?)?.toInt()
          ?? (json['price_xof'] as num?)?.toInt()
          ?? 0,
      stock: (json['stock'] as num?)?.toInt() ?? 0,
      categoryName: category is Map<String, dynamic> ? (category['name'] as String?) ?? '' : '',
      shopName: shop is Map<String, dynamic> ? (shop['name'] as String?) ?? '' : '',
      shopSlug: shop is Map<String, dynamic> ? (shop['slug'] as String?) ?? '' : '',
      condition: (json['condition'] as String?) ?? 'new',
      imageUrl: json['primary_photo'] is String ? json['primary_photo'] as String : null,
    );
  }
}

class Tracking {
  Tracking({
    required this.trackingNumber,
    required this.status,
    required this.courierName,
    required this.vehicleType,
    required this.etaMinutes,
    required this.distanceRemainingM,
    required this.positionAgeSeconds,
    required this.timeline,
  });

  final String trackingNumber;
  final String status;
  final String? courierName;
  final String? vehicleType;
  final int? etaMinutes;
  final int? distanceRemainingM;
  final int? positionAgeSeconds;
  final List<Map<String, dynamic>> timeline;

  factory Tracking.fromJson(Map<String, dynamic> json) {
    final courier = json['courier'];
    final eta = json['eta'];
    final position = json['position'];
    final rawTimeline = json['timeline'] as List<dynamic>? ?? const [];

    return Tracking(
      trackingNumber: (json['tracking_number'] as String?) ?? '',
      status: (json['status'] as String?) ?? 'unknown',
      courierName: courier is Map<String, dynamic> ? (courier['first_name'] as String?) : null,
      vehicleType: courier is Map<String, dynamic> ? (courier['vehicle_type'] as String?) : null,
      etaMinutes: eta is Map<String, dynamic> ? (eta['minutes'] as num?)?.toInt() : null,
      distanceRemainingM: eta is Map<String, dynamic> ? (eta['distance_remaining_m'] as num?)?.toInt() : null,
      positionAgeSeconds: position is Map<String, dynamic> ? (position['age_seconds'] as num?)?.toInt() : null,
      timeline: rawTimeline.whereType<Map<String, dynamic>>().toList(),
    );
  }
}