import 'package:dio/dio.dart';

import '../api/api_exception.dart';
import '../api/envelope.dart';
import '../models/account_models.dart';
import '../models/app_config.dart';
import '../models/catalog_models.dart';
import '../models/geo_models.dart';

/// Vitrine publique : accueil, catalogue, boutiques, géographie,
/// pages d'info, tarifs, suivi et configuration applicative.
class CatalogRepository {
  const CatalogRepository(this._dio);

  final Dio _dio;

  // ------------------------------------------------------------------
  // Accueil & catalogue
  // ------------------------------------------------------------------

  /// GET /home — agrégat de la page d'accueil.
  Future<HomeData> home() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/home');
      final parsed = envelopeData(res, HomeData.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /categories — catégories actives.
  Future<List<Category>> categories() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/categories');
      final parsed = envelopeData(
        res,
        (json) => PageResult.parse(json, Category.fromJson).items,
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /catalog/products — recherche/filtrage paginé.
  Future<PageResult<Product>> products({
    String? query,
    String? category,
    String? shop,
    String? neighborhood,
    int? minPrice,
    int? maxPrice,
    bool? inStock,
    bool? featured,
    String? sort,
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>(
        '/catalog/products',
        queryParameters: {
          if (query != null && query.isNotEmpty) 'q': query,
          if (category != null) 'category': category,
          if (shop != null) 'shop': shop,
          if (neighborhood != null) 'neighborhood': neighborhood,
          if (minPrice != null) 'min_price': minPrice,
          if (maxPrice != null) 'max_price': maxPrice,
          if (inStock != null) 'in_stock': inStock,
          if (featured != null) 'featured': featured,
          if (sort != null) 'sort': sort,
          'page': page,
          'per_page': perPage,
        }..removeWhere((_, v) => v == null),
      );
      final parsed = envelopeData(
        res,
        (json) => PageResult.parse(json, Product.fromJson),
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /catalog/products/{id} — fiche produit complète.
  Future<Product> product(int id) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>(
        '/catalog/products/$id',
      );
      final parsed = envelopeData(res, Product.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  // ------------------------------------------------------------------
  // Boutiques
  // ------------------------------------------------------------------

  /// GET /shops — liste paginée des boutiques visibles.
  Future<PageResult<Shop>> shops({
    String? query,
    String? category,
    String? neighborhood,
    bool? verified,
    String? sort,
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>(
        '/shops',
        queryParameters: {
          if (query != null && query.isNotEmpty) 'q': query,
          if (category != null) 'category': category,
          if (neighborhood != null) 'neighborhood': neighborhood,
          if (verified != null) 'verified': verified,
          if (sort != null) 'sort': sort,
          'page': page,
          'per_page': perPage,
        }..removeWhere((_, v) => v == null),
      );
      final parsed = envelopeData(
        res,
        (json) => PageResult.parse(json, Shop.fromJson),
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /shops/{slug} ou /boutique/{slug} — fiche boutique + produits.
  Future<ShopDetail> shop(String slug) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/shops/$slug');
      final parsed = envelopeData(res, ShopDetail.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /boutique/{slug} — alias de la fiche boutique.
  Future<ShopDetail> boutique(String slug) => shop(slug);

  // ------------------------------------------------------------------
  // Géographie
  // ------------------------------------------------------------------

  Future<List<City>> cities() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/geo/cities');
      final parsed = envelopeData(
        res,
        (json) => PageResult.parse(json, City.fromJson).items,
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  Future<List<Neighborhood>> neighborhoods(int cityId) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>(
        '/geo/cities/$cityId/neighborhoods',
      );
      final parsed = envelopeData(
        res,
        (json) => PageResult.parse(json, Neighborhood.fromJson).items,
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  Future<List<DeliveryZone>> zones({int? cityId}) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>(
        '/geo/zones',
        queryParameters: {if (cityId != null) 'city_id': cityId},
      );
      final parsed = envelopeData(
        res,
        (json) => PageResult.parse(json, DeliveryZone.fromJson).items,
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  Future<List<Landmark>> landmarks({int? neighborhoodId}) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>(
        '/geo/landmarks',
        queryParameters: {
          if (neighborhoodId != null) 'neighborhood_id': neighborhoodId,
        },
      );
      final parsed = envelopeData(
        res,
        (json) => PageResult.parse(json, Landmark.fromJson).items,
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  // ------------------------------------------------------------------
  // Pages d'info & tarifs
  // ------------------------------------------------------------------

  Future<List<InfoPageRef>> infoPages() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/info-pages');
      final parsed = envelopeData(
        res,
        (json) => PageResult.parse(json, InfoPageRef.fromJson).items,
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  Future<Map<String, dynamic>> infoPage(String slug) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/info-pages/$slug');
      final parsed = envelopeData(res, (json) => json as Map<String, dynamic>);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /delivery-pricing — grille des tarifs de livraison.
  Future<List<DeliveryTariff>> deliveryPricing() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/delivery-pricing');
      final parsed = envelopeData(
        res,
        (json) => PageResult.parse(json, DeliveryTariff.fromJson).items,
      );
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  // ------------------------------------------------------------------
  // Suivi & config app
  // ------------------------------------------------------------------

  /// GET /track/{code} — suivi public par numéro court ou tracking.
  Future<TrackingInfo> track(String code) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/track/$code');
      final parsed = envelopeData(res, TrackingInfo.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }

  /// GET /app/config — versions, feature flags, paramètres.
  Future<AppConfig> appConfig({
    String platform = 'android',
    String? version,
    String? lang,
  }) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>(
        '/app/config',
        queryParameters: {
          'platform': platform,
          if (version != null) 'version': version,
          if (lang != null) 'lang': lang,
        },
      );
      final parsed = envelopeData(res, AppConfig.fromJson);
      return parsed;
    } on DioException catch (e) {
      throw ApiException.fromDioException(e);
    }
  }
}

/// Fiche boutique : boutique + ses produits + derniers avis.
class ShopDetail {
  const ShopDetail({
    required this.shop,
    this.products = const [],
    this.reviews = const [],
    this.reviewsAverage,
    this.reviewsCount,
    this.hours = const [],
    this.settings,
  });

  final Shop shop;
  final List<Product> products;
  final List<Map<String, dynamic>> reviews;
  final double? reviewsAverage;
  final int? reviewsCount;
  final List<Map<String, dynamic>> hours;
  final Map<String, dynamic>? settings;

  factory ShopDetail.fromJson(Map<String, dynamic> json) {
    final productsJson = json['products'];
    final productList = productsJson is Map<String, dynamic>
        ? (productsJson['data'] as List? ?? const [])
        : (productsJson as List? ?? const []);
    final shopJson = json['shop'] is Map<String, dynamic>
        ? Map<String, dynamic>.from(json['shop'] as Map<String, dynamic>)
        : Map<String, dynamic>.from(json)..remove('products');
    return ShopDetail(
      shop: Shop.fromJson(shopJson),
      products: [
        for (final p in productList)
          if (p is Map<String, dynamic>) Product.fromJson(p),
      ],
      reviews: [
        for (final r in (json['reviews'] as List? ?? const []))
          if (r is Map<String, dynamic>) r,
      ],
      reviewsAverage: (shopJson['rating_average'] as num?)?.toDouble() ??
          (shopJson['rating_avg'] as num?)?.toDouble(),
      reviewsCount: shopJson['reviews_count'] as int?,
      hours: [
        for (final h in (json['hours'] as List? ?? const []))
          if (h is Map<String, dynamic>) h,
      ],
      settings: (json['settings'] as Map?)?.cast<String, dynamic>(),
    );
  }
}
