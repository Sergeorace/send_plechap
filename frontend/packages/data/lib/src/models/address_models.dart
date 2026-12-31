/// Adresses de livraison du compte.
library;

class UserAddress {
  const UserAddress({
    required this.id,
    required this.userId,
    required this.label,
    required this.cityId,
    this.neighborhoodId,
    this.city,
    this.neighborhood,
    this.landmark,
    this.details,
    this.latitude,
    this.longitude,
    this.placeCode,
    this.positionConfirmed = false,
    this.isDefault = false,
  });

  final int id;
  final int userId;
  final String label;
  final int cityId;
  final int? neighborhoodId;
  final String? city;
  final String? neighborhood;
  final String? landmark;
  final String? details;
  final double? latitude;
  final double? longitude;
  final String? placeCode;
  final bool positionConfirmed;
  final bool isDefault;

  String get displayLine {
    final parts = <String>[
      if (neighborhood != null && neighborhood!.isNotEmpty) neighborhood!,
      if (city != null && city!.isNotEmpty) city!,
      if (landmark != null && landmark!.isNotEmpty) '· $landmark',
    ];
    return parts.join(' — ');
  }

  factory UserAddress.fromJson(Map<String, dynamic> json) => UserAddress(
    id: json['id'] as int,
    userId: json['user_id'] as int? ?? 0,
    label: json['label'] as String? ?? '',
    cityId: json['city_id'] as int? ?? 0,
    neighborhoodId: json['neighborhood_id'] as int?,
    city: json['city'] as String?,
    neighborhood: json['neighborhood'] as String?,
    landmark: json['landmark'] as String?,
    details: json['details'] as String?,
    latitude: (json['latitude'] as num?)?.toDouble(),
    longitude: (json['longitude'] as num?)?.toDouble(),
    placeCode: json['place_code'] as String?,
    positionConfirmed: json['position_confirmed'] as bool? ?? false,
    isDefault: json['is_default'] as bool? ?? false,
  );
}

class AddressPayload {
  const AddressPayload({
    required this.label,
    required this.cityId,
    this.neighborhoodId,
    this.landmark,
    this.details,
    this.latitude,
    this.longitude,
    this.placeCode,
    this.isDefault = false,
  });

  final String label;
  final int cityId;
  final int? neighborhoodId;
  final String? landmark;
  final String? details;
  final double? latitude;
  final double? longitude;
  final String? placeCode;
  final bool isDefault;

  Map<String, dynamic> toJson() => {
    'label': label,
    'city_id': cityId,
    'neighborhood_id': neighborhoodId,
    'landmark': landmark,
    'details': details,
    'latitude': latitude,
    'longitude': longitude,
    'place_code': placeCode,
    'is_default': isDefault,
  }..removeWhere((_, v) => v == null);
}
