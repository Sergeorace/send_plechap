import 'package:material_ui/material_ui.dart';

import '../plechap_colors.dart';
import '../plechap_sample_data.dart';

class QuickFilters extends StatelessWidget {
  const QuickFilters({super.key, required this.filters});

  final List<PlechapFilter> filters;

  @override
  Widget build(BuildContext context) {
    return Wrap(
      spacing: 8,
      runSpacing: 8,
      children: filters
          .map(
            (filter) => Container(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 9),
              decoration: BoxDecoration(
                color: PlechapColors.surface,
                borderRadius: BorderRadius.circular(20),
                border: Border.all(color: PlechapColors.border),
              ),
              child: Text(
                filter.label,
                style: const TextStyle(fontSize: 13, color: PlechapColors.ink),
              ),
            ),
          )
          .toList(),
    );
  }
}