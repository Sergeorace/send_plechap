import 'package:flutter_test/flutter_test.dart';
import 'package:plechap_core/plechap_core.dart';

void main() {
  group('Result', () {
    test('success carries value', () {
      const result = Result<int>.success(42);
      expect(result.isSuccess, isTrue);
      expect((result as Success<int>).value, 42);
    });

    test('failure carries failure', () {
      const result = Result<int>.failure(NetworkFailure(message: 'offline'));
      expect(result.isFailure, isTrue);
      expect((result as FailureResult<int>).failure, isA<NetworkFailure>());
    });
  });
}
