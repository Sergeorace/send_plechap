import 'package:material_ui/material_ui.dart';

/// Charte graphique officielle Pléchap.
///
/// Rouge #E63946 (principal) · Rouge clair #F87171 (accents) ·
/// Noir #111111 (structure) · Blanc #FFFFFF (fonds) ·
/// Vert #1E9E5A / Ambre #F5B700 / Rouge foncé #D62839 (états uniquement).
abstract final class AppColors {
  // Marque
  static const Color primary = Color(0xFFE63946);
  static const Color primaryLight = Color(0xFFF87171);
  static const Color primaryDark = Color(0xFFBE123C);
  static const Color cream = Color(0xFFFFF1F2);

  // Structure
  static const Color ink = Color(0xFF111111);
  static const Color white = Color(0xFFFFFFFF);
  static const Color surface = Color(0xFFF4F4F4);
  static const Color border = Color(0xFFE3E3E3);
  static const Color borderStrong = Color(0xFFD4D4D4);

  // Texte
  static const Color textPrimary = Color(0xFF111111);
  static const Color textSecondary = Color(0xFF6B6B6B);
  static const Color textOnDark = Color(0xFFE5E5E5);
  static const Color textOnDarkMuted = Color(0xFFD4D4D4);

  // États (jamais utilisés comme couleurs de marque)
  static const Color success = Color(0xFF1E9E5A);
  static const Color warning = Color(0xFFF5B700);
  static const Color error = Color(0xFFD62839);
  static const Color info = primary;

  // Surfaces sombres (cartes .dc de la maquette)
  static const Color darkCard = Color(0xFF111111);
}
