import 'package:material_ui/material_ui.dart';

import '../plechap_colors.dart';

class PlechapHeader extends StatelessWidget {
  const PlechapHeader({
    super.key,
    required this.brand,
    required this.title,
  });

  final String brand;
  final String title;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Container(
          width: 44,
          height: 44,
          decoration: BoxDecoration(
            color: PlechapColors.primary,
            borderRadius: BorderRadius.circular(14),
          ),
          child: const Icon(Icons.motorcycle, color: Colors.white, size: 24),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                brand,
                style: const TextStyle(
                  fontSize: 22,
                  fontWeight: FontWeight.bold,
                  color: PlechapColors.ink,
                  letterSpacing: -0.4,
                ),
              ),
              Text(
                title,
                style: const TextStyle(fontSize: 13, color: PlechapColors.muted),
              ),
            ],
          ),
        ),
        const Icon(Icons.notifications_none, color: PlechapColors.ink),
      ],
    );
  }
}