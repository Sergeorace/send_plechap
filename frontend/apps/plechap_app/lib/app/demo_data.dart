/// Données de démonstration Pléchap — contexte togolais (FCFA, Lomé, T-Money).
/// Servent en attendant le branchement sur l'API `/api/v1`.
library;

class DemoShop {
  const DemoShop({
    required this.id,
    required this.name,
    required this.quarter,
    required this.category,
    this.verified = true,
    this.rating = 4.6,
  });

  final String id;
  final String name;
  final String quarter;
  final String category;
  final bool verified;
  final double rating;
}

class DemoProduct {
  const DemoProduct({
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

class DemoOrder {
  const DemoOrder({
    required this.reference,
    required this.client,
    required this.items,
    required this.amount,
    required this.status,
    required this.payment,
    this.courier,
    this.trackingCode = 'PLC-7F3K',
  });

  final String reference;
  final String client;
  final String items;
  final int amount;
  final String status;
  final String payment;
  final String? courier;
  final String trackingCode;

  String get amountLabel =>
      '${amount.toString().replaceAllMapped(RegExp(r'(\d)(?=(\d{3})+$)'), (m) => '${m[1]} ')} FCFA';
}

const List<DemoShop> demoShops = [
  DemoShop(id: 's1', name: 'Kossi Mode', quarter: 'Tokoin', category: 'Mode'),
  DemoShop(id: 's2', name: 'Atelier Lomé', quarter: 'Bè', category: 'Mode'),
  DemoShop(id: 's3', name: 'Naturelle', quarter: 'Bè', category: 'Beauté'),
  DemoShop(
    id: 's4',
    name: 'Tech Golfe',
    quarter: 'Adidogomé',
    category: 'Électronique',
  ),
  DemoShop(
    id: 's5',
    name: 'Saveurs du Marché',
    quarter: 'Grand Marché',
    category: 'Cuisine',
  ),
  DemoShop(
    id: 's6',
    name: 'Fournitures Scolaires',
    quarter: 'Cacavéli',
    category: 'Fournitures',
  ),
];

const List<DemoProduct> demoProducts = [
  DemoProduct(
    id: 'p1',
    name: 'Robe en wax',
    shopId: 's1',
    price: 12500,
    category: 'Mode',
  ),
  DemoProduct(
    id: 'p2',
    name: 'Sac à main',
    shopId: 's2',
    price: 8000,
    category: 'Mode',
  ),
  DemoProduct(
    id: 'p3',
    name: 'Savon karité',
    shopId: 's3',
    price: 2500,
    category: 'Beauté',
  ),
  DemoProduct(
    id: 'p4',
    name: 'Écouteurs bluetooth',
    shopId: 's4',
    price: 6000,
    category: 'Électronique',
  ),
  DemoProduct(
    id: 'p5',
    name: 'Pagne bogolan 6 yards',
    shopId: 's1',
    price: 15000,
    category: 'Mode',
  ),
  DemoProduct(
    id: 'p6',
    name: 'Chemise en lin',
    shopId: 's2',
    price: 7000,
    category: 'Mode',
  ),
  DemoProduct(
    id: 'p7',
    name: 'Huile de karité 250ml',
    shopId: 's3',
    price: 3500,
    category: 'Beauté',
  ),
  DemoProduct(
    id: 'p8',
    name: 'Câble USB-C 1m',
    shopId: 's4',
    price: 1500,
    category: 'Électronique',
  ),
  DemoProduct(
    id: 'p9',
    name: 'Attiéké poulet',
    shopId: 's5',
    price: 3000,
    category: 'Cuisine',
  ),
  DemoProduct(
    id: 'p10',
    name: 'Cahier 96 pages x10',
    shopId: 's6',
    price: 4500,
    category: 'Fournitures',
  ),
  DemoProduct(
    id: 'p11',
    name: 'Boubou brodé',
    shopId: 's1',
    price: 22000,
    category: 'Mode',
  ),
  DemoProduct(
    id: 'p12',
    name: 'Crème pour mains',
    shopId: 's3',
    price: 2000,
    category: 'Beauté',
  ),
];

const List<String> demoCategories = [
  'Mode',
  'Beauté',
  'Cuisine',
  'Électronique',
  'Fournitures',
];

const List<DemoOrder> demoOrders = [
  DemoOrder(
    reference: 'PC-000127',
    client: 'Afi',
    items: 'Robe en wax x1',
    amount: 13500,
    status: 'En cours de livraison',
    payment: 'T-Money',
    courier: 'Yao',
  ),
  DemoOrder(
    reference: 'PC-000124',
    client: 'Edem',
    items: 'Sac à main x1',
    amount: 9000,
    status: 'Livrée',
    payment: 'À la livraison',
  ),
  DemoOrder(
    reference: 'PC-000119',
    client: 'Ama',
    items: 'Savon karité x2',
    amount: 5000,
    status: 'Livrée',
    payment: 'Flooz',
  ),
  DemoOrder(
    reference: 'PC-000112',
    client: 'Kodjo',
    items: 'Écouteurs x1',
    amount: 6500,
    status: 'Annulée',
    payment: 'T-Money',
  ),
];

const List<DemoOrder> demoMerchantOrders = [
  DemoOrder(
    reference: 'PC-000127',
    client: 'Afi',
    items: 'Robe en wax x1',
    amount: 12500,
    status: 'À confirmer',
    payment: 'Mobile money',
  ),
  DemoOrder(
    reference: 'PC-000126',
    client: 'Kodjo',
    items: 'Chemise x2',
    amount: 14000,
    status: 'En préparation',
    payment: 'À la livraison',
  ),
  DemoOrder(
    reference: 'PC-000125',
    client: 'Ama',
    items: 'Pagne x1',
    amount: 15000,
    status: 'En livraison',
    payment: 'Payée',
  ),
  DemoOrder(
    reference: 'PC-000124',
    client: 'Edem',
    items: 'Boubou x1',
    amount: 22000,
    status: 'Livrée',
    payment: 'T-Money',
  ),
];

const String demoUserName = 'Afi';
const String demoUserPhone = '90 00 00 00';
