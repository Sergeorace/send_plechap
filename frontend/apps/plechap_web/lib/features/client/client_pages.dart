import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../../app/dashboard_shell.dart';
import '../../app/demo_data.dart';

/// Espaces client Web — mêmes écrans que l'app, adaptés desktop.

const List<PlechapNavSection> clientSections = [
  PlechapNavSection(
    label: 'Espace client',
    items: [
      PlechapNavEntry(
        icon: Icons.dashboard_outlined,
        label: 'Tableau de bord',
        route: '/client',
      ),
      PlechapNavEntry(
        icon: Icons.receipt_long_outlined,
        label: 'Mes commandes',
        route: '/client/orders',
      ),
      PlechapNavEntry(
        icon: Icons.local_shipping_outlined,
        label: 'Suivi',
        route: '/client/tracking',
      ),
      PlechapNavEntry(
        icon: Icons.place_outlined,
        label: 'Mes adresses',
        route: '/client/addresses',
      ),
      PlechapNavEntry(
        icon: Icons.account_balance_wallet_outlined,
        label: 'Portefeuille',
        route: '/client/wallet',
      ),
      PlechapNavEntry(
        icon: Icons.swap_vert,
        label: 'Transactions',
        route: '/client/transactions',
      ),
      PlechapNavEntry(
        icon: Icons.favorite_border,
        label: 'Mes favoris',
        route: '/client/favorites',
      ),
      PlechapNavEntry(
        icon: Icons.rate_review_outlined,
        label: 'Mes avis',
        route: '/client/reviews',
      ),
      PlechapNavEntry(
        icon: Icons.notifications_outlined,
        label: 'Notifications',
        route: '/client/notifications',
      ),
      PlechapNavEntry(
        icon: Icons.help_outline,
        label: 'Aide & support',
        route: '/client/help',
      ),
      PlechapNavEntry(
        icon: Icons.settings_outlined,
        label: 'Paramètres',
        route: '/client/settings',
      ),
      PlechapNavEntry(
        icon: Icons.shield_outlined,
        label: 'Sécurité',
        route: '/client/security',
      ),
      PlechapNavEntry(
        icon: Icons.person_outline,
        label: 'Profil',
        route: '/client/profile',
      ),
    ],
  ),
];

class ClientDashboard extends StatelessWidget {
  const ClientDashboard({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Pléchap',
      sections: clientSections,
      currentRoute: '/client',
      child: DashboardPage(
        kpis: const [
          ('Commandes', '12', 'ce mois-ci'),
          ('Total dépensé', '84 500 FCFA', 'ce mois-ci'),
          ('En cours', '2', 'livraisons actives'),
          ('Favoris', '8', 'articles sauvegardés'),
        ],
        recentTitle: 'Commandes récentes',
        chartLabel: 'Dépenses par mois',
        rows: const [
          ('PC-000128', 'Kossi Mode · 13 500 FCFA', 'En livraison'),
          ('PC-000124', 'Atelier Lomé · 9 000 FCFA', 'Livrée'),
          ('PC-000119', 'Naturelle · 5 000 FCFA', 'Livrée'),
          ('PC-000112', 'Tech Golfe · 6 500 FCFA', 'Annulée'),
        ],
      ),
    );
  }
}

class ClientOrdersPage extends StatelessWidget {
  const ClientOrdersPage({super.key});

  static const _orders = [
    [
      'PC-000128',
      'Kossi Mode',
      'Robe en wax x1',
      '13 500 FCFA',
      'En livraison',
    ],
    ['PC-000124', 'Atelier Lomé', 'Sac à main x1', '9 000 FCFA', 'Livrée'],
    ['PC-000119', 'Naturelle', 'Savon karité x2', '5 000 FCFA', 'Livrée'],
    ['PC-000112', 'Tech Golfe', 'Écouteurs x1', '6 500 FCFA', 'Annulée'],
  ];

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Pléchap',
      sections: clientSections,
      currentRoute: '/client/orders',
      child: DataTablePage(
        title: 'Mes commandes',
        headers: const [
          'Référence',
          'Boutique',
          'Articles',
          'Montant',
          'Statut',
          '',
        ],
        rows: [
          for (final o in _orders) [...o, 'Détail'],
        ],
        actions: [
          PlechapButton(
            label: 'Nouvelle commande',
            expand: false,
            height: 40,
            onPressed: () => context.go('/catalog'),
          ),
        ],
      ),
    );
  }
}

