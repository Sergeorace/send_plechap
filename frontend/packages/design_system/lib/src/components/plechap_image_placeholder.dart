import 'package:material_ui/material_ui.dart';

/// Emplacement photo de la maquette (.ft) : rectangle gris clair
/// arrondi 12 dp, utilisé pour produits, boutiques et bannières
/// tant que les visuels officiels ne sont pas branchés.
class PlechapImagePlaceholder extends StatelessWidget {
  const PlechapImagePlaceholder({
    super.key,
    this.height = 90,
    this.width,
    this.icon,
    this.label,
    this.radius = 12,
  });

  final double height;
  final double? width;
  final IconData? icon;
  final String? label;
  final double radius;

  @override
  Widget build(BuildContext context) {
    return Container(
      height: height,
      width: width,
      decoration: BoxDecoration(
        color: const Color(0xFFE6E6E6),
        borderRadius: BorderRadius.circular(radius),
      ),
      child: icon == null && label == null
          ? null
          : Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  if (icon != null)
                    Icon(icon, color: const Color(0xFFBDBDBD), size: 26),
                  if (label != null)
                    Padding(
                      padding: const EdgeInsets.only(top: 4),
                      child: Text(
                        label!,
                        style: const TextStyle(
                          fontSize: 11,
                          color: Color(0xFFBDBDBD),
                        ),
                      ),
                    ),
                ],
              ),
            ),
    );
  }
}
