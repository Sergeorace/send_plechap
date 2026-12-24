/// Données de démonstration pour l'espace livreur — FCFA, Lomé.
library;

class DemoMission {
  const DemoMission({
    required this.id,
    required this.pickup,
    required this.dropoff,
    required this.shop,
    required this.client,
    required this.distanceKm,
    required this.fee,
    required this.cashAmount,
    required this.expiresIn,
    this.type = 'standard',
  });

  final String id;
  final String pickup;
  final String dropoff;
  final String shop;
  final String client;
  final double distanceKm;
  final int fee;
  final int cashAmount;
  final String expiresIn;
  final String type;

  String get feeLabel =>
      '${fee.toString().replaceAllMapped(RegExp(r'(\d)(?=(\d{3})+$)'), (m) => '${m[1]} ')} FCFA';
  String get cashLabel =>
      '${cashAmount.toString().replaceAllMapped(RegExp(r'(\d)(?=(\d{3})+$)'), (m) => '${m[1]} ')} FCFA';
}

class DemoEarning {
  const DemoEarning({
    required this.reference,
    required this.client,
    required this.fee,
    required this.status,
    required this.date,
  });

  final String reference;
  final String client;
  final int fee;
  final String status;
  final String date;

  String get feeLabel =>
      '${fee.toString().replaceAllMapped(RegExp(r'(\d)(?=(\d{3})+$)'), (m) => '${m[1]} ')} FCFA';
}

const List<DemoMission> demoMissions = [
  DemoMission(
    id: 'M-1042',
    pickup: 'Kossi Mode — Tokoin',
    dropoff: 'Rue de la Paix, Bè',
    shop: 'Kossi Mode',
    client: 'Afi',
    distanceKm: 4.2,
    fee: 1500,
    cashAmount: 13500,
    expiresIn: '0:45',
  ),
  DemoMission(
    id: 'M-1043',
    pickup: 'Naturelle — Bè',
    dropoff: 'Cacavéli, derrière la mosquée',
    shop: 'Naturelle',
    client: 'Edem',
    distanceKm: 6.8,
    fee: 1800,
    cashAmount: 5000,
    expiresIn: '1:20',
    type: 'express',
  ),
  DemoMission(
    id: 'M-1044',
    pickup: 'Tech Golfe — Adidogomé',
    dropoff: 'Grand Marché, allée 12',
    shop: 'Tech Golfe',
    client: 'Ama',
    distanceKm: 3.1,
    fee: 1200,
    cashAmount: 6500,
    expiresIn: '2:05',
  ),
];

const List<DemoEarning> demoEarnings = [
  DemoEarning(
    reference: 'PC-000124',
    client: 'Edem',
    fee: 900,
    status: 'Versée',
    date: 'Aujourd’hui',
  ),
  DemoEarning(
    reference: 'PC-000119',
    client: 'Ama',
    fee: 800,
    status: 'Versée',
    date: 'Hier',
  ),
  DemoEarning(
    reference: 'PC-000115',
    client: 'Kodjo',
    fee: 1000,
    status: 'En attente',
    date: 'Hier',
  ),
  DemoEarning(
    reference: 'PC-000108',
    client: 'Afi',
    fee: 1100,
    status: 'Versée',
    date: 'Lundi',
  ),
];

/// Plafond d'argent liquide transportable (règle métier : 100 000 FCFA).
const int cashFloatCapFcfa = 100000;
