import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';
import '../theme/app_typography.dart';
import 'plechap_card.dart';
import 'plechap_image_placeholder.dart';

/// Carte produit de la maquette : photo, nom, boutique, prix orange.
class PlechapProductCard extends StatelessWidget {
  const PlechapProductCard({
    super.key,
    required this.name,
    required this.shopName,
    required this.price,
    this.imageUrl,
    this.onTap,
  });

  final String name;
  final String shopName;
  final String price;
  final String? imageUrl;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return PlechapCard(
      padding: const EdgeInsets.all(8),
      onTap: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(12),
            child: imageUrl != null
                ? Image.network(
                    imageUrl!,
                    height: 110,
                    width: double.infinity,
                    fit: BoxFit.cover,
                  )
                : const PlechapImagePlaceholder(
                    height: 110,
                    width: double.infinity,
                  ),
          ),
          const SizedBox(height: 6),
          Text(
            name,
            style: AppTypography.bodyMedium().copyWith(
              fontWeight: FontWeight.w600,
            ),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
          Text(
            shopName,
            style: AppTypography.labelSmall(color: AppColors.textSecondary),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
          const SizedBox(height: 2),
          Text(
            price,
            style: AppTypography.bodyMedium(
              color: AppColors.primaryDark,
            ).copyWith(fontWeight: FontWeight.w600),
          ),
        ],
      ),
    );
  }
}

/// Carte boutique : bannière, nom, quartier/catégorie, badge vérifié.
class PlechapShopCard extends StatelessWidget {
  const PlechapShopCard({
    super.key,
    required this.name,
    required this.meta,
    this.imageUrl,
    this.onTap,
    this.verified = true,
  });

  final String name;
  final String meta;
  final String? imageUrl;
  final VoidCallback? onTap;
  final bool verified;

  @override
  Widget build(BuildContext context) {
    return PlechapCard(
      padding: const EdgeInsets.all(8),
      onTap: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(12),
            child: imageUrl != null
                ? Image.network(
                    imageUrl!,
                    height: 80,
                    width: double.infinity,
                    fit: BoxFit.cover,
                  )
                : const PlechapImagePlaceholder(
                    height: 80,
                    width: double.infinity,
                  ),
          ),
          const SizedBox(height: 8),
          Text(
            name,
            style: AppTypography.bodyMedium().copyWith(
              fontWeight: FontWeight.w600,
            ),
          ),
          Text(
            meta,
            style: AppTypography.labelSmall(color: AppColors.textSecondary),
          ),
          if (verified) ...[const SizedBox(height: 6), const _VerifiedBadge()],
        ],
      ),
    );
  }
}

class _VerifiedBadge extends StatelessWidget {
  const _VerifiedBadge();

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
      decoration: BoxDecoration(
        color: AppColors.ink,
        borderRadius: BorderRadius.circular(99),
      ),
      child: Text(
        'Boutique vérifiée',
        style: AppTypography.labelSmall(color: AppColors.white),
      ),
    );
  }
}

/// Ligne de liste commande : référence/client à gauche, badge statut à droite.
class PlechapListRow extends StatelessWidget {
  const PlechapListRow({
    super.key,
    required this.title,
    required this.subtitle,
    required this.trailing,
    this.onTap,
  });

  final String title;
  final String subtitle;
  final Widget trailing;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return PlechapCard(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      onTap: onTap,
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: AppTypography.bodyMedium().copyWith(
                    fontWeight: FontWeight.w600,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 2),
                Text(
                  subtitle,
                  style: AppTypography.labelSmall(
                    color: AppColors.textSecondary,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          trailing,
        ],
      ),
    );
  }
}

/// Ligne de menu / paramètre avec icône, label et chevron.
class PlechapMenuTile extends StatelessWidget {
  const PlechapMenuTile({
    super.key,
    required this.icon,
    required this.label,
    this.subtitle,
    this.onTap,
    this.trailing,
    this.destructive = false,
  });

  final IconData icon;
  final String label;
  final String? subtitle;
  final VoidCallback? onTap;
  final Widget? trailing;
  final bool destructive;

  @override
  Widget build(BuildContext context) {
    final color = destructive ? AppColors.error : AppColors.ink;
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 4),
        child: Row(
          children: [
            Container(
              width: 38,
              height: 38,
              decoration: BoxDecoration(
                color: AppColors.white,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: AppColors.border),
              ),
              child: Icon(icon, size: 18, color: color),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    label,
                    style: AppTypography.bodyMedium(
                      color: color,
                    ).copyWith(fontWeight: FontWeight.w600),
                  ),
                  if (subtitle != null)
                    Text(
                      subtitle!,
                      style: AppTypography.labelSmall(
                        color: AppColors.textSecondary,
                      ),
                    ),
                ],
              ),
            ),
            trailing ??
                Icon(
                  Icons.chevron_right,
                  size: 20,
                  color: AppColors.textSecondary,
                ),
          ],
        ),
      ),
    );
  }
}
