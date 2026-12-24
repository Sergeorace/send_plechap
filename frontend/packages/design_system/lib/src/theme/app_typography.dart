import 'package:material_ui/material_ui.dart';

/// Typographie officielle Pléchap :
/// Poppins (titres, boutons, chiffres clés) — Fira Sans (textes courants).
abstract final class AppTypography {
  static const String poppins = 'Poppins';
  static const String firaSans = 'FiraSans';

  static TextStyle displaySmall({Color? color}) => TextStyle(
        fontFamily: poppins,
        fontSize: 32,
        fontWeight: FontWeight.w700,
        color: color,
      );

  static TextStyle headlineMedium({Color? color}) => TextStyle(
        fontFamily: poppins,
        fontSize: 24,
        fontWeight: FontWeight.w700,
        color: color,
      );

  static TextStyle screenTitle({Color? color}) => TextStyle(
        fontFamily: poppins,
        fontSize: 20,
        fontWeight: FontWeight.w700,
        color: color,
      );

  static TextStyle titleLarge({Color? color}) => TextStyle(
        fontFamily: poppins,
        fontSize: 18,
        fontWeight: FontWeight.w500,
        color: color,
      );

  static TextStyle labelLarge({Color? color}) => TextStyle(
        fontFamily: poppins,
        fontSize: 14,
        fontWeight: FontWeight.w500,
        color: color,
      );

  static TextStyle bodyLarge({Color? color}) => TextStyle(
        fontFamily: firaSans,
        fontSize: 16,
        fontWeight: FontWeight.w400,
        color: color,
      );

  static TextStyle bodyMedium({Color? color}) => TextStyle(
        fontFamily: firaSans,
        fontSize: 14,
        fontWeight: FontWeight.w400,
        color: color,
      );

  static TextStyle labelSmall({Color? color}) => TextStyle(
        fontFamily: firaSans,
        fontSize: 12,
        fontWeight: FontWeight.w500,
        color: color,
      );
}
