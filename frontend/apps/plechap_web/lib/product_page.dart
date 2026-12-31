import 'package:material_ui/material_ui.dart';
import 'package:go_router/go_router.dart';

import 'api.dart';

class ProductPage extends StatefulWidget {
  const ProductPage({super.key, required this.id});

  final int id;

  @override
  State<ProductPage> createState() => _ProductPageState();
}

class _ProductPageState extends State<ProductPage> {
  final ApiClient _api = ApiClient();
  late final Future<Product> _future = _api.product(widget.id);

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Fiche produit')),
      body: FutureBuilder<Product>(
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
                    const Text('Produit introuvable.'),
                    const SizedBox(height: 16),
                    FilledButton(onPressed: () => context.pop(), child: const Text('Retour')),
                  ],
                ),
              ),
            );
          }

          final product = snapshot.data!;
          return ListView(
            padding: const EdgeInsets.all(20),
            children: [
              Container(
                height: 220,
                decoration: const BoxDecoration(
                  gradient: LinearGradient(colors: [Color(0xFFFF8A3D), Color(0xFFE8590C)]),
                  borderRadius: BorderRadius.all(Radius.circular(20)),
                ),
                child: const Icon(Icons.shopping_cart_outlined, color: Colors.white, size: 64),
              ),
              const SizedBox(height: 20),
              Text(product.title, style: Theme.of(context).textTheme.headlineSmall),
              const SizedBox(height: 6),
              Text('${product.shopName} · ${product.categoryName}', style: Theme.of(context).textTheme.bodyMedium),
              const SizedBox(height: 16),
              Text(
                '${product.price} FCFA',
                style: const TextStyle(fontSize: 24, fontWeight: FontWeight.bold, color: Color(0xFFE8590C)),
              ),
              const SizedBox(height: 20),
              Text(product.description, style: Theme.of(context).textTheme.bodyLarge),
              const SizedBox(height: 20),
              _InfoRow(label: 'Stock', value: product.stock > 0 ? '${product.stock} disponible(s)' : 'Épuisé'),
              _InfoRow(label: 'Condition', value: product.conditionLabel),
              _InfoRow(label: 'Encaissement', value: 'Mobile money ou paiement à la livraison'),
              const SizedBox(height: 24),
              FilledButton.icon(
                onPressed: () => context.push('/search?shop=${Uri.encodeComponent(product.shopSlug)}'),
                icon: const Icon(Icons.storefront_outlined),
                label: const Text('Voir la boutique'),
              ),
            ],
          );
        },
      ),
    );
  }
}

class _InfoRow extends StatelessWidget {
  const _InfoRow({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8),
      child: Row(
        children: [
          SizedBox(
            width: 140,
            child: Text(label, style: Theme.of(context).textTheme.bodySmall),
          ),
          Expanded(child: Text(value, style: Theme.of(context).textTheme.bodyMedium)),
        ],
      ),
    );
  }
}