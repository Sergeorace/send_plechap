/// Configuration applicative : versions, feature flags, tarifs.
library;

class FeatureFlag {
  const FeatureFlag({
    required this.key,
    required this.enabled,
    this.audience,
  });

  final String key;
  final bool enabled;
  final String? audience;

  factory FeatureFlag.fromJson(Map<String, dynamic> json) => FeatureFlag(
    key: json['key'] as String? ?? json['name'] as String? ?? '',
    enabled: json['enabled'] as bool? ?? json['is_active'] as bool? ?? false,
    audience: json['audience'] as String?,
  );
}

class AppVersionPolicy {
  const AppVersionPolicy({
    required this.platform,
    this.minVersion,
    this.latestVersion,
    this.forceUpdate = false,
    this.storeUrl,
  });

  final String platform;
  final String? minVersion;
  final String? latestVersion;
  final bool forceUpdate;
  final String? storeUrl;

  factory AppVersionPolicy.fromJson(Map<String, dynamic> json) =>
      AppVersionPolicy(
        platform: json['platform'] as String? ?? '',
        minVersion: json['min_version'] as String? ?? json['minimum_version'] as String?,
        latestVersion: json['latest_version'] as String? ?? json['version'] as String?,
        forceUpdate: json['force_update'] as bool? ?? false,
        storeUrl: json['store_url'] as String? ?? json['url'] as String?,
      );
}

class AppConfig {
  const AppConfig({
    this.featureFlags = const [],
    this.versions = const [],
    this.maintenanceMode = false,
    this.maintenanceMessage,
    this.supportPhone,
    this.supportWhatsapp,
    this.currency = 'XOF',
  });

  final List<FeatureFlag> featureFlags;
  final List<AppVersionPolicy> versions;
  final bool maintenanceMode;
  final String? maintenanceMessage;
  final String? supportPhone;
  final String? supportWhatsapp;
  final String currency;

  bool flagEnabled(String key) =>
      featureFlags.any((f) => f.key == key && f.enabled);

  AppVersionPolicy? versionFor(String platform) {
    for (final v in versions) {
      if (v.platform == platform) return v;
    }
    return versions.isEmpty ? null : versions.first;
  }

  factory AppConfig.fromJson(Map<String, dynamic> json) => AppConfig(
    featureFlags: [
      for (final f in (json['feature_flags'] as List? ?? const []))
        if (f is Map<String, dynamic>) FeatureFlag.fromJson(f),
    ],
    versions: [
      for (final v in (json['versions'] as List? ?? const []))
        if (v is Map<String, dynamic>) AppVersionPolicy.fromJson(v),
    ],
    maintenanceMode: json['maintenance_mode'] as bool? ?? false,
    maintenanceMessage: json['maintenance_message'] as String?,
    supportPhone: json['support_phone'] as String?,
    supportWhatsapp: json['support_whatsapp'] as String?,
    currency: json['currency'] as String? ?? 'XOF',
  );
}
