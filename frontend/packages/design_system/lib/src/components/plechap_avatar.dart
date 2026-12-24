import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';
import '../theme/app_typography.dart';

/// Avatar rond (.av de la maquette) : initiale sur fond clair,
/// variante sombre pour les en-têtes.
class PlechapAvatar extends StatelessWidget {
  const PlechapAvatar({
    super.key,
    required this.initials,
    this.size = 42,
    this.dark = false,
    this.imageUrl,
  });

  final String initials;
  final double size;
  final bool dark;
  final String? imageUrl;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: dark ? AppColors.white : AppColors.surface,
        border: Border.all(color: AppColors.primaryLight, width: 2),
      ),
      alignment: Alignment.center,
      child: imageUrl != null
          ? ClipOval(child: Image.network(imageUrl!, fit: BoxFit.cover))
          : Text(
              initials,
              style: AppTypography.screenTitle(
                color: dark ? AppColors.ink : AppColors.ink,
              ).copyWith(fontSize: size * 0.4),
            ),
    );
  }
}

/// Logo carré (.lo / .lg de la maquette).
class PlechapLogo extends StatelessWidget {
  const PlechapLogo({super.key, this.size = 44});

  final double size;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(size * 0.27),
      ),
      padding: EdgeInsets.all(size * 0.08),
      child: Image.asset(
        'packages/plechap_design_system/assets/images/logo.png',
        fit: BoxFit.contain,
      ),
    );
  }
}

/// Initiale ronde sombre utilisée pour les livreurs/commerçants (.lg).
class PlechapInitialBadge extends StatelessWidget {
  const PlechapInitialBadge({
    super.key,
    required this.initial,
    this.size = 44,
    this.dark = true,
  });

  final String initial;
  final double size;
  final bool dark;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: dark ? AppColors.ink : AppColors.primary,
      ),
      alignment: Alignment.center,
      child: Text(
        initial,
        style: AppTypography.screenTitle(
          color: AppColors.white,
        ).copyWith(fontSize: size * 0.38),
      ),
    );
  }
}
