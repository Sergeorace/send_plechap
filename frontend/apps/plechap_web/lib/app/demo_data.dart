/// Données de démonstration web Pléchap — contexte togolais.
library;

class Shop {
  const Shop({
    required this.id,
    required this.name,
    required this.quarter,
    required this.category,
    this.rating = 4.5,
  });
  final String id;
  final String name;
  final String quarter;
  final String category;
  final double rating;
}

class Product {
  const Product({
    required this.id,
    required this.name,
    required this.shopId,
    required this.price,
    required this.category,
  });
  final String id;
  final String name;
  final String shopId;
  final int price;
  final String category;

  String get priceLabel =>
      '${price.toString().replaceAllMapped(RegExp(r'(\d)(?=(\d{3})+$)'), (m) => '${m[1]} ')} FCFA';
}

const List<Shop> shops = [
  Shop(id: 's1', name: 'Kossi Mode', quarter: 'Tokoin', category: 'Mode'),
  Shop(id: 's2', name: 'Atelier Lomé', quarter: 'Bè', category: 'Mode'),
  Shop(id: 's3', name: 'Naturelle', quarter: 'Bè', category: 'Beauté'),
  Shop(
    id: 's4',
    name: 'Tech Golfe',
    quarter: 'Adidogomé',
    category: 'Électronique',
  ),
  Shop(
    id: 's5',
    name: 'Saveurs du Marché',
    quarter: 'Grand Marché',
    category: 'Cuisine',
  ),
  Shop(
    id: 's6',
    name: 'Fournitures Scolaires',
    quarter: 'Cacavéli',
    category: 'Fournitures',
  ),
];

const List<Product> products = [
  Product(
    id: 'p1',
    name: 'Robe en wax',
    shopId: 's1',
    price: 12500,
    category: 'Mode',
  ),
  Product(
    id: 'p2',
    name: 'Sac à main',
    shopId: 's2',
    price: 8000,
    category: 'Mode',
  ),
  Product(
    id: 'p3',
    name: 'Savon karité',
    shopId: 's3',
    price: 2500,
    category: 'Beauté',
  ),
  Product(
    id: 'p4',
    name: 'Écouteurs bluetooth',
    shopId: 's4',
    price: 6000,
    category: 'Électronique',
  ),
  Product(
    id: 'p5',
    name: 'Pagne bogolan 6 yards',
    shopId: 's1',
    price: 15000,
    category: 'Mode',
  ),
  Product(
    id: 'p6',
    name: 'Chemise en lin',
    shopId: 's2',
    price: 7000,
    category: 'Mode',
  ),
  Product(
    id: 'p7',
    name: 'Huile de karité 250ml',
    shopId: 's3',
    price: 3500,
    category: 'Beauté',
  ),
  Product(
    id: 'p8',
    name: 'Câble USB-C 1m',
    shopId: 's4',
    price: 1500,
    category: 'Électronique',
  ),
  Product(
    id: 'p9',
    name: 'Attiéké poulet',
    shopId: 's5',
    price: 3000,
    category: 'Cuisine',
  ),
  Product(
    id: 'p10',
    name: 'Cahier 96 pages x10',
    shopId: 's6',
    price: 4500,
    category: 'Fournitures',
  ),
];

const List<String> categories = [
  'Mode',
  'Beauté',
  'Cuisine',
  'Électronique',
  'Fournitures',
];

/// Commandes commerçant (maquette : PC-XXXXXX).
class MerchantOrder {
  const MerchantOrder({
    required this.reference,
    required this.client,
    required this.items,
    required this.amount,
    required this.status,
    required this.payment,
  });

  final String reference;
  final String client;
  final String items;
  final int amount;
  final String status;
  final String payment;

  String get amountLabel =>
      '${amount.toString().replaceAllMapped(RegExp(r'(\d)(?=(\d{3})+$)'), (m) => '${m[1]} ')} FCFA';
}

const List<MerchantOrder> demoMerchantOrders = [
  MerchantOrder(
    reference: 'PC-000127',
    client: 'Afi',
    items: 'Robe en wax x1',
    amount: 12500,
    status: 'À confirmer',
    payment: 'Mobile money',
  ),
  MerchantOrder(
    reference: 'PC-000126',
    client: 'Kodjo',
    items: 'Chemise x2',
    amount: 14000,
    status: 'En préparation',
    payment: 'À la livraison',
  ),
  MerchantOrder(
    reference: 'PC-000125',
    client: 'Ama',
    items: 'Pagne x1',
    amount: 15000,
    status: 'En livraison',
    payment: 'Payée',
  ),
  MerchantOrder(
    reference: 'PC-000124',
    client: 'Edem',
    items: 'Boubou x1',
    amount: 22000,
    status: 'Livrée',
    payment: 'T-Money',
  ),
];

Shop? shopById(String id) {
  for (final s in shops) {
    if (s.id == id) return s;
  }
  return null;
}

/// Tableaux de bord — valeurs de démonstration.
const Map<String, String> dashboardStats = {
  'client_orders': '12',
  'client_spent': '84 500 FCFA',
  'merchant_revenue': '1 240 000 FCFA',
  'merchant_orders': '86',
  'admin_users': '12 480',
  'admin_deliveries': '8 932',
};
