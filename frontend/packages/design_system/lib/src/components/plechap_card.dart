import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';
import '../theme/app_spacing.dart';
import '../theme/app_theme.dart';

/// Carte claire de la maquette : surface blanche, coins 16 dp,
/// bordure fine #E3E3E3, ombre légère.
class PlechapCard extends StatelessWidget {
  const PlechapCard({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(14),
    this.onTap,
    this.margin,
  });

  final Widget child;
  final EdgeInsetsGeometry padding;
  final VoidCallback? onTap;
  final EdgeInsetsGeometry? margin;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: margin,
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(AppRadius.card),
        border: Border.all(color: AppColors.border),
        boxShadow: AppTheme.cardShadow,
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(AppRadius.card),
          child: Padding(padding: padding, child: child),
        ),
      ),
    );
  }
}

/// Carte sombre (.dc de la maquette) : fond #111, texte clair, coins 20 dp.
class PlechapDarkCard extends StatelessWidget {
  const PlechapDarkCard({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(16),
    this.margin,
  });

  final Widget child;
  final EdgeInsetsGeometry padding;
  final EdgeInsetsGeometry? margin;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: margin,
      padding: padding,
      decoration: BoxDecoration(
        color: AppColors.darkCard,
        borderRadius: BorderRadius.circular(AppRadius.cardLarge),
      ),
      child: DefaultTextStyle(
        style: const TextStyle(color: AppColors.white),
        child: IconTheme(
          data: const IconThemeData(color: AppColors.white),
          child: child,
        ),
      ),
    );
  }
}

/// Tuile de statistique (chiffre + libellé) utilisée dans les dashboards.
class PlechapStatTile extends StatelessWidget {
  const PlechapStatTile({
    super.key,
    required this.value,
    required this.label,
    this.dark = false,
  });

  final String value;
  final String label;
  final bool dark;

  @override
  Widget build(BuildContext context) {
    final valueColor = dark ? AppColors.white : AppColors.ink;
    final labelColor = dark
        ? AppColors.textOnDarkMuted
        : AppColors.textSecondary;
    return PlechapCard(
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            value,
            style: TextStyle(
              fontFamily: 'Poppins',
              fontSize: 22,
              fontWeight: FontWeight.w700,
              color: valueColor,
            ),
          ),
          const SizedBox(height: 2),
          Text(label, style: TextStyle(fontSize: 12, color: labelColor)),
        ],
      ),
    );
  }
}
