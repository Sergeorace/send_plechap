import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';
import '../theme/app_spacing.dart';
import '../theme/app_typography.dart';

/// Pastille de statut (.pl de la maquette) : couleur + texte,
/// jamais la couleur seule (accessibilité).
enum PlechapBadgeVariant { ok, warning, error, info, neutral }

class PlechapBadge extends StatelessWidget {
  const PlechapBadge(
    this.label, {
    super.key,
    this.variant = PlechapBadgeVariant.neutral,
  });

  final String label;
  final PlechapBadgeVariant variant;

  @override
  Widget build(BuildContext context) {
    final (bg, fg, border) = switch (variant) {
      PlechapBadgeVariant.ok => (
        AppColors.ink,
        AppColors.white,
        Colors.transparent,
      ),
      PlechapBadgeVariant.info => (
        AppColors.primary,
        AppColors.ink,
        Colors.transparent,
      ),
      PlechapBadgeVariant.warning => (
        AppColors.white,
        AppColors.ink,
        AppColors.primary,
      ),
      PlechapBadgeVariant.error => (
        AppColors.white,
        AppColors.ink,
        AppColors.ink,
      ),
      PlechapBadgeVariant.neutral => (
        AppColors.white,
        AppColors.ink,
        AppColors.borderStrong,
      ),
    };

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(AppRadius.pill),
        border: border == Colors.transparent
            ? null
            : Border.all(color: border, width: 1.5),
      ),
      child: Text(label, style: AppTypography.labelSmall(color: fg)),
    );
  }
}

/// Chip de filtre (.ch de la maquette) : pilule blanche bordée,
/// variante active sur fond noir.
class PlechapChip extends StatelessWidget {
  const PlechapChip({
    super.key,
    required this.label,
    this.selected = false,
    this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: selected ? AppColors.ink : AppColors.white,
      borderRadius: BorderRadius.circular(AppRadius.pill),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(AppRadius.pill),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(AppRadius.pill),
            border: Border.all(
              color: selected ? AppColors.ink : AppColors.borderStrong,
            ),
          ),
          child: Text(
            label,
            style: AppTypography.labelSmall(
              color: selected ? AppColors.white : AppColors.ink,
            ),
          ),
        ),
      ),
    );
  }
}
