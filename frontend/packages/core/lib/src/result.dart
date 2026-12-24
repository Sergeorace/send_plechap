/// Result type used across features to represent success/failure outcomes
/// without throwing exceptions across layer boundaries.
sealed class Result<T> {
  const Result();

  const factory Result.success(T value) = Success<T>;
  const factory Result.failure(Failure failure) = FailureResult<T>;

  bool get isSuccess => this is Success<T>;
  bool get isFailure => this is FailureResult<T>;
}

final class Success<T> extends Result<T> {
  const Success(this.value);

  final T value;
}

final class FailureResult<T> extends Result<T> {
  const FailureResult(this.failure);

  final Failure failure;
}

/// Base failure type. Extend or compose specific failure kinds
/// (network, server, validation, unauthorized, etc.) per feature.
sealed class Failure {
  const Failure({this.message, this.code});

  final String? message;
  final String? code;
}

final class NetworkFailure extends Failure {
  const NetworkFailure({super.message, super.code});
}

final class ServerFailure extends Failure {
  const ServerFailure({super.message, super.code});
}

final class ValidationFailure extends Failure {
  const ValidationFailure({super.message, super.code, this.fieldErrors});

  final Map<String, String>? fieldErrors;
}

final class UnauthorizedFailure extends Failure {
  const UnauthorizedFailure({super.message, super.code});
}

final class UnknownFailure extends Failure {
  const UnknownFailure({super.message, super.code});
}
