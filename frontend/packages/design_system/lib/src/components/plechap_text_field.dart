import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';
import '../theme/app_spacing.dart';
import '../theme/app_typography.dart';

/// Champ de saisie (.in2 de la maquette) : fond blanc, bordure #D4D4D4,
/// coins 12 dp, hauteur 46 dp.
class PlechapTextField extends StatelessWidget {
  const PlechapTextField({
    super.key,
    this.controller,
    this.label,
    this.hint,
    this.prefixIcon,
    this.suffix,
    this.keyboardType,
    this.obscureText = false,
    this.errorText,
    this.onChanged,
    this.readOnly = false,
    this.onTap,
    this.maxLines = 1,
    this.enabled = true,
  });

  final TextEditingController? controller;
  final String? label;
  final String? hint;
  final IconData? prefixIcon;
  final Widget? suffix;
  final TextInputType? keyboardType;
  final bool obscureText;
  final String? errorText;
  final ValueChanged<String>? onChanged;
  final bool readOnly;
  final VoidCallback? onTap;
  final int maxLines;
  final bool enabled;

  @override
  Widget build(BuildContext context) {
    final field = Container(
      height: maxLines == 1 ? 46 : null,
      decoration: BoxDecoration(
        color: enabled ? AppColors.white : AppColors.surface,
        borderRadius: BorderRadius.circular(AppRadius.button),
        border: Border.all(
          color: errorText != null ? AppColors.error : AppColors.borderStrong,
        ),
      ),
      padding: const EdgeInsets.symmetric(horizontal: 14),
      child: Row(
        children: [
          if (prefixIcon != null) ...[
            Icon(prefixIcon, size: 18, color: AppColors.textSecondary),
            const SizedBox(width: 10),
          ],
          Expanded(
            child: TextField(
              controller: controller,
              keyboardType: keyboardType,
              obscureText: obscureText,
              onChanged: onChanged,
              readOnly: readOnly,
              onTap: onTap,
              maxLines: maxLines,
              enabled: enabled,
              style: AppTypography.bodyMedium(color: AppColors.ink),
              decoration: InputDecoration(
                hintText: hint,
                hintStyle: AppTypography.bodyMedium(
                  color: AppColors.textSecondary,
                ),
                border: InputBorder.none,
                isDense: true,
                contentPadding: EdgeInsets.zero,
              ),
            ),
          ),
          ?suffix,
        ],
      ),
    );

    if (label == null && errorText == null) return field;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (label != null)
          Padding(
            padding: const EdgeInsets.only(bottom: 6),
            child: Text(label!, style: AppTypography.labelSmall()),
          ),
        field,
        if (errorText != null)
          Padding(
            padding: const EdgeInsets.only(top: 4, left: 4),
            child: Text(
              errorText!,
              style: AppTypography.labelSmall(color: AppColors.error),
            ),
          ),
      ],
    );
  }
}
