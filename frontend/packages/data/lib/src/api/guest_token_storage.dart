import 'dart:math';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Jeton invité pour le panier/checkout sans compte (X-Guest-Token).
class GuestTokenStorage {
  GuestTokenStorage([FlutterSecureStorage? storage])
    : _storage = storage ?? const FlutterSecureStorage();

  static const _key = 'plechap.guest_token';

  final FlutterSecureStorage _storage;

  Future<String> token() async {
    final existing = await _storage.read(key: _key);
    if (existing != null && existing.isNotEmpty) return existing;

    final generated = _generate();
    await _storage.write(key: _key, value: generated);
    return generated;
  }

  Future<void> clear() => _storage.delete(key: _key);

  static String _generate() {
    final random = Random.secure();
    final bytes = List<int>.generate(24, (_) => random.nextInt(256));
    return bytes.map((b) => b.toRadixString(16).padLeft(2, '0')).join();
  }
}
