/// Minimal example entity demonstrating the domain layer conventions.
/// Real entities are defined per feature inside `packages/features`.
class AppUser {
  const AppUser({required this.id, required this.email, this.displayName});

  final String id;
  final String email;
  final String? displayName;
}
