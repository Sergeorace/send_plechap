import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';
import '../theme/app_spacing.dart';
import '../theme/app_typography.dart';

/// Bouton principal Pléchap — hauteur 48 dp (56 dp livreur),
/// coins arrondis 12 dp, un seul bouton principal par écran.
enum PlechapButtonVariant { primary, outline, dark, danger }

class PlechapButton extends StatelessWidget {
  const PlechapButton({
    super.key,
    required this.label,
    this.onPressed,
    this.variant = PlechapButtonVariant.primary,
    this.isLoading = false,
    this.icon,
    this.height = 48,
    this.expand = true,
  });

  final String label;
  final VoidCallback? onPressed;
  final PlechapButtonVariant variant;
  final bool isLoading;
  final IconData? icon;
  final double height;

  /// `true` (défaut) : le bouton occupe toute la largeur disponible.
  final bool expand;

  @override
  Widget build(BuildContext context) {
    final (bg, fg, border) = switch (variant) {
      PlechapButtonVariant.primary => (
        AppColors.primary,
        AppColors.white,
        Colors.transparent,
      ),
      PlechapButtonVariant.outline => (
        AppColors.white,
        AppColors.ink,
        AppColors.ink,
      ),
      PlechapButtonVariant.dark => (
        AppColors.ink,
        AppColors.white,
        Colors.transparent,
      ),
      PlechapButtonVariant.danger => (
        AppColors.error,
        AppColors.white,
        Colors.transparent,
      ),
    };

    final child = isLoading
        ? const SizedBox(
            width: 22,
            height: 22,
            child: CircularProgressIndicator(
              strokeWidth: 2.4,
              color: AppColors.white,
            ),
          )
        : Row(
            mainAxisSize: MainAxisSize.min,
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              if (icon != null) ...[
                Icon(icon, size: 18, color: fg),
                const SizedBox(width: 8),
              ],
              Flexible(
                child: Text(
                  label,
                  style: AppTypography.labelLarge(color: fg),
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          );

    final button = Material(
      color: bg,
      borderRadius: BorderRadius.circular(AppRadius.button),
      child: InkWell(
        onTap: isLoading ? null : onPressed,
        borderRadius: BorderRadius.circular(AppRadius.button),
        child: Container(
          height: height,
          width: expand ? double.infinity : null,
          padding: const EdgeInsets.symmetric(horizontal: 16),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(AppRadius.button),
            border:
                variant == PlechapButtonVariant.outline ||
                    variant == PlechapButtonVariant.danger
                ? Border.all(color: border, width: 2)
                : null,
          ),
          alignment: Alignment.center,
          child: child,
        ),
      ),
    );

    return Opacity(
      opacity: onPressed == null && !isLoading ? 0.5 : 1,
      child: button,
    );
  }
}
