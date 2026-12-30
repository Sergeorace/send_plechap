/// Centralized API configuration.
///
/// The base URL is resolved per environment via `--dart-define`:
///   flutter run --dart-define=API_BASE_URL=https://api.plechap.example.com/api/v1
class ApiConfig {
  const ApiConfig._();

  static const String baseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://localhost:8000/api/v1',
  );

  static const Duration connectTimeout = Duration(seconds: 10);
  static const Duration receiveTimeout = Duration(seconds: 30);
}
