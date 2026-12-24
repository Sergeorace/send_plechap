import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../../app/dashboard_shell.dart';
import '../../app/demo_data.dart';

/// Espace commerçant Web — reproduction de la maquette :
/// KPIs, commandes PC-XXXXXX, assignation livreur, WhatsApp.

const List<PlechapNavSection> merchantSections = [
  PlechapNavSection(
    label: 'Pilotage',
    items: [
      PlechapNavEntry(
        icon: Icons.dashboard_outlined,
        label: 'Tableau de bord',
        route: '/merchant',
      ),
      PlechapNavEntry(
        icon: Icons.bar_chart_outlined,
        label: 'Statistiques',
        route: '/merchant/stats',
      ),
      PlechapNavEntry(
        icon: Icons.receipt_long_outlined,
        label: 'Commandes',
        route: '/merchant/orders',
      ),
      PlechapNavEntry(
        icon: Icons.shopping_bag_outlined,
        label: 'Produits',
        route: '/merchant/products',
      ),
      PlechapNavEntry(
        icon: Icons.storefront_outlined,
        label: 'Ma boutique',
        route: '/merchant/shop',
      ),
      PlechapNavEntry(
        icon: Icons.payments_outlined,
        label: 'Finances',
        route: '/merchant/finances',
      ),
      PlechapNavEntry(
        icon: Icons.workspace_premium_outlined,
        label: 'Abonnement',
        route: '/merchant/subscription',
      ),
      PlechapNavEntry(
        icon: Icons.support_agent,
        label: 'Support',
        route: '/merchant/support',
      ),
      PlechapNavEntry(
        icon: Icons.settings_outlined,
        label: 'Paramètres',
        route: '/merchant/settings',
      ),
    ],
  ),
];

class MerchantDashboard extends StatelessWidget {
  const MerchantDashboard({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Espace Commerçant',
      sections: merchantSections,
      currentRoute: '/merchant',
      child: DashboardPage(
        kpis: const [
          ('Ventes aujourd\'hui', '86 500 FCFA', '+12% vs hier'),
          ('Commandes', '7', 'aujourd\'hui'),
          ('À confirmer', '3', 'action requise'),
          ('Note boutique', '4,6/5', '128 avis'),
        ],
        recentTitle: 'Commandes récentes',
        chartLabel: 'Évolution des ventes (7 jours)',
        rows: const [
          ('PC-000127', 'Afi · Robe en wax · 12 500 FCFA', 'À confirmer'),
          ('PC-000126', 'Kodjo · Chemise x2 · 14 000 FCFA', 'En préparation'),
          ('PC-000125', 'Ama · Pagne · 15 000 FCFA', 'En livraison'),
          ('PC-000124', 'Edem · Boubou · 22 000 FCFA', 'Livrée'),
        ],
      ),
    );
  }
}

