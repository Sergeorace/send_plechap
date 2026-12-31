/// Notifications, avis, support et suivi.
library;

class AppNotification {
  const AppNotification({
    required this.id,
    required this.type,
    this.title,
    this.body,
    this.data = const {},
    this.readAt,
    this.createdAt,
  });

  final int id;
  final String type;
  final String? title;
  final String? body;
  final Map<String, dynamic> data;
  final DateTime? readAt;
  final DateTime? createdAt;

  bool get isRead => readAt != null;

  factory AppNotification.fromJson(Map<String, dynamic> json) =>
      AppNotification(
        id: json['id'] as int,
        type: json['type'] as String? ?? '',
        title: json['title'] as String?,
        body: json['body'] as String?,
        data: (json['data'] as Map?)?.cast<String, dynamic>() ?? const {},
        readAt: json['read_at'] != null
            ? DateTime.tryParse(json['read_at'] as String)
            : null,
        createdAt: json['created_at'] != null
            ? DateTime.tryParse(json['created_at'] as String)
            : null,
      );
}

class PagedNotifications {
  const PagedNotifications({required this.items, this.currentPage, this.lastPage});

  final List<AppNotification> items;
  final int? currentPage;
  final int? lastPage;

  bool get hasMore =>
      lastPage != null && currentPage != null && currentPage! < lastPage!;
}

class Review {
  const Review({
    required this.id,
    required this.rating,
    this.comment,
    this.authorName,
    this.reply,
    this.badges = const [],
    this.createdAt,
  });

  final int id;
  final int rating;
  final String? comment;
  final String? authorName;
  final String? reply;
  final List<String> badges;
  final DateTime? createdAt;

  factory Review.fromJson(Map<String, dynamic> json) => Review(
    id: json['id'] as int,
    rating: json['rating'] as int? ?? 0,
    comment: json['comment'] as String?,
    authorName: json['author_name'] as String? ?? json['user_name'] as String?,
    reply: json['reply'] as String? ?? json['merchant_reply'] as String?,
    badges: [
      for (final b in (json['badges'] as List? ?? const []))
        if (b is String) b,
    ],
    createdAt: json['created_at'] != null
        ? DateTime.tryParse(json['created_at'] as String)
        : null,
  );
}

class TrackingPosition {
  const TrackingPosition({
    required this.latitude,
    required this.longitude,
    required this.recordedAt,
    required this.ageSeconds,
    required this.fresh,
  });

  final double latitude;
  final double longitude;
  final DateTime recordedAt;
  final int ageSeconds;
  final bool fresh;

  factory TrackingPosition.fromJson(Map<String, dynamic> json) =>
      TrackingPosition(
        latitude: (json['latitude'] as num).toDouble(),
        longitude: (json['longitude'] as num).toDouble(),
        recordedAt: DateTime.tryParse(json['recorded_at'] as String? ?? '') ??
            DateTime.now(),
        ageSeconds: json['age_seconds'] as int? ?? 0,
        fresh: json['fresh'] as bool? ?? false,
      );
}

class TrackingInfo {
  const TrackingInfo({
    required this.trackingNumber,
    required this.status,
    this.type,
    this.deliverySlot,
    this.scheduledAt,
    this.pickedUpAt,
    this.deliveredAt,
    this.shopName,
    this.shopSlug,
    this.courierFirstName,
    this.courierVehicleType,
    this.courierRating,
    this.position,
    this.codAmountXof,
    this.codMethod,
    this.dropoffAddress,
    this.dropoffLandmark,
  });

  final String trackingNumber;
  final String status;
  final String? type;
  final String? deliverySlot;
  final DateTime? scheduledAt;
  final DateTime? pickedUpAt;
  final DateTime? deliveredAt;
  final String? shopName;
  final String? shopSlug;
  final String? courierFirstName;
  final String? courierVehicleType;
  final double? courierRating;
  final TrackingPosition? position;
  final int? codAmountXof;
  final String? codMethod;
  final String? dropoffAddress;
  final String? dropoffLandmark;

  factory TrackingInfo.fromJson(Map<String, dynamic> json) => TrackingInfo(
    trackingNumber: json['tracking_number'] as String? ?? '',
    status: json['status'] as String? ?? 'pending',
    type: json['type'] as String?,
    deliverySlot: json['delivery_slot'] as String?,
    scheduledAt: json['scheduled_at'] != null
        ? DateTime.tryParse(json['scheduled_at'] as String)
        : null,
    pickedUpAt: json['picked_up_at'] != null
        ? DateTime.tryParse(json['picked_up_at'] as String)
        : null,
    deliveredAt: json['delivered_at'] != null
        ? DateTime.tryParse(json['delivered_at'] as String)
        : null,
    shopName: json['shop'] is Map<String, dynamic>
        ? json['shop']['name'] as String?
        : null,
    shopSlug: json['shop'] is Map<String, dynamic>
        ? json['shop']['slug'] as String?
        : null,
    courierFirstName: json['courier'] is Map<String, dynamic>
        ? json['courier']['first_name'] as String?
        : null,
    courierVehicleType: json['courier'] is Map<String, dynamic>
        ? json['courier']['vehicle_type'] as String?
        : null,
    courierRating: json['courier'] is Map<String, dynamic>
        ? (json['courier']['rating_average'] as num?)?.toDouble()
        : null,
    position: json['position'] is Map<String, dynamic>
        ? TrackingPosition.fromJson(json['position'] as Map<String, dynamic>)
        : null,
    codAmountXof: json['cod'] is Map<String, dynamic>
        ? json['cod']['amount_xof'] as int?
        : null,
    codMethod: json['cod'] is Map<String, dynamic>
        ? json['cod']['method'] as String?
        : null,
    dropoffAddress: json['dropoff_address'] as String?,
    dropoffLandmark: json['dropoff_landmark'] as String?,
  );
}

class NotificationPreferences {
  const NotificationPreferences(this.channels);

  /// Clés de préférences par catégorie (ex. `orders`, `promotions`…).
  final Map<String, Map<String, bool>> channels;

  bool enabled(String category, String channel) =>
      channels[category]?[channel] ?? true;

  factory NotificationPreferences.fromJson(Map<String, dynamic> json) {
    final result = <String, Map<String, bool>>{};
    json.forEach((key, value) {
      if (value is Map) {
        result[key] = {
          for (final e in value.entries)
            if (e.value is bool) e.key as String: e.value as bool,
        };
      }
    });
    return NotificationPreferences(result);
  }
}

class SupportTicket {
  const SupportTicket({
    required this.id,
    required this.subject,
    required this.status,
    this.category,
    this.priority,
    this.createdAt,
    this.messages = const [],
  });

  final int id;
  final String subject;
  final String status;
  final String? category;
  final String? priority;
  final DateTime? createdAt;
  final List<Map<String, dynamic>> messages;

  factory SupportTicket.fromJson(Map<String, dynamic> json) => SupportTicket(
    id: json['id'] as int,
    subject: json['subject'] as String? ?? '',
    status: json['status'] as String? ?? 'open',
    category: json['category'] as String?,
    priority: json['priority'] as String?,
    createdAt: json['created_at'] != null
        ? DateTime.tryParse(json['created_at'] as String)
        : null,
    messages: [
      for (final m in (json['messages'] as List? ?? const []))
        if (m is Map<String, dynamic>) m,
    ],
  );
}
