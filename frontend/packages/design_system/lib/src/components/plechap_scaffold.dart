import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';
import '../theme/app_spacing.dart';
import '../theme/app_typography.dart';

/// Scaffold d'écran mobile : fond #F4F4F4, padding 18/22,
/// en-tête optionnel, barre de nav optionnelle.
class PlechapScreen extends StatelessWidget {
  const PlechapScreen({
    super.key,
    required this.child,
    this.header,
    this.bottomNav,
    this.floatingActionButton,
  });

  final Widget child;
  final Widget? header;
  final Widget? bottomNav;
  final Widget? floatingActionButton;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.surface,
      body: SafeArea(
        child: Column(
          children: [
            ?header,
            Expanded(
              child: SingleChildScrollView(
                padding: const EdgeInsets.symmetric(
                  horizontal: 18,
                  vertical: 12,
                ),
                child: child,
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: bottomNav,
      floatingActionButton: floatingActionButton,
    );
  }
}

/// Titre de section avec action « Voir tout » éventuelle.
class PlechapSectionHeader extends StatelessWidget {
  const PlechapSectionHeader({
    super.key,
    required this.title,
    this.actionLabel,
    this.onAction,
  });

  final String title;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(title, style: AppTypography.screenTitle()),
          if (actionLabel != null)
            GestureDetector(
              onTap: onAction,
              child: Text(
                actionLabel!,
                style: AppTypography.labelSmall(color: AppColors.textSecondary),
              ),
            ),
        ],
      ),
    );
  }
}

/// Ligne « libellé / valeur » récurrente dans les cartes de récapitulatif.
class PlechapKeyValueRow extends StatelessWidget {
  const PlechapKeyValueRow({
    super.key,
    required this.label,
    required this.value,
    this.emphasize = false,
  });

  final String label;
  final String value;
  final bool emphasize;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            label,
            style: emphasize
                ? AppTypography.bodyMedium(
                    color: AppColors.ink,
                  ).copyWith(fontWeight: FontWeight.w600)
                : AppTypography.labelSmall(color: AppColors.textSecondary),
          ),
          Text(
            value,
            style: emphasize
                ? AppTypography.titleLarge(color: AppColors.primaryDark)
                : AppTypography.bodyMedium(),
          ),
        ],
      ),
    );
  }
}

/// État vide générique.
class PlechapEmptyState extends StatelessWidget {
  const PlechapEmptyState({
    super.key,
    required this.icon,
    required this.title,
    this.message,
    this.action,
  });

  final IconData icon;
  final String title;
  final String? message;
  final Widget? action;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.xl),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 72,
              height: 72,
              decoration: const BoxDecoration(
                color: AppColors.white,
                shape: BoxShape.circle,
              ),
              child: Icon(icon, size: 32, color: AppColors.textSecondary),
            ),
            const SizedBox(height: 16),
            Text(
              title,
              style: AppTypography.titleLarge(),
              textAlign: TextAlign.center,
            ),
            if (message != null) ...[
              const SizedBox(height: 6),
              Text(
                message!,
                style: AppTypography.bodyMedium(color: AppColors.textSecondary),
                textAlign: TextAlign.center,
              ),
            ],
            if (action != null) ...[const SizedBox(height: 20), action!],
          ],
        ),
      ),
    );
  }
}

/// Indicateur de chargement centré.
class PlechapLoading extends StatelessWidget {
  const PlechapLoading({super.key, this.label});

  final String? label;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const CircularProgressIndicator(
            color: AppColors.primary,
            strokeWidth: 3,
          ),
          if (label != null) ...[
            const SizedBox(height: 12),
            Text(
              label!,
              style: AppTypography.bodyMedium(color: AppColors.textSecondary),
            ),
          ],
        ],
      ),
    );
  }
}

/// Case OTP / code de remise (chiffres affichés en grandes cases).
class PlechapCodeBox extends StatelessWidget {
  const PlechapCodeBox({super.key, required this.digit, this.size = 56});

  final String digit;
  final double size;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size * 1.07,
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppColors.borderStrong),
      ),
      alignment: Alignment.center,
      child: Text(
        digit,
        style: AppTypography.headlineMedium().copyWith(fontSize: 24),
      ),
    );
  }
}
