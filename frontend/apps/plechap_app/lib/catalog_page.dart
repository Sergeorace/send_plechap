import 'package:material_ui/material_ui.dart';

import 'api.dart';

class CatalogPage extends StatefulWidget {
  const CatalogPage({super.key, this.category});

  final String? category;

  @override
  State<CatalogPage> createState() => _CatalogPageState();
}

class _CatalogPageState extends State<CatalogPage> {
  final ApiClient _api = ApiClient();
  final TextEditingController _search = TextEditingController();

  late Future<List<Product>> _future = _api.products(category: widget.category);

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  void _searchProducts() {
    final query = _search.text.trim();
    setState(() => _future = _api.products(q: query.isEmpty ? null : query, category: widget.category));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.category != null ? 'Catégorie' : 'Catalogue')),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: TextField(
              controller: _search,
              textInputAction: TextInputAction.search,
              onSubmitted: (_) => _searchProducts(),
              decoration: InputDecoration(
                hintText: 'Rechercher un produit…',
                prefixIcon: const Icon(Icons.search),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(16)),
                suffixIcon: IconButton(icon: const Icon(Icons.send_outlined), onPressed: _searchProducts),
              ),
            ),
          ),
          Expanded(
            child: FutureBuilder<List<Product>>(
              future: _future,
              builder: (context, snapshot) {
                if (snapshot.connectionState != ConnectionState.done) {
                  return const Center(child: CircularProgressIndicator());
                }
                if (snapshot.hasError) {
                  return Center(child: Text('Impossible de charger le catalogue.\n${snapshot.error}'));
                }
                final products = snapshot.data!;
                if (products.isEmpty) {
                  return const Center(child: Text('Aucun produit trouvé.'));
                }
                return ListView.separated(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  itemCount: products.length,
                  separatorBuilder: (_, __) => const SizedBox(height: 8),
                  itemBuilder: (_, index) {
                    final product = products[index];
                    return Card(
                      child: ListTile(
                        leading: const _Placeholder(),
                        title: Text(product.title),
                        subtitle: Text('${product.shopName} · ${product.price} FCFA'),
                        trailing: product.stock > 0 ? const Icon(Icons.check_circle, color: Colors.green) : const Icon(Icons.error_outline),
                        onTap: () => _showProduct(context, product),
                      ),
                    );
                  },
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  void _showProduct(BuildContext context, Product product) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(product.title),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(product.shopName),
            Text(product.categoryName),
            const SizedBox(height: 8),
            Text('${product.price} FCFA'),
            const SizedBox(height: 8),
            Text(product.description),
          ],
        ),
        actions: [TextButton(onPressed: () => Navigator.pop(context), child: const Text('Fermer'))],
      ),
    );
  }
}

class _Placeholder extends StatelessWidget {
  const _Placeholder();

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 56,
      height: 56,
      decoration: const BoxDecoration(
        gradient: LinearGradient(colors: [Color(0xFFFF8A3D), Color(0xFFE8590C)]),
        borderRadius: BorderRadius.all(Radius.circular(12)),
      ),
      child: const Icon(Icons.shopping_cart_outlined, color: Colors.white),
    );
  }
}