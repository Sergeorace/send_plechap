import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';
import '../theme/app_typography.dart';

/// Entrée de navigation latérale.
class PlechapNavEntry {
  const PlechapNavEntry({
    required this.icon,
    required this.label,
    required this.route,
  });

  final IconData icon;
  final String label;
  final String route;
}

/// Section de navigation (PILOTAGE, VALIDATION, PARAMÉTRAGE…).
class PlechapNavSection {
  const PlechapNavSection({required this.label, required this.items});

  final String label;
  final List<PlechapNavEntry> items;
}

/// Barre latérale sombre de l'administration et des espaces pro.
class PlechapSidebar extends StatelessWidget {
  const PlechapSidebar({
    super.key,
    required this.title,
    required this.sections,
    required this.currentRoute,
    this.onNavigate,
    this.footer,
  });

  final String title;
  final List<PlechapNavSection> sections;
  final String currentRoute;
  final ValueChanged<String>? onNavigate;
  final Widget? footer;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 240,
      color: AppColors.ink,
      padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 24),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 34,
                height: 34,
                decoration: BoxDecoration(
                  color: AppColors.white,
                  borderRadius: BorderRadius.circular(9),
                ),
                padding: const EdgeInsets.all(4),
                child: Image.asset(
                  'packages/plechap_design_system/assets/images/logo.png',
                  fit: BoxFit.contain,
                ),
              ),
              const SizedBox(width: 10),
              Text(
                title,
                style: AppTypography.titleLarge(color: AppColors.white),
              ),
            ],
          ),
          const SizedBox(height: 18),
          Expanded(
            child: ListView(
              children: [
                for (final section in sections) ...[
                  Padding(
                    padding: const EdgeInsets.only(top: 14, bottom: 6),
                    child: Text(
                      section.label.toUpperCase(),
                      style: AppTypography.labelSmall(
                        color: const Color(0xFF9A9A9A),
                      ),
                    ),
                  ),
                  for (final item in section.items)
                    _SidebarItem(
                      entry: item,
                      selected: item.route == currentRoute,
                      onTap: () => onNavigate?.call(item.route),
                    ),
                ],
              ],
            ),
          ),
          ?footer,
        ],
      ),
    );
  }
}

class _SidebarItem extends StatelessWidget {
  const _SidebarItem({
    required this.entry,
    required this.selected,
    required this.onTap,
  });

  final PlechapNavEntry entry;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Material(
        color: selected ? AppColors.primary : Colors.transparent,
        borderRadius: BorderRadius.circular(10),
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(10),
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            child: Row(
              children: [
                Icon(
                  entry.icon,
                  size: 18,
                  color: selected ? AppColors.white : AppColors.textOnDarkMuted,
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    entry.label,
                    style: AppTypography.bodyMedium(
                      color: selected
                          ? AppColors.white
                          : AppColors.textOnDarkMuted,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
