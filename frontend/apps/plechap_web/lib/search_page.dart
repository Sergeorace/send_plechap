import 'package:material_ui/material_ui.dart';
import 'package:go_router/go_router.dart';

import 'api.dart';

class SearchPage extends StatefulWidget {
  const SearchPage({
    super.key,
    this.q,
    this.category,
    this.shop,
  });

  final String? q;
  final String? category;
  final String? shop;

  @override
  State<SearchPage> createState() => _SearchPageState();
}

class _SearchPageState extends State<SearchPage> {
  final ApiClient _api = ApiClient();
  late Future<List<Product>> _future = _api.products(q: widget.q, category: widget.category, shop: widget.shop);

  void _reload() {
    setState(() => _future = _api.products(q: widget.q, category: widget.category, shop: widget.shop));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.q != null && widget.q!.isNotEmpty
            ? 'Résultats : ${widget.q}'
            : (widget.category != null ? 'Catégorie' : 'Catalogue')),
      ),
      body: FutureBuilder<List<Product>>(
        future: _future,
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
                    Text('Impossible de charger le catalogue.\n${snapshot.error}', textAlign: TextAlign.center),
                    const SizedBox(height: 16),
                    FilledButton(onPressed: _reload, child: const Text('Réessayer')),
                  ],
                ),
              ),
            );
          }

          final products = snapshot.data!;
          if (products.isEmpty) {
            return const Center(child: Text('Aucun produit trouvé.'));
          }

          return ListView.builder(
            padding: const EdgeInsets.all(16),
            itemCount: products.length,
            itemBuilder: (_, index) {
              final product = products[index];
              return Card(
                child: ListTile(
                  leading: const _Placeholder(),
                  title: Text(product.title),
                  subtitle: Text('${product.shopName} · ${product.categoryName}'),
                  trailing: Text('${product.price} FCFA'),
                  onTap: () => context.push('/product/${product.id}'),
                ),
              );
            },
          );
        },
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