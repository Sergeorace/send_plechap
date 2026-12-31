import 'package:material_ui/material_ui.dart';

import '../plechap_colors.dart';
import '../plechap_sample_data.dart';

class VenueSection extends StatelessWidget {
  const VenueSection({
    super.key,
    required this.title,
    required this.trailing,
    required this.venues,
  });

  final String title;
  final String trailing;
  final List<PlechapVenue> venues;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text(title, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: PlechapColors.ink)),
            const Spacer(),
            Text(trailing, style: const TextStyle(fontSize: 12, color: PlechapColors.muted)),
          ],
        ),
        const SizedBox(height: 10),
        ...venues.map(
          (venue) => Container(
            margin: const EdgeInsets.only(bottom: 8),
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: PlechapColors.surface,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: PlechapColors.border),
            ),
            child: Row(
              children: [
                const Icon(Icons.storefront_outlined, color: PlechapColors.primary),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(venue.name, style: const TextStyle(fontWeight: FontWeight.w600, color: PlechapColors.ink)),
                      Text(venue.meta, style: const TextStyle(fontSize: 12, color: PlechapColors.muted)),
                    ],
                  ),
                ),
                if (venue.tag != null)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFFF1E8),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Text(
                      venue.tag!,
                      style: const TextStyle(fontSize: 11, color: PlechapColors.primary),
                    ),
                  ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}