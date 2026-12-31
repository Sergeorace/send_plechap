import 'package:material_ui/material_ui.dart';
import 'package:go_router/go_router.dart';

import 'api.dart';

class HomePage extends StatefulWidget {
  const HomePage({super.key});

  @override
  State<HomePage> createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> {
  final ApiClient _api = ApiClient();
  final TextEditingController _search = TextEditingController();
  final TextEditingController _tracking = TextEditingController();

  Future<Home>? _home;

  @override
  void dispose() {
    _search.dispose();
    _tracking.dispose();
    super.dispose();
  }

  Future<Home> _load() => _home ??= _api.home();

  void _reload() {
    setState(() => _home = null);
    _load();
  }

  void _openSearch([String? q, String? category, String? shop]) {
    final query = <String, String>{
      if (q != null && q.isNotEmpty) 'q': q,
      if (category != null && category.isNotEmpty) 'category': category,
      if (shop != null && shop.isNotEmpty) 'shop': shop,
    };
    context.push('/search${query.isEmpty ? '' : '?${query.entries.map((e) => '${e.key}=${Uri.encodeComponent(e.value)}').join('&')}'}');
  }

  void _openTracking(String code) {
    if (code.trim().isEmpty) return;
    context.push('/track?code=${Uri.encodeComponent(code.trim())}');
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Pléchap'),
        actions: [
          IconButton(
            tooltip: 'Suivre un colis',
            icon: const Icon(Icons.local_shipping_outlined),
            onPressed: () => _openTracking(_tracking.text),
          ),
        ],
      ),
      body: FutureBuilder<Home>(
        future: _load(),
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.cloud_off, size: 48),
                    const SizedBox(height: 12),
                    Text('Impossible de charger la vitrine.\n${snapshot.error}', textAlign: TextAlign.center),
                    const SizedBox(height: 16),
                    FilledButton(onPressed: _reload, child: const Text('Réessayer')),
                  ],
                ),
              ),
            );
          }

          final home = snapshot.data!;
          return CustomScrollView(
            slivers: [
              SliverToBoxAdapter(
                child: _Hero(banner: home.banners.isEmpty ? null : home.banners.first),
              ),
              SliverToBoxAdapter(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
                  child: Column(
                    children: [
                      TextField(
                        controller: _search,
                        textInputAction: TextInputAction.search,
                        onSubmitted: (value) => _openSearch(value),
                        decoration: InputDecoration(
                          hintText: 'Rechercher un produit, une boutique…',
                          prefixIcon: const Icon(Icons.search),
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(16)),
                          suffixIcon: IconButton(
                            icon: const Icon(Icons.send_outlined),
                            onPressed: () => _openSearch(_search.text),
                          ),
                        ),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: _tracking,
                        decoration: InputDecoration(
                          hintText: 'Suivre un colis par code',
                          prefixIcon: const Icon(Icons.local_shipping_outlined),
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(16)),
                          suffixIcon: TextButton(onPressed: () => _openTracking(_tracking.text), child: const Text('Suivre')),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              SliverToBoxAdapter(
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                  child: Row(
                    children: [
                      const Icon(Icons.grid_view_rounded, size: 20),
                      const SizedBox(width: 8),
                      Text('Catégories', style: Theme.of(context).textTheme.titleMedium),
                      const Spacer(),
                      Text('${home.availableCouriersCount} livreurs disponibles', style: Theme.of(context).textTheme.labelMedium),
                    ],
                  ),
                ),
              ),
              SliverToBoxAdapter(
                child: SizedBox(
                  height: 110,
                  child: ListView.separated(
                    scrollDirection: Axis.horizontal,
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    itemCount: home.categories.length,
                    separatorBuilder: (_, __) => const SizedBox(width: 8),
                    itemBuilder: (_, index) {
                      final category = home.categories[index];
                      return _CategoryChip(
                        category: category,
                        onTap: () => _openSearch(null, category.slug),
                      );
                    },
                  ),
                ),
              ),
              if (home.featuredProducts.isNotEmpty)
                SliverToBoxAdapter(
                  child: _SectionTitle('Produits à la une', onMore: () => _openSearch()),
                ),
              if (home.featuredProducts.isNotEmpty)
                SliverPadding(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  sliver: SliverGrid(
                    gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                      crossAxisCount: 2,
                      mainAxisSpacing: 12,
                      crossAxisSpacing: 12,
                      childAspectRatio: 0.78,
                    ),
                    delegate: SliverChildBuilderDelegate(
                      (_, index) {
                        final product = home.featuredProducts[index];
                        return _ProductCard(
                          product: product,
                          onTap: () => context.push('/product/${product.id}'),
                        );
                      },
                      childCount: home.featuredProducts.length,
                    ),
                  ),
                ),
              if (home.newShops.isNotEmpty) ...[
                SliverToBoxAdapter(
                  child: _SectionTitle('Nouvelles boutiques'),
                ),
                SliverToBoxAdapter(
                  child: ListView.separated(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    itemCount: home.newShops.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 8),
                    itemBuilder: (_, index) {
                      final shop = home.newShops[index];
                      return Card(
                        child: ListTile(
                          title: Text(shop.name),
                          subtitle: Text('${shop.productsCount} articles · ${shop.description}'),
                          trailing: const Icon(Icons.arrow_forward_rounded),
                          onTap: () => _openSearch(null, null, shop.slug),
                        ),
                      );
                    },
                  ),
                ),
              ],
              const SliverToBoxAdapter(child: _Footer()),
            ],
          );
        },
      ),
    );
  }
}

