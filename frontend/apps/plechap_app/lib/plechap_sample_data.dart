import 'package:material_ui/material_ui.dart';


enum PlechapSection { produits, services }

class PlechapCategory {
  const PlechapCategory(this.name);
  final String name;
}

class PlechapFilter {
  const PlechapFilter(this.label);
  final String label;
}

class PlechapPromo {
  const PlechapPromo({
    required this.title,
    required this.subtitle,
    required this.color,
  });
  final String title;
  final String subtitle;
  final Color color;
}

class PlechapVenue {
  const PlechapVenue({
    required this.name,
    required this.meta,
    this.tag,
  });
  final String name;
  final String meta;
  final String? tag;
}

class PlechapNavItem {
  const PlechapNavItem({
    required this.label,
    required this.icon,
  });
  final String label;
  final IconData icon;
}

final List<PlechapCategory> plechapCategories = const [
  PlechapCategory('Tout'),
  PlechapCategory('Mode'),
  PlechapCategory('Électronique'),
  PlechapCategory('Maison'),
  PlechapCategory('Alimentation'),
  PlechapCategory('Beauté'),
  PlechapCategory('Sport'),
  PlechapCategory('Auto'),
];

final List<PlechapFilter> plechapFilters = const [
  PlechapFilter('Nouveauté'),
  PlechapFilter('Populaire'),
  PlechapFilter('En stock'),
  PlechapFilter('Livraison rapide'),
];

final List<PlechapPromo> plechapPromos = const [
  PlechapPromo(
    title: 'Livraison offerte dès 10 000 FCFA',
    subtitle: 'Sur les boutiques partenaires de Tokoin',
    color: Color(0xFFE8590C),
  ),
  PlechapPromo(
    title: 'Nouveauté mode',
    subtitle: 'T-shirts, sneakers et accessoires',
    color: Color(0xFF111111),
  ),
  PlechapPromo(
    title: 'Électronique',
    subtitle: 'Écouteurs et chargeurs chez Tech Lomé',
    color: Color(0xFF1E9E5A),
  ),
];

final List<PlechapVenue> plechapFastest = const [
  PlechapVenue(name: 'Moda Togola', meta: 'Tokoin · 5 min', tag: 'La plus proche'),
  PlechapVenue(name: 'Tech Lomé', meta: 'Centre-ville · 8 min', tag: 'Électronique'),
  PlechapVenue(name: 'Cuisine & Maison', meta: 'Bè · 12 min', tag: 'Maison'),
];

final List<PlechapVenue> plechapTopRated = const [
  PlechapVenue(name: 'Moda Togola', meta: '★ 4,8 · 212 avis', tag: 'Vêtement'),
  PlechapVenue(name: 'Tech Lomé', meta: '★ 4,6 · 148 avis', tag: 'Électronique'),
  PlechapVenue(name: 'Cuisine & Maison', meta: '★ 4,5 · 96 avis', tag: 'Maison'),
];

final List<PlechapNavItem> plechapNavItems = const [
  PlechapNavItem(label: 'Accueil', icon: Icons.home_outlined),
  PlechapNavItem(label: 'Catalogue', icon: Icons.storefront_outlined),
  PlechapNavItem(label: 'Suivi', icon: Icons.local_shipping_outlined),
  PlechapNavItem(label: 'Compte', icon: Icons.person_outline),
];