import 'package:material_ui/material_ui.dart';

import 'app_colors.dart';
import 'app_typography.dart';

/// Thème Material 3 officiel Pléchap — thème clair (les écrans sombres
/// utilisent les composants dédiés : en-tête noir, cartes sombres).
abstract final class AppTheme {
  static ThemeData get light {
    final scheme = ColorScheme.fromSeed(
      seedColor: AppColors.primaryLight,
      primary: AppColors.primary,
      onPrimary: AppColors.white,
      secondary: AppColors.primaryLight,
      surface: AppColors.white,
      error: AppColors.error,
    );

    return ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      scaffoldBackgroundColor: AppColors.surface,
      fontFamily: AppTypography.firaSans,
      textTheme: TextTheme(
        displaySmall: AppTypography.displaySmall(color: AppColors.textPrimary),
        headlineMedium:
            AppTypography.headlineMedium(color: AppColors.textPrimary),
        titleLarge: AppTypography.titleLarge(color: AppColors.textPrimary),
        bodyLarge: AppTypography.bodyLarge(color: AppColors.textPrimary),
        bodyMedium: AppTypography.bodyMedium(color: AppColors.textSecondary),
        labelLarge: AppTypography.labelLarge(color: AppColors.textPrimary),
        labelSmall: AppTypography.labelSmall(color: AppColors.textSecondary),
      ),
      appBarTheme: const AppBarTheme(
        backgroundColor: AppColors.ink,
        foregroundColor: AppColors.white,
        elevation: 0,
        centerTitle: false,
        titleTextStyle: TextStyle(
          fontFamily: AppTypography.poppins,
          fontSize: 18,
          fontWeight: FontWeight.w600,
          color: AppColors.white,
        ),
      ),
      dividerTheme: const DividerThemeData(
        color: AppColors.border,
        thickness: 1,
      ),
      snackBarTheme: SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        backgroundColor: AppColors.ink,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      ),
    );
  }

  /// Ombre légère des cartes claires (maquette : ombre douce).
  static List<BoxShadow> get cardShadow => const [
        BoxShadow(
          color: Color(0x0F000000),
          blurRadius: 12,
          offset: Offset(0, 4),
        ),
      ];
}