class _Hero extends StatelessWidget {
  const _Hero({this.banner});

  final PromoBanner? banner;

  @override
  Widget build(BuildContext context) {
    final title = banner?.title ?? 'La vente locale, livrée en confiance';
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.fromLTRB(24, 32, 24, 40),
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [Color(0xFFE8590C), Color(0xFF111111)],
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 30,
              fontWeight: FontWeight.bold,
              letterSpacing: -0.5,
            ),
          ),
          const SizedBox(height: 8),
          const Text(
            'Boutiques locales, produits vérifiés et livraison suivie au Togo.',
            style: TextStyle(color: Colors.white70, fontSize: 15),
          ),
          const SizedBox(height: 20),
          FilledButton.icon(
            onPressed: () => context.push('/search'),
            icon: const Icon(Icons.shopping_cart_outlined),
            label: const Text('Voir le catalogue'),
          ),
        ],
      ),
    );
  }
}

class _CategoryChip extends StatelessWidget {
  const _CategoryChip({required this.category, required this.onTap});

  final Category category;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Theme.of(context).colorScheme.surface,
      borderRadius: BorderRadius.circular(16),
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(Icons.shopping_cart_outlined, size: 24),
              const SizedBox(height: 8),
              SizedBox(
                width: 110,
                child: Text(category.name, maxLines: 2, overflow: TextOverflow.ellipsis),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _SectionTitle extends StatelessWidget {
  const _SectionTitle(this.title, {this.onMore});

  final String title;
  final VoidCallback? onMore;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 24, 16, 12),
      child: Row(
        children: [
          Text(title, style: Theme.of(context).textTheme.titleLarge),
          const Spacer(),
          if (onMore != null)
            TextButton(onPressed: onMore, child: const Text('Tout voir')),
        ],
      ),
    );
  }
}

class _ProductCard extends StatelessWidget {
  const _ProductCard({required this.product, required this.onTap});

  final Product product;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: Container(
                width: double.infinity,
                decoration: const BoxDecoration(
                  gradient: LinearGradient(colors: [Color(0xFFFF8A3D), Color(0xFFE8590C)]),
                ),
                child: const Icon(Icons.shopping_cart_outlined, color: Colors.white, size: 40),
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    product.title,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                  const SizedBox(height: 4),
                  Text(product.shopName, style: Theme.of(context).textTheme.bodySmall),
                  const SizedBox(height: 6),
                  Text(
                    '${product.price} FCFA',
                    style: const TextStyle(fontWeight: FontWeight.bold, color: Color(0xFFE8590C)),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _Footer extends StatelessWidget {
  const _Footer();

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 32, 16, 48),
      child: Text(
        'Pléchap — la vente locale, livrée en confiance. Données de démonstration locales.',
        textAlign: TextAlign.center,
        style: Theme.of(context).textTheme.bodySmall,
      ),
    );
  }
}