class ClientOrderDetailPage extends StatelessWidget {
  const ClientOrderDetailPage({super.key, required this.reference});

  final String reference;

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Pléchap',
      sections: clientSections,
      currentRoute: '/client/orders',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              IconButton(
                icon: const Icon(Icons.arrow_back),
                onPressed: () => context.go('/client/orders'),
              ),
              Text(
                'Commande $reference',
                style: AppTypography.headlineMedium(),
              ),
            ],
          ),
          const SizedBox(height: 16),
          const PlechapCard(
            child: Column(
              children: [
                PlechapKeyValueRow(
                  label: 'Boutique',
                  value: 'Kossi Mode — Tokoin',
                ),
                PlechapKeyValueRow(label: 'Articles', value: 'Robe en wax x1'),
                PlechapKeyValueRow(
                  label: 'Adresse',
                  value: 'Face à la pharmacie du marché, Tokoin',
                ),
                PlechapKeyValueRow(
                  label: 'Livraison',
                  value: 'Cet après-midi · 1 000 FCFA',
                ),
                PlechapKeyValueRow(
                  label: 'Paiement',
                  value: 'T-Money (séquestre)',
                ),
                PlechapKeyValueRow(
                  label: 'Total',
                  value: '13 500 FCFA',
                  emphasize: true,
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              PlechapButton(
                label: 'Suivre la livraison',
                expand: false,
                onPressed: () => context.go('/client/tracking'),
              ),
              const SizedBox(width: 10),
              PlechapButton(
                label: 'Noter',
                expand: false,
                variant: PlechapButtonVariant.outline,
                onPressed: () {},
              ),
              const SizedBox(width: 10),
              PlechapButton(
                label: 'Contacter',
                expand: false,
                variant: PlechapButtonVariant.outline,
                onPressed: () {},
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class ClientTrackingPage extends StatelessWidget {
  const ClientTrackingPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Pléchap',
      sections: clientSections,
      currentRoute: '/client/tracking',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Suivi de livraison', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                flex: 3,
                child: const PlechapImagePlaceholder(
                  height: 360,
                  width: double.infinity,
                  icon: Icons.map_outlined,
                  label: 'Position du livreur',
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                flex: 2,
                child: Column(
                  children: [
                    const PlechapCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Livreur',
                            style: TextStyle(fontWeight: FontWeight.w700),
                          ),
                          SizedBox(height: 8),
                          PlechapKeyValueRow(label: 'Nom', value: 'Yao Agbeko'),
                          PlechapKeyValueRow(label: 'Note', value: '4,8/5'),
                          PlechapKeyValueRow(
                            label: 'Téléphone',
                            value: '90 12 34 56',
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),
                    const PlechapCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Étapes',
                            style: TextStyle(fontWeight: FontWeight.w700),
                          ),
                          SizedBox(height: 8),
                          PlechapKeyValueRow(
                            label: 'Commandée',
                            value: '10:24',
                          ),
                          PlechapKeyValueRow(
                            label: 'Confirmée',
                            value: '10:31',
                          ),
                          PlechapKeyValueRow(
                            label: 'Colis récupéré',
                            value: '11:05',
                          ),
                          PlechapKeyValueRow(
                            label: 'En livraison',
                            value: 'En cours',
                          ),
                          PlechapKeyValueRow(label: 'Livrée', value: 'À venir'),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class ClientAddressesPage extends StatelessWidget {
  const ClientAddressesPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Pléchap',
      sections: clientSections,
      currentRoute: '/client/addresses',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  'Mes adresses',
                  style: AppTypography.headlineMedium(),
                ),
              ),
              PlechapButton(
                label: 'Ajouter',
                expand: false,
                height: 40,
                icon: Icons.add,
                onPressed: () {},
              ),
            ],
          ),
          const SizedBox(height: 16),
          for (final a in const [
            (
              'Domicile',
              'Face à la pharmacie du marché, portail bleu',
              'Principal',
            ),
            ('Travail', 'Rue de la Paix, à côté de la banque Ecobank', null),
          ])
            Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: PlechapCard(
                padding: const EdgeInsets.all(14),
                child: Row(
                  children: [
                    const Icon(
                      Icons.place_outlined,
                      color: AppColors.primary,
                      size: 28,
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Text(
                                a.$1,
                                style: AppTypography.bodyMedium().copyWith(
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                              if (a.$3 != null) ...[
                                const SizedBox(width: 8),
                                PlechapBadge(
                                  a.$3!,
                                  variant: PlechapBadgeVariant.ok,
                                ),
                              ],
                            ],
                          ),
                          Text(
                            a.$2,
                            style: AppTypography.labelSmall(
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      icon: const Icon(Icons.edit_outlined),
                      onPressed: () {},
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class ClientWalletPage extends StatelessWidget {
  const ClientWalletPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Pléchap',
      sections: clientSections,
      currentRoute: '/client/wallet',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Mon portefeuille', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          const PlechapDarkCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Solde disponible',
                  style: TextStyle(
                    color: AppColors.textOnDarkMuted,
                    fontSize: 13,
                  ),
                ),
                SizedBox(height: 4),
                Text(
                  '25 000 FCFA',
                  style: TextStyle(fontSize: 34, fontWeight: FontWeight.w700),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: PlechapButton(
                  label: 'Recharger',
                  height: 44,
                  onPressed: () {},
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: PlechapButton(
                  label: 'Transactions',
                  height: 44,
                  variant: PlechapButtonVariant.outline,
                  onPressed: () => context.go('/client/transactions'),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          const DataTablePage(
            title: 'Dernières transactions',
            headers: ['Date', 'Libellé', 'Montant', 'Type'],
            rows: [
              [
                'Aujourd\'hui',
                'Remboursement PC-000112',
                '-5 000 FCFA',
                'Crédit',
              ],
              ['Hier', 'Bonus parrainage', '+2 000 FCFA', 'Bonus'],
              ['Lundi', 'Crédit promo', '+1 500 FCFA', 'Promotion'],
            ],
          ),
        ],
      ),
    );
  }
}

class ClientTransactionsPage extends StatelessWidget {
  const ClientTransactionsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Pléchap',
      sections: clientSections,
      currentRoute: '/client/transactions',
      child: const DataTablePage(
        title: 'Transactions',
        headers: ['Date', 'Libellé', 'Montant', 'Statut'],
        rows: [
          ['Aujourd\'hui', 'Commande PC-000128', '-13 500 FCFA', 'Payée'],
          ['Hier', 'Remboursement PC-000112', '+5 000 FCFA', 'Crédité'],
          ['Lundi', 'Bonus parrainage', '+2 000 FCFA', 'Crédité'],
        ],
      ),
    );
  }
}

class ClientFavoritesPage extends StatelessWidget {
  const ClientFavoritesPage({super.key});

  @override
  Widget build(BuildContext context) {
    final favs = products.take(4).toList();
    return DashboardShell(
      title: 'Pléchap',
      sections: clientSections,
      currentRoute: '/client/favorites',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Mes favoris', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          GridView.count(
            crossAxisCount: 4,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 14,
            crossAxisSpacing: 14,
            childAspectRatio: 0.75,
            children: [
              for (final p in favs)
                PlechapProductCard(
                  name: p.name,
                  shopName: shopById(p.shopId)?.name ?? '',
                  price: p.priceLabel,
                  onTap: () => context.go('/product/${p.id}'),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

class ClientReviewsPage extends StatelessWidget {
  const ClientReviewsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Pléchap',
      sections: clientSections,
      currentRoute: '/client/reviews',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Mes avis', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          for (final r in const [
            (
              'PC-000124',
              'Sac à main — Atelier Lomé',
              'Très bon produit, livraison rapide.',
              5,
            ),
            (
              'PC-000119',
              'Savon karité — Naturelle',
              'Qualité au rendez-vous.',
              4,
            ),
          ])
            Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: PlechapCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            r.$1,
                            style: AppTypography.bodyMedium().copyWith(
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                        for (var i = 0; i < 5; i++)
                          Icon(
                            i < r.$4 ? Icons.star : Icons.star_border,
                            size: 16,
                            color: AppColors.warning,
                          ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      r.$2,
                      style: AppTypography.labelSmall(
                        color: AppColors.textSecondary,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(r.$3),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class ClientNotificationsPage extends StatelessWidget {
  const ClientNotificationsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Pléchap',
      sections: clientSections,
      currentRoute: '/client/notifications',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Notifications', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          for (final n in const [
            (
              'Commande confirmée',
              'La boutique Kossi Mode a confirmé PC-000128.',
              'Il y a 2 h',
            ),
            (
              'Livreur en route',
              'Yao arrive avec votre colis.',
              'Il y a 30 min',
            ),
            ('Promotion', '-10% sur la mode ce week-end.', 'Hier'),
          ])
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: PlechapCard(
                padding: const EdgeInsets.all(12),
                child: Row(
                  children: [
                    const Icon(
                      Icons.notifications_active,
                      color: AppColors.primary,
                      size: 22,
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            n.$1,
                            style: AppTypography.bodyMedium().copyWith(
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          Text(
                            n.$2,
                            style: AppTypography.bodyMedium(
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Text(
                      n.$3,
                      style: AppTypography.labelSmall(
                        color: AppColors.textSecondary,
                      ),
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class ClientHelpPage extends StatelessWidget {
  const ClientHelpPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Pléchap',
      sections: clientSections,
      currentRoute: '/client/help',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Aide & support', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: PlechapButton(
                  label: 'Nouveau ticket',
                  expand: false,
                  onPressed: () {},
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: PlechapButton(
                  label: 'FAQ',
                  expand: false,
                  variant: PlechapButtonVariant.outline,
                  onPressed: () => context.go('/faq'),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          const PlechapCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                PlechapKeyValueRow(label: 'Tickets ouverts', value: '1'),
                PlechapKeyValueRow(label: 'Réponse moyenne', value: '4 h'),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class ClientSettingsPage extends StatelessWidget {
  const ClientSettingsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Pléchap',
      sections: clientSections,
      currentRoute: '/client/settings',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Paramètres', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          const PlechapCard(
            padding: EdgeInsets.all(14),
            child: Column(
              children: [
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('Notifications push'),
                  subtitle: Text('Suivi, promos'),
                  value: true,
                  activeThumbColor: AppColors.primary,
                  onChanged: null,
                ),
                Divider(height: 1),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('Newsletter'),
                  subtitle: Text('Offres et nouveautés'),
                  value: true,
                  activeThumbColor: AppColors.primary,
                  onChanged: null,
                ),
                Divider(height: 1),
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: Text('Langue'),
                  trailing: Text('Français'),
                  onTap: null,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class ClientSecurityPage extends StatelessWidget {
  const ClientSecurityPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Pléchap',
      sections: clientSections,
      currentRoute: '/client/security',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Sécurité', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          for (final s in const [
            ('Mot de passe', 'Dernière modification il y a 3 mois'),
            ('Vérification en deux étapes', 'Désactivée'),
            ('Appareils connectés', '2 appareils'),
          ])
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: PlechapCard(
                padding: const EdgeInsets.all(14),
                onTap: () {},
                child: Row(
                  children: [
                    const Icon(Icons.lock_outline, color: AppColors.primary),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            s.$1,
                            style: AppTypography.bodyMedium().copyWith(
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          Text(
                            s.$2,
                            style: AppTypography.labelSmall(
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const Icon(
                      Icons.chevron_right,
                      color: AppColors.textSecondary,
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class ClientProfilePage extends StatelessWidget {
  const ClientProfilePage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Pléchap',
      sections: clientSections,
      currentRoute: '/client/profile',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Mon profil', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          const PlechapCard(
            child: Column(
              children: [
                PlechapKeyValueRow(label: 'Nom', value: 'Afi Mensah'),
                PlechapKeyValueRow(label: 'Téléphone', value: '90 00 00 00'),
                PlechapKeyValueRow(label: 'Email', value: 'afi@exemple.com'),
                PlechapKeyValueRow(label: 'Membre depuis', value: 'Mars 2025'),
              ],
            ),
          ),
          const SizedBox(height: 16),
          PlechapButton(
            label: 'Modifier le profil',
            variant: PlechapButtonVariant.outline,
            expand: false,
            onPressed: () {},
          ),
        ],
      ),
    );
  }
}
