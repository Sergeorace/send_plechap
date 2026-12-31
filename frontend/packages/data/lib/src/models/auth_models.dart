/// Authentification : utilisateur, tokens OTP et demandes OTP.
library;

class AuthRole {
  const AuthRole({
    required this.id,
    required this.name,
    required this.slug,
    this.audience,
  });

  final int id;
  final String name;
  final String slug;
  final String? audience;

  factory AuthRole.fromJson(Map<String, dynamic> json) => AuthRole(
    id: json['id'] as int,
    name: json['name'] as String,
    slug: json['slug'] as String,
    audience: json['audience'] as String?,
  );
}

class AuthUser {
  const AuthUser({
    required this.id,
    required this.name,
    required this.phone,
    this.email,
    this.status = 'active',
    this.preferredLocale = 'fr',
    this.roles = const [],
    this.phoneVerifiedAt,
    this.createdAt,
  });

  final int id;
  final String name;
  final String phone;
  final String? email;
  final String status;
  final String preferredLocale;
  final List<AuthRole> roles;
  final DateTime? phoneVerifiedAt;
  final DateTime? createdAt;

  bool get isAdmin => roles.any((r) => r.slug == 'admin');
  bool get isMerchant => roles.any((r) => r.audience == 'merchant' || r.slug.contains('merchant'));
  bool get isCourier => roles.any((r) => r.slug == 'courier');

  factory AuthUser.fromJson(Map<String, dynamic> json) => AuthUser(
    id: json['id'] as int,
    name: json['name'] as String? ?? '',
    phone: json['phone'] as String? ?? '',
    email: json['email'] as String?,
    status: json['status'] as String? ?? 'active',
    preferredLocale: json['preferred_locale'] as String? ?? 'fr',
    roles: [
      for (final r in (json['roles'] as List? ?? const []))
        if (r is Map<String, dynamic>) AuthRole.fromJson(r),
    ],
    phoneVerifiedAt: json['phone_verified_at'] != null
        ? DateTime.tryParse(json['phone_verified_at'] as String)
        : null,
    createdAt: json['created_at'] != null
        ? DateTime.tryParse(json['created_at'] as String)
        : null,
  );
}

class TokenPair {
  const TokenPair({
    required this.accessToken,
    required this.refreshToken,
    required this.tokenType,
    required this.expiresIn,
  });

  final String accessToken;
  final String refreshToken;
  final String tokenType;
  final int expiresIn;

  factory TokenPair.fromJson(Map<String, dynamic> json) => TokenPair(
    accessToken: json['access_token'] as String,
    refreshToken: json['refresh_token'] as String,
    tokenType: json['token_type'] as String? ?? 'Bearer',
    expiresIn: json['expires_in'] as int? ?? 900,
  );
}

class OtpRequestResult {
  const OtpRequestResult({
    required this.phone,
    required this.expiresInSeconds,
    required this.resendAfterSeconds,
  });

  final String phone;
  final int expiresInSeconds;
  final int resendAfterSeconds;

  factory OtpRequestResult.fromJson(Map<String, dynamic> json) =>
      OtpRequestResult(
        phone: json['phone'] as String,
        expiresInSeconds: json['expires_in_seconds'] as int? ?? 300,
        resendAfterSeconds: json['resend_after_seconds'] as int? ?? 60,
      );
}

class AuthSession {
  const AuthSession({required this.user, required this.tokens, this.accountCreated = false});

  final AuthUser user;
  final TokenPair tokens;
  final bool accountCreated;
}