class MerchantStatsPage extends StatelessWidget {
  const MerchantStatsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Espace Commerçant',
      sections: merchantSections,
      currentRoute: '/merchant/stats',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Statistiques', style: AppTypography.headlineMedium()),
          const SizedBox(height: 18),
          Wrap(
            spacing: 14,
            runSpacing: 14,
            children: [
              for (final k in const [
                ('Ventes du mois', '1 240 000 FCFA'),
                ('Panier moyen', '14 400 FCFA'),
                ('Taux de conversion', '18 %'),
                ('Délai moyen', '2,3 h'),
              ])
                SizedBox(
                  width: 240,
                  child: PlechapStatTile(value: k.$2, label: k.$1),
                ),
              const SizedBox(
                width: 480,
                height: 200,
                child: PlechapDarkCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Évolution des ventes',
                        style: TextStyle(
                          color: AppColors.textOnDarkMuted,
                          fontSize: 13,
                        ),
                      ),
                      SizedBox(height: 14),
                      PlechapImagePlaceholder(
                        height: 120,
                        width: double.infinity,
                        icon: Icons.show_chart,
                        label: 'Graphique',
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 20),
          const PlechapSectionHeader(title: 'Ventes par catégorie'),
          const PlechapCard(
            child: Column(
              children: [
                PlechapKeyValueRow(label: 'Mode', value: '62 %'),
                PlechapKeyValueRow(label: 'Beauté', value: '18 %'),
                PlechapKeyValueRow(label: 'Cuisine', value: '12 %'),
                PlechapKeyValueRow(label: 'Autres', value: '8 %'),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class MerchantOrdersPage extends StatelessWidget {
  const MerchantOrdersPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Espace Commerçant',
      sections: merchantSections,
      currentRoute: '/merchant/orders',
      child: DataTablePage(
        title: 'Commandes',
        headers: const [
          'Référence',
          'Client',
          'Articles',
          'Montant',
          'Paiement',
          'Statut',
          '',
        ],
        rows: [
          for (final o in demoMerchantOrders)
            [
              ...[
                o.reference,
                o.client,
                o.items,
                o.amountLabel,
                o.payment,
                o.status,
              ],
              'Détail',
            ],
        ],
        actions: [
          PlechapButton(
            label: 'Commande manuelle WhatsApp',
            expand: false,
            height: 40,
            icon: Icons.chat,
            onPressed: () => context.push('/merchant/orders/manual'),
          ),
        ],
      ),
    );
  }
}

/// Détail commande commerçant : accepter/refuser/préparer + assignation livreur.
class MerchantOrderDetailPage extends StatelessWidget {
  const MerchantOrderDetailPage({super.key, required this.reference});

  final String reference;

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Espace Commerçant',
      sections: merchantSections,
      currentRoute: '/merchant/orders',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              IconButton(
                icon: const Icon(Icons.arrow_back),
                onPressed: () => context.go('/merchant/orders'),
              ),
              Text(
                'Commande $reference',
                style: AppTypography.headlineMedium(),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: const PlechapCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Client',
                        style: TextStyle(fontWeight: FontWeight.w700),
                      ),
                      SizedBox(height: 8),
                      PlechapKeyValueRow(label: 'Nom', value: 'Afi Mensah'),
                      PlechapKeyValueRow(
                        label: 'Téléphone',
                        value: '90 00 00 00',
                      ),
                      PlechapKeyValueRow(
                        label: 'Adresse',
                        value: 'Face à la pharmacie du marché, Tokoin',
                      ),
                      SizedBox(height: 12),
                      Text(
                        'Articles',
                        style: TextStyle(fontWeight: FontWeight.w700),
                      ),
                      SizedBox(height: 6),
                      PlechapKeyValueRow(
                        label: 'Robe en wax',
                        value: '12 500 FCFA x1',
                      ),
                      PlechapKeyValueRow(
                        label: 'Livraison',
                        value: '1 000 FCFA',
                      ),
                      PlechapKeyValueRow(
                        label: 'Total',
                        value: '13 500 FCFA',
                        emphasize: true,
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  children: [
                    const PlechapCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Actions',
                            style: TextStyle(fontWeight: FontWeight.w700),
                          ),
                          SizedBox(height: 10),
                          PlechapKeyValueRow(
                            label: 'Accepter la commande',
                            value: 'Disponible',
                          ),
                          PlechapKeyValueRow(
                            label: 'Préparer',
                            value: 'Après acceptation',
                          ),
                          PlechapKeyValueRow(
                            label: 'Marquer prête',
                            value: 'Colis au point de retrait',
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),
                    const PlechapSectionHeader(title: 'Assignation livreur'),
                    const PlechapCard(
                      child: Column(
                        children: [
                          ListTile(
                            contentPadding: EdgeInsets.zero,
                            leading: Icon(
                              Icons.smart_toy_outlined,
                              color: AppColors.primary,
                            ),
                            title: Text('Automatique'),
                            subtitle: Text('Le livreur le plus proche'),
                            trailing: Icon(
                              Icons.check_circle,
                              color: AppColors.success,
                            ),
                          ),
                          Divider(height: 1),
                          ListTile(
                            contentPadding: EdgeInsets.zero,
                            leading: Icon(
                              Icons.person_pin_outlined,
                              color: AppColors.primary,
                            ),
                            title: Text('Livreur précis'),
                            subtitle: Text('Choisir manuellement'),
                            trailing: Icon(
                              Icons.chevron_right,
                              color: AppColors.textSecondary,
                            ),
                          ),
                          Divider(height: 1),
                          ListTile(
                            contentPadding: EdgeInsets.zero,
                            leading: Icon(
                              Icons.two_wheeler,
                              color: AppColors.primary,
                            ),
                            title: Text('Ma propre flotte'),
                            subtitle: Text('Mon employé livre'),
                            trailing: Icon(
                              Icons.chevron_right,
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              PlechapButton(
                label: 'Accepter la commande',
                expand: false,
                onPressed: () {},
              ),
              const SizedBox(width: 10),
              PlechapButton(
                label: 'Refuser',
                expand: false,
                variant: PlechapButtonVariant.danger,
                onPressed: () {},
              ),
              const SizedBox(width: 10),
              PlechapButton(
                label: 'WhatsApp client',
                expand: false,
                variant: PlechapButtonVariant.dark,
                icon: Icons.chat,
                onPressed: () {},
              ),
            ],
          ),
        ],
      ),
    );
  }
}

/// Commande manuelle WhatsApp.
class MerchantManualOrderPage extends StatelessWidget {
  const MerchantManualOrderPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Espace Commerçant',
      sections: merchantSections,
      currentRoute: '/merchant/orders',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Commande manuelle (WhatsApp)',
            style: AppTypography.headlineMedium(),
          ),
          const SizedBox(height: 8),
          const Text(
            'Commandes passées par message — saisissez-les ici pour organiser la livraison.',
            style: TextStyle(color: AppColors.textSecondary),
          ),
          const SizedBox(height: 16),
          const PlechapCard(
            child: Column(
              children: [
                PlechapTextField(
                  label: 'Nom du client',
                  hint: 'Ex. Afi Mensah',
                ),
                SizedBox(height: 14),
                PlechapTextField(
                  label: 'Téléphone',
                  hint: 'Ex. 90 00 00 00',
                  keyboardType: TextInputType.phone,
                ),
                SizedBox(height: 14),
                PlechapTextField(
                  label: 'Adresse',
                  hint: 'Quartier, repère...',
                  maxLines: 2,
                ),
                SizedBox(height: 14),
                PlechapTextField(
                  label: 'Articles',
                  hint: 'Ex. Robe en wax x1, Sac x2',
                  maxLines: 2,
                ),
                SizedBox(height: 14),
                PlechapTextField(
                  label: 'Montant total',
                  hint: 'Ex. 13 500 FCFA',
                  keyboardType: TextInputType.number,
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          PlechapButton(
            label: 'Créer la commande',
            onPressed: () => context.go('/merchant/orders'),
          ),
        ],
      ),
    );
  }
}

class MerchantProductsPage extends StatelessWidget {
  const MerchantProductsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Espace Commerçant',
      sections: merchantSections,
      currentRoute: '/merchant/products',
      child: DataTablePage(
        title: 'Produits',
        headers: const ['Nom', 'Catégorie', 'Prix', 'Stock', 'Statut', ''],
        rows: [
          ['Robe en wax', 'Mode', '12 500 FCFA', '4', 'Actif', 'Modifier'],
          [
            'Pagne bogolan',
            'Mode',
            '15 000 FCFA',
            '2',
            'Stock faible',
            'Modifier',
          ],
          ['Boubou brodé', 'Mode', '22 000 FCFA', '7', 'Actif', 'Modifier'],
        ],
        actions: [
          PlechapButton(
            label: 'Ajouter un produit',
            expand: false,
            height: 40,
            icon: Icons.add,
            onPressed: () => context.push('/merchant/products/new'),
          ),
        ],
      ),
    );
  }
}

class MerchantProductFormPage extends StatelessWidget {
  const MerchantProductFormPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Espace Commerçant',
      sections: merchantSections,
      currentRoute: '/merchant/products',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Nouveau produit', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  children: [
                    const PlechapImagePlaceholder(
                      height: 180,
                      width: double.infinity,
                      icon: Icons.add_photo_alternate_outlined,
                      label: 'Photos du produit',
                    ),
                    const SizedBox(height: 14),
                    const PlechapCard(
                      child: Column(
                        children: [
                          PlechapTextField(
                            label: 'Catégorie',
                            hint: 'Ex. Mode',
                          ),
                          SizedBox(height: 14),
                          PlechapTextField(
                            label: 'Variantes (tailles, couleurs)',
                            hint: 'Ex. S, M, L — rouge, bleu',
                            maxLines: 2,
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: const PlechapCard(
                  child: Column(
                    children: [
                      PlechapTextField(
                        label: 'Nom du produit',
                        hint: 'Ex. Robe en wax',
                      ),
                      SizedBox(height: 14),
                      PlechapTextField(
                        label: 'Description',
                        hint: 'Décrivez le produit...',
                        maxLines: 3,
                      ),
                      SizedBox(height: 14),
                      PlechapTextField(
                        label: 'Prix (FCFA)',
                        hint: 'Ex. 12 500',
                        keyboardType: TextInputType.number,
                      ),
                      SizedBox(height: 14),
                      PlechapTextField(
                        label: 'Stock',
                        hint: 'Ex. 10',
                        keyboardType: TextInputType.number,
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              PlechapButton(
                label: 'Enregistrer',
                expand: false,
                onPressed: () => context.go('/merchant/products'),
              ),
              const SizedBox(width: 10),
              PlechapButton(
                label: 'Annuler',
                expand: false,
                variant: PlechapButtonVariant.outline,
                onPressed: () => context.go('/merchant/products'),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class MerchantShopPage extends StatelessWidget {
  const MerchantShopPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Espace Commerçant',
      sections: merchantSections,
      currentRoute: '/merchant/shop',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Ma boutique', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: const PlechapCard(
                  child: Column(
                    children: [
                      PlechapTextField(
                        label: 'Nom de la boutique',
                        hint: 'Ex. Kossi Mode',
                      ),
                      SizedBox(height: 14),
                      PlechapTextField(
                        label: 'Description',
                        hint: 'Présentez votre boutique...',
                        maxLines: 3,
                      ),
                      SizedBox(height: 14),
                      PlechapTextField(
                        label: 'Téléphone',
                        hint: 'Ex. 90 00 00 00',
                        keyboardType: TextInputType.phone,
                      ),
                      SizedBox(height: 14),
                      PlechapTextField(label: 'Quartier', hint: 'Ex. Tokoin'),
                    ],
                  ),
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  children: [
                    const PlechapImagePlaceholder(
                      height: 140,
                      width: double.infinity,
                      icon: Icons.storefront_outlined,
                      label: 'Logo & bannière',
                    ),
                    const SizedBox(height: 14),
                    const PlechapCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Horaires d\'ouverture',
                            style: TextStyle(fontWeight: FontWeight.w700),
                          ),
                          SizedBox(height: 8),
                          PlechapKeyValueRow(
                            label: 'Lun – Sam',
                            value: '8h – 20h',
                          ),
                          PlechapKeyValueRow(label: 'Dimanche', value: 'Fermé'),
                        ],
                      ),
                    ),
                    const SizedBox(height: 14),
                    const PlechapCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Zones desservies',
                            style: TextStyle(fontWeight: FontWeight.w700),
                          ),
                          SizedBox(height: 8),
                          PlechapKeyValueRow(label: 'Rayon', value: '5 km'),
                          PlechapKeyValueRow(
                            label: 'Quartiers',
                            value: 'Tokoin, Bè, Cacavéli',
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          PlechapButton(label: 'Enregistrer', expand: false, onPressed: () {}),
        ],
      ),
    );
  }
}

class MerchantFinancesPage extends StatelessWidget {
  const MerchantFinancesPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Espace Commerçant',
      sections: merchantSections,
      currentRoute: '/merchant/finances',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Finances', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: PlechapStatTile(
                  value: '285 000 FCFA',
                  label: 'Revenus du mois',
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: PlechapStatTile(
                  value: '22 800 FCFA',
                  label: 'Commissions',
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: PlechapStatTile(
                  value: '262 200 FCFA',
                  label: 'Net à percevoir',
                ),
              ),
            ],
          ),
          const SizedBox(height: 18),
          const PlechapSectionHeader(title: 'Transactions récentes'),
          const DataTablePage(
            title: '',
            headers: ['Date', 'Commande', 'Montant', 'Statut'],
            rows: [
              ['Aujourd\'hui', 'PC-000127', '12 500 FCFA', 'En attente'],
              ['Aujourd\'hui', 'PC-000124', '22 000 FCFA', 'Versé'],
              ['Hier', 'PC-000119', '15 000 FCFA', 'Versé'],
            ],
          ),
        ],
      ),
    );
  }
}

