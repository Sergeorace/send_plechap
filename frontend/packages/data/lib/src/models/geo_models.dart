/// Géographie : villes, quartiers, zones de livraison, points de repère.
library;

class City {
  const City({
    required this.id,
    required this.name,
    required this.slug,
    this.region,
    this.latitude,
    this.longitude,
  });

  final int id;
  final String name;
  final String slug;
  final String? region;
  final double? latitude;
  final double? longitude;

  factory City.fromJson(Map<String, dynamic> json) => City(
    id: json['id'] as int,
    name: json['name'] as String,
    slug: json['slug'] as String,
    region: json['region'] as String?,
    latitude: (json['latitude'] as num?)?.toDouble(),
    longitude: (json['longitude'] as num?)?.toDouble(),
  );
}

class Neighborhood {
  const Neighborhood({
    required this.id,
    required this.cityId,
    required this.name,
    required this.slug,
    this.latitude,
    this.longitude,
  });

  final int id;
  final int cityId;
  final String name;
  final String slug;
  final double? latitude;
  final double? longitude;

  factory Neighborhood.fromJson(Map<String, dynamic> json) => Neighborhood(
    id: json['id'] as int,
    cityId: json['city_id'] as int? ?? 0,
    name: json['name'] as String,
    slug: json['slug'] as String,
    latitude: (json['latitude'] as num?)?.toDouble(),
    longitude: (json['longitude'] as num?)?.toDouble(),
  );
}

class DeliveryZone {
  const DeliveryZone({
    required this.id,
    required this.cityId,
    required this.name,
    required this.slug,
    this.centerLatitude,
    this.centerLongitude,
    this.radiusMeters,
    this.isActive = true,
  });

  final int id;
  final int cityId;
  final String name;
  final String slug;
  final double? centerLatitude;
  final double? centerLongitude;
  final int? radiusMeters;
  final bool isActive;

  factory DeliveryZone.fromJson(Map<String, dynamic> json) => DeliveryZone(
    id: json['id'] as int,
    cityId: json['city_id'] as int? ?? 0,
    name: json['name'] as String,
    slug: json['slug'] as String,
    centerLatitude: (json['center_latitude'] as num?)?.toDouble(),
    centerLongitude: (json['center_longitude'] as num?)?.toDouble(),
    radiusMeters: json['radius_meters'] as int?,
    isActive: json['is_active'] as bool? ?? true,
  );
}

class Landmark {
  const Landmark({
    required this.id,
    required this.name,
    required this.latitude,
    required this.longitude,
    this.neighborhoodId,
  });

  final int id;
  final String name;
  final double latitude;
  final double longitude;
  final int? neighborhoodId;

  factory Landmark.fromJson(Map<String, dynamic> json) => Landmark(
    id: json['id'] as int,
    name: json['name'] as String,
    latitude: (json['latitude'] as num).toDouble(),
    longitude: (json['longitude'] as num).toDouble(),
    neighborhoodId: json['neighborhood_id'] as int?,
  );
}
