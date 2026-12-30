import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../../app/demo_data.dart';
import 'discovery_pages.dart' show shopById;

/// Détail boutique : bannière, infos, note, produits.
class ShopDetailPage extends StatelessWidget {
  const ShopDetailPage({super.key, required this.shopId});

  final String shopId;

  @override
  Widget build(BuildContext context) {
    final shop = shopById(shopId);
    if (shop == null) {
      return const Scaffold(body: Center(child: Text('Boutique introuvable')));
    }
    final products = demoProducts.where((p) => p.shopId == shopId).toList();

    return PlechapScreen(
      header: AppBar(
        title: Text(shop.name),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const PlechapImagePlaceholder(
            height: 140,
            width: double.infinity,
            icon: Icons.storefront_outlined,
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(shop.name, style: AppTypography.headlineMedium()),
                    Text(
                      '${shop.quarter} · ${shop.category}',
                      style: AppTypography.bodyMedium(
                        color: AppColors.textSecondary,
                      ),
                    ),
                  ],
                ),
              ),
              PlechapBadge(
                '${shop.rating.toStringAsFixed(1)} ★',
                variant: PlechapBadgeVariant.ok,
              ),
            ],
          ),
          const SizedBox(height: 8),
          if (shop.verified)
            const PlechapBadge(
              'Boutique vérifiée',
              variant: PlechapBadgeVariant.neutral,
            ),
          const SizedBox(height: 18),
          PlechapSectionHeader(title: 'Produits (${products.length})'),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 10,
            crossAxisSpacing: 10,
            childAspectRatio: 0.72,
            children: [
              for (final p in products)
                PlechapProductCard(
                  name: p.name,
                  shopName: shop.name,
                  price: p.priceLabel,
                  onTap: () => context.push('/product/${p.id}'),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

/// Détail produit : photo, prix, boutique, quantité, produits similaires.
class ProductDetailPage extends StatefulWidget {
  const ProductDetailPage({super.key, required this.productId});

  final String productId;

  @override
  State<ProductDetailPage> createState() => _ProductDetailPageState();
}

class _ProductDetailPageState extends State<ProductDetailPage> {
  int _quantity = 1;

  @override
  Widget build(BuildContext context) {
    DemoProduct? product;
    for (final p in demoProducts) {
      if (p.id == widget.productId) product = p;
    }
    if (product == null) {
      return const Scaffold(body: Center(child: Text('Produit introuvable')));
    }
    final shop = shopById(product.shopId);
    final productId = product.id;
    final shopId = product.shopId;
    final category = product.category;
    final similar = demoProducts
        .where((p) => p.category == category && p.id != productId)
        .take(4)
        .toList();

    return PlechapScreen(
      header: AppBar(
        title: Text(product.name),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const PlechapImagePlaceholder(
            height: 220,
            width: double.infinity,
            icon: Icons.image_outlined,
          ),
          const SizedBox(height: 16),
          Text(product.name, style: AppTypography.headlineMedium()),
          const SizedBox(height: 4),
          GestureDetector(
            onTap: () => context.push('/shop/$shopId'),
            child: Text(
              shop?.name ?? '',
              style: AppTypography.bodyMedium(color: AppColors.primary),
            ),
          ),
          const SizedBox(height: 12),
          Text(
            product.priceLabel,
            style: AppTypography.displaySmall().copyWith(
              color: AppColors.primaryDark,
            ),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              const Text(
                'Quantité',
                style: TextStyle(fontWeight: FontWeight.w600),
              ),
              const Spacer(),
              IconButton(
                onPressed: _quantity > 1
                    ? () => setState(() => _quantity--)
                    : null,
                icon: const Icon(Icons.remove_circle_outline),
              ),
              Text('$_quantity', style: AppTypography.titleLarge()),
              IconButton(
                onPressed: () => setState(() => _quantity++),
                icon: const Icon(
                  Icons.add_circle_outline,
                  color: AppColors.primary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 20),
          PlechapButton(
            label: 'Ajouter au panier',
            icon: Icons.shopping_bag_outlined,
            onPressed: () => context.push('/cart'),
          ),
          const SizedBox(height: 28),
          if (similar.isNotEmpty) ...[
            const PlechapSectionHeader(title: 'Produits similaires'),
            SizedBox(
              height: 220,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: similar.length,
                separatorBuilder: (_, _) => const SizedBox(width: 10),
                itemBuilder: (_, i) => SizedBox(
                  width: 150,
                  child: PlechapProductCard(
                    name: similar[i].name,
                    shopName: shopById(similar[i].shopId)?.name ?? '',
                    price: similar[i].priceLabel,
                    onTap: () => context.push('/product/${similar[i].id}'),
                  ),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

/// Favoris.
class FavoritesPage extends StatelessWidget {
  const FavoritesPage({super.key});

  @override
  Widget build(BuildContext context) {
    final favs = demoProducts.take(4).toList();
    return PlechapScreen(
      header: AppBar(
        title: const Text('Mes favoris'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: favs.isEmpty
          ? const PlechapEmptyState(
              icon: Icons.favorite_border,
              title: 'Aucun favori',
              message:
                  'Ajoutez des articles à vos favoris pour les retrouver ici.',
            )
          : GridView.count(
              crossAxisCount: 2,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              mainAxisSpacing: 10,
              crossAxisSpacing: 10,
              childAspectRatio: 0.72,
              children: [
                for (final p in favs)
                  PlechapProductCard(
                    name: p.name,
                    shopName: shopById(p.shopId)?.name ?? '',
                    price: p.priceLabel,
                    onTap: () => context.push('/product/${p.id}'),
                  ),
              ],
            ),
    );
  }
}

/// Catégorie : liste des produits d'une catégorie.
class CategoryProductsPage extends StatelessWidget {
  const CategoryProductsPage({super.key, required this.category});

  final String category;

  @override
  Widget build(BuildContext context) {
    final products = demoProducts.where((p) => p.category == category).toList();
    return PlechapScreen(
      header: AppBar(
        title: Text(category),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: products.isEmpty
          ? const PlechapEmptyState(
              icon: Icons.inventory_2_outlined,
              title: 'Catégorie vide',
            )
          : GridView.count(
              crossAxisCount: 2,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              mainAxisSpacing: 10,
              crossAxisSpacing: 10,
              childAspectRatio: 0.72,
              children: [
                for (final p in products)
                  PlechapProductCard(
                    name: p.name,
                    shopName: shopById(p.shopId)?.name ?? '',
                    price: p.priceLabel,
                    onTap: () => context.push('/product/${p.id}'),
                  ),
              ],
            ),
    );
  }
}
