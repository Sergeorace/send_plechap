import 'package:material_ui/material_ui.dart';

import '../plechap_colors.dart';
import '../plechap_sample_data.dart';

class PlechapSearchBar extends StatelessWidget {
  const PlechapSearchBar({
    super.key,
    required this.mode,
    required this.onModeChanged,
  });

  final PlechapSection mode;
  final ValueChanged<PlechapSection> onModeChanged;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
          decoration: BoxDecoration(
            color: PlechapColors.surface,
            borderRadius: BorderRadius.circular(30),
            border: Border.all(color: PlechapColors.border),
          ),
          child: Row(
            children: [
              _modeButton('Produits', PlechapSection.produits),
              const SizedBox(width: 8),
              _modeButton('Services', PlechapSection.services),
            ],
          ),
        ),
        const SizedBox(height: 10),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 14),
          decoration: BoxDecoration(
            color: PlechapColors.surface,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: PlechapColors.border),
          ),
          child: const Row(
            children: [
              Icon(Icons.search, color: PlechapColors.muted),
              SizedBox(width: 10),
              Expanded(
                child: Text(
                  'Rechercher un produit, une boutique…',
                  style: TextStyle(color: PlechapColors.muted),
                ),
              ),
              Icon(Icons.tune, color: PlechapColors.ink),
            ],
          ),
        ),
      ],
    );
  }

  Widget _modeButton(String label, PlechapSection section) {
    final selected = mode == section;
    return GestureDetector(
      onTap: () => onModeChanged(section),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
        decoration: BoxDecoration(
          color: selected ? PlechapColors.primary : Colors.transparent,
          borderRadius: BorderRadius.circular(22),
        ),
        child: Text(
          label,
          style: TextStyle(
            color: selected ? Colors.white : PlechapColors.muted,
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
    );
  }
}