class MerchantSubscriptionPage extends StatelessWidget {
  const MerchantSubscriptionPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Espace Commerçant',
      sections: merchantSections,
      currentRoute: '/merchant/subscription',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Abonnement', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: PlechapCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Text(
                            'Formule Actuelle',
                            style: AppTypography.titleLarge(),
                          ),
                          const SizedBox(width: 10),
                          const PlechapBadge(
                            'Pro',
                            variant: PlechapBadgeVariant.ok,
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      const PlechapKeyValueRow(
                        label: 'Prix',
                        value: '5 000 FCFA / mois',
                      ),
                      const PlechapKeyValueRow(
                        label: 'Commission',
                        value: '5 %',
                      ),
                      const PlechapKeyValueRow(
                        label: 'Prochaine échéance',
                        value: '1er juin 2025',
                      ),
                      const SizedBox(height: 12),
                      PlechapButton(
                        label: 'Changer de formule',
                        expand: false,
                        variant: PlechapButtonVariant.outline,
                        onPressed: () {},
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: const PlechapCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Autres formules',
                        style: TextStyle(fontWeight: FontWeight.w700),
                      ),
                      SizedBox(height: 10),
                      PlechapKeyValueRow(
                        label: 'Gratuit',
                        value: '12 % de commission',
                      ),
                      PlechapKeyValueRow(
                        label: 'Pro',
                        value: '5 % · 5 000 FCFA/mois',
                      ),
                      PlechapKeyValueRow(
                        label: 'Premium',
                        value: '3 % · 10 000 FCFA/mois',
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class MerchantSupportPage extends StatelessWidget {
  const MerchantSupportPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Espace Commerçant',
      sections: merchantSections,
      currentRoute: '/merchant/support',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Support', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          const PlechapCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                PlechapTextField(
                  label: 'Sujet',
                  hint: 'Décrivez votre demande',
                ),
                SizedBox(height: 14),
                PlechapTextField(
                  label: 'Message',
                  hint: 'Détails...',
                  maxLines: 4,
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          PlechapButton(label: 'Envoyer', expand: false, onPressed: () {}),
        ],
      ),
    );
  }
}

class MerchantSettingsPage extends StatelessWidget {
  const MerchantSettingsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Espace Commerçant',
      sections: merchantSections,
      currentRoute: '/merchant/settings',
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
                  title: Text('Notifications de commande'),
                  subtitle: Text('Alerte à chaque nouvelle commande'),
                  value: true,
                  activeThumbColor: AppColors.primary,
                  onChanged: null,
                ),
                Divider(height: 1),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('Commandes automatiques'),
                  subtitle: Text(
                    'Accepter automatiquement les petites commandes',
                  ),
                  value: false,
                  activeThumbColor: AppColors.primary,
                  onChanged: null,
                ),
                Divider(height: 1),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('Mode vacances'),
                  subtitle: Text('Suspendre temporairement la boutique'),
                  value: false,
                  activeThumbColor: AppColors.primary,
                  onChanged: null,
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          PlechapButton(
            label: 'Gérer les employés',
            variant: PlechapButtonVariant.outline,
            expand: false,
            onPressed: () {},
          ),
        ],
      ),
    );
  }
}
