import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../../app/demo_data.dart';

DemoShop? shopById(String id) {
  for (final s in demoShops) {
    if (s.id == id) return s;
  }
  return null;
}

/// Accueil client — reproduction de l'écran maquette :
/// en-tête sombre, recherche, suivi de colis, chips catégories,
/// « À la une » en grille 2 colonnes, bottom nav.
class HomePage extends StatefulWidget {
  const HomePage({super.key});

  @override
  State<HomePage> createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> {
  int _tab = 0;
  final _trackingController = TextEditingController();
  String _selectedCategory = 'Tout';

  static const _navItems = [
    PlechapNavItem(icon: Icons.home_outlined, label: 'Accueil', route: '/home'),
    PlechapNavItem(icon: Icons.search, label: 'Recherche', route: '/search'),
    PlechapNavItem(
      icon: Icons.shopping_bag_outlined,
      label: 'Panier',
      route: '/cart',
    ),
    PlechapNavItem(
      icon: Icons.receipt_long_outlined,
      label: 'Commandes',
      route: '/orders',
    ),
    PlechapNavItem(
      icon: Icons.person_outline,
      label: 'Compte',
      route: '/account',
    ),
  ];

  List<DemoProduct> get _featured {
    if (_selectedCategory == 'Tout') return demoProducts.take(4).toList();
    return demoProducts
        .where((p) => p.category == _selectedCategory)
        .take(4)
        .toList();
  }

  void _goTab(int index) {
    setState(() => _tab = index);
    context.go(_navItems[index].route);
  }

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: PlechapAppHeader(
        greetingName: demoUserName,
        roleLabel: 'Client',
        onNotificationsTap: () => context.push('/notifications'),
      ),
      bottomNav: PlechapBottomNav(
        items: _navItems,
        currentIndex: _tab,
        onTap: _goTab,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Barre de recherche
          InkWell(
            onTap: () => context.push('/search'),
            borderRadius: BorderRadius.circular(12),
            child: Container(
              height: 46,
              padding: const EdgeInsets.symmetric(horizontal: 14),
              decoration: BoxDecoration(
                color: AppColors.white,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppColors.borderStrong),
              ),
              child: Row(
                children: [
                  const Icon(
                    Icons.search,
                    size: 18,
                    color: AppColors.textSecondary,
                  ),
                  const SizedBox(width: 10),
                  Text(
                    'Rechercher un article, une boutique',
                    style: AppTypography.bodyMedium(
                      color: AppColors.textSecondary,
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 12),
          // Suivi de colis sans compte
          PlechapDarkCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Suivre un colis',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.w600),
                ),
                const SizedBox(height: 4),
                const Text(
                  'Sans compte, avec le code reçu',
                  style: TextStyle(
                    fontSize: 13,
                    color: AppColors.textOnDarkMuted,
                  ),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: PlechapTextField(
                        hint: 'PLC-7F3K',
                        controller: _trackingController,
                      ),
                    ),
                    const SizedBox(width: 10),
                    PlechapButton(
                      label: 'Suivre',
                      expand: false,
                      height: 44,
                      onPressed: () =>
                          context.push('/track/${_trackingController.text}'),
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          // Chips catégories
          SizedBox(
            height: 34,
            child: ListView(
              scrollDirection: Axis.horizontal,
              children: [
                for (final cat in ['Tout', ...demoCategories]) ...[
                  Padding(
                    padding: const EdgeInsets.only(right: 6),
                    child: PlechapChip(
                      label: cat,
                      selected: _selectedCategory == cat,
                      onTap: () => setState(() => _selectedCategory = cat),
                    ),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 14),
          PlechapSectionHeader(
            title: 'À la une',
            actionLabel: 'Voir tout',
            onAction: () => context.push('/shops'),
          ),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 10,
            crossAxisSpacing: 10,
            childAspectRatio: 0.72,
            children: [
              for (final p in _featured)
                PlechapProductCard(
                  name: p.name,
                  shopName: shopById(p.shopId)?.name ?? '',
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

/// Recherche + résultats.
class SearchPage extends StatefulWidget {
  const SearchPage({super.key});

  @override
  State<SearchPage> createState() => _SearchPageState();
}

class _SearchPageState extends State<SearchPage> {
  final _query = TextEditingController();
  String _category = 'Tout';

  List<DemoProduct> get _results {
    var list = demoProducts;
    if (_query.text.isNotEmpty) {
      final q = _query.text.toLowerCase();
      list = list.where((p) => p.name.toLowerCase().contains(q)).toList();
    }
    if (_category != 'Tout') {
      list = list.where((p) => p.category == _category).toList();
    }
    return list;
  }

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: PlechapAppHeader(
        greetingName: demoUserName,
        roleLabel: 'Client',
        onNotificationsTap: () => context.push('/notifications'),
      ),
      bottomNav: const SizedBox.shrink(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          PlechapTextField(
            controller: _query,
            hint: 'Rechercher un article, une boutique',
            prefixIcon: Icons.search,
            onChanged: (_) => setState(() {}),
          ),
          const SizedBox(height: 12),
          SizedBox(
            height: 34,
            child: ListView(
              scrollDirection: Axis.horizontal,
              children: [
                for (final cat in ['Tout', ...demoCategories])
                  Padding(
                    padding: const EdgeInsets.only(right: 6),
                    child: PlechapChip(
                      label: cat,
                      selected: _category == cat,
                      onTap: () => setState(() => _category = cat),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          if (_results.isEmpty)
            const PlechapEmptyState(
              icon: Icons.search_off,
              title: 'Aucun résultat',
              message: 'Essayez un autre mot-clé ou une autre catégorie.',
            )
          else ...[
            Text(
              '${_results.length} résultat(s)',
              style: AppTypography.labelSmall(color: AppColors.textSecondary),
            ),
            const SizedBox(height: 10),
            GridView.count(
              crossAxisCount: 2,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              mainAxisSpacing: 10,
              crossAxisSpacing: 10,
              childAspectRatio: 0.72,
              children: [
                for (final p in _results)
                  PlechapProductCard(
                    name: p.name,
                    shopName: shopById(p.shopId)?.name ?? '',
                    price: p.priceLabel,
                    onTap: () => context.push('/product/${p.id}'),
                  ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

/// Catégories.
class CategoriesPage extends StatelessWidget {
  const CategoriesPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Catégories'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: GridView.count(
        crossAxisCount: 2,
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        mainAxisSpacing: 10,
        crossAxisSpacing: 10,
        childAspectRatio: 2.4,
        children: [
          for (final cat in demoCategories)
            PlechapCard(
              onTap: () =>
                  context.push('/category/${Uri.encodeComponent(cat)}'),
              child: Row(
                children: [
                  Container(
                    width: 40,
                    height: 40,
                    decoration: BoxDecoration(
                      color: AppColors.cream,
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: const Icon(
                      Icons.category_outlined,
                      color: AppColors.primary,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      cat,
                      style: AppTypography.bodyMedium().copyWith(
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                  const Icon(
                    Icons.chevron_right,
                    color: AppColors.textSecondary,
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }
}

/// Liste des boutiques.
class ShopsPage extends StatelessWidget {
  const ShopsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Boutiques'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        children: [
          for (final s in demoShops) ...[
            PlechapShopCard(
              name: s.name,
              meta:
                  '${s.quarter} · ${s.category} · ${s.rating.toStringAsFixed(1)}/5',
              onTap: () => context.push('/shop/${s.id}'),
            ),
            const SizedBox(height: 10),
          ],
        ],
      ),
    );
  }
}
