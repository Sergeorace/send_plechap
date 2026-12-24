import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../../app/dashboard_shell.dart';

/// Espace Administration — reproduction de la maquette :
/// sidebar sombre, KPIs, carte live, validations, finances, support.

const List<PlechapNavSection> adminSections = [
  PlechapNavSection(
    label: 'Pilotage',
    items: [
      PlechapNavEntry(
        icon: Icons.dashboard_outlined,
        label: 'Tableau de bord',
        route: '/admin',
      ),
      PlechapNavEntry(
        icon: Icons.map_outlined,
        label: 'Carte live',
        route: '/admin/map',
      ),
      PlechapNavEntry(
        icon: Icons.bar_chart_outlined,
        label: 'Statistiques',
        route: '/admin/stats',
      ),
      PlechapNavEntry(
        icon: Icons.receipt_long_outlined,
        label: 'Commandes',
        route: '/admin/orders',
      ),
      PlechapNavEntry(
        icon: Icons.two_wheeler,
        label: 'Livraisons',
        route: '/admin/deliveries',
      ),
    ],
  ),
  PlechapNavSection(
    label: 'Validation',
    items: [
      PlechapNavEntry(
        icon: Icons.verified_user_outlined,
        label: 'Commerçants',
        route: '/admin/merchants',
      ),
      PlechapNavEntry(
        icon: Icons.storefront_outlined,
        label: 'Boutiques',
        route: '/admin/shops',
      ),
      PlechapNavEntry(
        icon: Icons.person_outline,
        label: 'Livreurs',
        route: '/admin/couriers',
      ),
      PlechapNavEntry(
        icon: Icons.inventory_2_outlined,
        label: 'Produits',
        route: '/admin/products',
      ),
    ],
  ),
  PlechapNavSection(
    label: 'Utilisateurs',
    items: [
      PlechapNavEntry(
        icon: Icons.people_outline,
        label: 'Utilisateurs',
        route: '/admin/users',
      ),
      PlechapNavEntry(
        icon: Icons.admin_panel_settings_outlined,
        label: 'Rôles & accès',
        route: '/admin/roles',
      ),
    ],
  ),
  PlechapNavSection(
    label: 'Finances',
    items: [
      PlechapNavEntry(
        icon: Icons.payments_outlined,
        label: 'Paiements',
        route: '/admin/payments',
      ),
      PlechapNavEntry(
        icon: Icons.account_balance_wallet_outlined,
        label: 'Portefeuilles',
        route: '/admin/wallets',
      ),
      PlechapNavEntry(
        icon: Icons.request_quote_outlined,
        label: 'Retraits',
        route: '/admin/withdrawals',
      ),
      PlechapNavEntry(
        icon: Icons.workspace_premium_outlined,
        label: 'Abonnements',
        route: '/admin/subscriptions',
      ),
      PlechapNavEntry(
        icon: Icons.receipt_outlined,
        label: 'Factures',
        route: '/admin/invoices',
      ),
      PlechapNavEntry(
        icon: Icons.assessment_outlined,
        label: 'Rapports',
        route: '/admin/reports',
      ),
    ],
  ),
  PlechapNavSection(
    label: 'Support',
    items: [
      PlechapNavEntry(
        icon: Icons.report_problem_outlined,
        label: 'Réclamations',
        route: '/admin/complaints',
      ),
      PlechapNavEntry(
        icon: Icons.support_agent,
        label: 'Tickets',
        route: '/admin/tickets',
      ),
      PlechapNavEntry(
        icon: Icons.star_outline,
        label: 'Avis',
        route: '/admin/reviews',
      ),
    ],
  ),
  PlechapNavSection(
    label: 'Système',
    items: [
      PlechapNavEntry(
        icon: Icons.campaign_outlined,
        label: 'Notifications',
        route: '/admin/notifications',
      ),
      PlechapNavEntry(
        icon: Icons.edit_note_outlined,
        label: 'Contenus',
        route: '/admin/content',
      ),
      PlechapNavEntry(
        icon: Icons.history_outlined,
        label: 'Journal d\'activité',
        route: '/admin/activity',
      ),
      PlechapNavEntry(
        icon: Icons.settings_outlined,
        label: 'Paramètres',
        route: '/admin/settings',
      ),
    ],
  ),
];

class AdminDashboard extends StatelessWidget {
  const AdminDashboard({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin',
      child: DashboardPage(
        kpis: const [
          ('Utilisateurs', '12 480', '+320 cette semaine'),
          ('Commandes aujourd\'hui', '284', 'dont 18 en cours'),
          ('GMV du jour', '3 240 000 FCFA', 'plateforme'),
          ('Commissions', '162 000 FCFA', 'aujourd\'hui'),
        ],
        recentTitle: 'Activité récente',
        chartLabel: 'Commandes par jour (7 jours)',
        rows: const [
          ('PC-000284', 'Kossi Mode → Afi · 13 500 FCFA', 'En cours'),
          ('COM-0214', 'Réclamation colis endommagé', 'Ouverte'),
          ('VLD-0087', 'Nouveau livreur en attente', 'À valider'),
          ('RET-0033', 'Retrait 50 000 FCFA', 'En attente'),
        ],
      ),
    );
  }
}

/// Carte live des livraisons.
class AdminLiveMapPage extends StatelessWidget {
  const AdminLiveMapPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/map',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Carte live', style: AppTypography.headlineMedium()),
          const SizedBox(height: 6),
          const Text(
            'Positions temps réel des livreurs et commandes actives.',
            style: TextStyle(color: AppColors.textSecondary),
          ),
          const SizedBox(height: 16),
          const PlechapImagePlaceholder(
            height: 520,
            width: double.infinity,
            icon: Icons.map,
            label: 'Carte OpenStreetMap — livreurs en temps réel',
          ),
          const SizedBox(height: 14),
          const DataTablePage(
            title: 'Livreurs en ligne',
            headers: ['Livreur', 'Quartier', 'Course', 'Dernière position'],
            rows: [
              ['Yao Agbeko', 'Tokoin', 'PC-000127', 'Il y a 2 min'],
              ['Kossi Mensah', 'Bè', '—', 'En ligne'],
              ['Edem Lawson', 'Adidogomé', 'PC-000281', 'Il y a 1 min'],
            ],
          ),
        ],
      ),
    );
  }
}

class AdminStatsPage extends StatelessWidget {
  const AdminStatsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/stats',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Statistiques globales', style: AppTypography.headlineMedium()),
          const SizedBox(height: 18),
          Wrap(
            spacing: 14,
            runSpacing: 14,
            children: [
              for (final k in const [
                ('GMV ce mois', '86 400 000 FCFA'),
                ('Nouvelles boutiques', '34'),
                ('Taux de livraison < 4h', '92 %'),
                ('Litiges ouverts', '7'),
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
                        'Croissance mensuelle',
                        style: TextStyle(
                          color: AppColors.textOnDarkMuted,
                          fontSize: 13,
                        ),
                      ),
                      SizedBox(height: 14),
                      PlechapImagePlaceholder(
                        height: 120,
                        width: double.infinity,
                        icon: Icons.trending_up,
                        label: 'Graphique',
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

class AdminOrdersPage extends StatelessWidget {
  const AdminOrdersPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/orders',
      child: const DataTablePage(
        title: 'Toutes les commandes',
        headers: [
          'Référence',
          'Client',
          'Boutique',
          'Montant',
          'Paiement',
          'Statut',
          'Date',
        ],
        rows: [
          [
            'PC-000284',
            'Afi',
            'Kossi Mode',
            '13 500 FCFA',
            'T-Money',
            'En livraison',
            'Aujourd\'hui',
          ],
          [
            'PC-000283',
            'Edem',
            'Naturelle',
            '5 000 FCFA',
            'Flooz',
            'Préparation',
            'Aujourd\'hui',
          ],
          [
            'PC-000282',
            'Ama',
            'Tech Golfe',
            '6 500 FCFA',
            'À la livraison',
            'Confirmée',
            'Aujourd\'hui',
          ],
          [
            'PC-000281',
            'Kodjo',
            'Saveurs du Marché',
            '9 000 FCFA',
            'T-Money',
            'Livrée',
            'Hier',
          ],
        ],
      ),
    );
  }
}

class AdminDeliveriesPage extends StatelessWidget {
  const AdminDeliveriesPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/deliveries',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const DataTablePage(
            title: 'Livraisons en cours',
            headers: ['Colis', 'Livreur', 'Départ', 'Arrivée', 'Statut'],
            rows: [
              [
                'PC-000284',
                'Yao Agbeko',
                'Kossi Mode, Tokoin',
                'Rue de la Paix, Bè',
                'En cours',
              ],
              [
                'PC-000280',
                'Kossi Mensah',
                'Naturelle, Bè',
                'Cacavéli',
                'En cours',
              ],
            ],
          ),
          const SizedBox(height: 20),
          const PlechapSectionHeader(title: 'Incidents'),
          const DataTablePage(
            title: '',
            headers: ['Référence', 'Type', 'Livreur', 'Statut'],
            rows: [
              ['INC-0042', 'Client injoignable', 'Yao Agbeko', 'Ouvert'],
              ['INC-0041', 'Adresse introuvable', 'Edem Lawson', 'Résolu'],
            ],
          ),
        ],
      ),
    );
  }
}

class AdminMerchantsPage extends StatelessWidget {
  const AdminMerchantsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/merchants',
      child: const DataTablePage(
        title: 'Commerçants',
        headers: [
          'Nom',
          'Boutique',
          'Téléphone',
          'Abonnement',
          'Statut',
          'Action',
        ],
        rows: [
          [
            'Kossi Mensah',
            'Kossi Mode',
            '90 11 22 33',
            'Pro',
            'Validé',
            'Détail',
          ],
          [
            'Afi Lawson',
            'Naturelle',
            '90 44 55 66',
            'Gratuit',
            'En attente',
            'Valider',
          ],
          [
            'Kodjo Agbeko',
            'Tech Golfe',
            '90 77 88 99',
            'Premium',
            'Validé',
            'Détail',
          ],
        ],
      ),
    );
  }
}

class AdminMerchantsValidationPage extends StatelessWidget {
  const AdminMerchantsValidationPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/merchants',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const DataTablePage(
            title: 'Dossiers en attente de validation',
            headers: ['Commerçant', 'Boutique', 'Documents', 'Inscription', ''],
            rows: [
              [
                'Afi Lawson',
                'Naturelle',
                '2/3 documents',
                'Il y a 3 jours',
                'Examiner',
              ],
              [
                'Mawuli Doe',
                'Saveurs du Marché',
                '3/3 documents',
                'Il y a 1 jour',
                'Examiner',
              ],
            ],
          ),
          const SizedBox(height: 16),
          PlechapButton(
            label: 'Valider la sélection',
            expand: false,
            onPressed: () {},
          ),
        ],
      ),
    );
  }
}

class AdminCouriersPage extends StatelessWidget {
  const AdminCouriersPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/couriers',
      child: const DataTablePage(
        title: 'Livreurs',
        headers: [
          'Nom',
          'Téléphone',
          'Véhicule',
          'Note',
          'Courses',
          'Statut',
          '',
        ],
        rows: [
          [
            'Yao Agbeko',
            '90 12 34 56',
            'Moto TG-4521',
            '4,8',
            '312',
            'Validé',
            'Détail',
          ],
          [
            'Kossi Mensah',
            '90 23 45 67',
            'Vélo',
            '4,5',
            '98',
            'Validé',
            'Détail',
          ],
          [
            'Edem Lawson',
            '90 34 56 78',
            'Moto TG-8890',
            '—',
            '0',
            'En attente',
            'Valider',
          ],
        ],
      ),
    );
  }
}

class AdminUsersPage extends StatelessWidget {
  const AdminUsersPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/users',
      child: DataTablePage(
        title: 'Utilisateurs',
        headers: const ['Nom', 'Téléphone', 'Rôle', 'Ville', 'Statut', ''],
        rows: [
          ['Afi Mensah', '90 00 00 00', 'Client', 'Lomé', 'Actif', 'Détail'],
          [
            'Kossi Mensah',
            '90 11 22 33',
            'Commerçant',
            'Lomé',
            'Actif',
            'Détail',
          ],
          ['Yao Agbeko', '90 12 34 56', 'Livreur', 'Lomé', 'Actif', 'Détail'],
          [
            'Mawuli Doe',
            '90 55 66 77',
            'Client',
            'Kara',
            'Suspendu',
            'Réactiver',
          ],
        ],
        actions: [
          PlechapButton(
            label: 'Exporter CSV',
            expand: false,
            height: 40,
            variant: PlechapButtonVariant.outline,
            icon: Icons.download,
            onPressed: () {},
          ),
        ],
      ),
    );
  }
}

class AdminRolesPage extends StatelessWidget {
  const AdminRolesPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/roles',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const DataTablePage(
            title: 'Rôles & permissions',
            headers: ['Rôle', 'Utilisateurs', 'Permissions', ''],
            rows: [
              ['Super admin', '2', 'Toutes', 'Modifier'],
              ['Admin opérations', '5', 'Commandes, livraisons', 'Modifier'],
              ['Admin finances', '3', 'Paiements, retraits', 'Modifier'],
              ['Support', '8', 'Tickets, réclamations', 'Modifier'],
            ],
          ),
          const SizedBox(height: 14),
          PlechapButton(
            label: 'Nouveau rôle',
            expand: false,
            height: 40,
            icon: Icons.add,
            onPressed: () {},
          ),
        ],
      ),
    );
  }
}

class AdminPaymentsPage extends StatelessWidget {
  const AdminPaymentsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/payments',
      child: const DataTablePage(
        title: 'Paiements',
        headers: [
          'Référence',
          'Commande',
          'Client',
          'Montant',
          'Méthode',
          'Statut',
        ],
        rows: [
          [
            'PAY-8842',
            'PC-000284',
            'Afi',
            '13 500 FCFA',
            'T-Money',
            'Séquestré',
          ],
          ['PAY-8841', 'PC-000283', 'Edem', '5 000 FCFA', 'Flooz', 'Payé'],
          [
            'PAY-8840',
            'PC-000282',
            'Ama',
            '6 500 FCFA',
            'À la livraison',
            'En attente',
          ],
        ],
      ),
    );
  }
}

class AdminWalletsPage extends StatelessWidget {
  const AdminWalletsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/wallets',
      child: const DataTablePage(
        title: 'Portefeuilles',
        headers: ['Titulaire', 'Type', 'Solde', 'Dernier mouvement'],
        rows: [
          ['Kossi Mode', 'Commerçant', '285 000 FCFA', 'Aujourd\'hui'],
          ['Yao Agbeko', 'Livreur', '42 500 FCFA', 'Hier'],
          ['Afi Mensah', 'Client', '25 000 FCFA', 'Lundi'],
        ],
      ),
    );
  }
}

class AdminWithdrawalsPage extends StatelessWidget {
  const AdminWithdrawalsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/withdrawals',
      child: const DataTablePage(
        title: 'Demandes de retrait',
        headers: [
          'Référence',
          'Titulaire',
          'Montant',
          'Méthode',
          'Statut',
          'Action',
        ],
        rows: [
          [
            'RET-0033',
            'Kossi Mode',
            '50 000 FCFA',
            'T-Money',
            'En attente',
            'Approuver',
          ],
          [
            'RET-0032',
            'Yao Agbeko',
            '42 500 FCFA',
            'Flooz',
            'En attente',
            'Approuver',
          ],
          [
            'RET-0031',
            'Naturelle',
            '30 000 FCFA',
            'T-Money',
            'Versé',
            'Détail',
          ],
        ],
      ),
    );
  }
}

class AdminSubscriptionsPage extends StatelessWidget {
  const AdminSubscriptionsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/subscriptions',
      child: const DataTablePage(
        title: 'Abonnements',
        headers: ['Commerçant', 'Formule', 'Prix', 'Échéance', 'Statut'],
        rows: [
          ['Kossi Mode', 'Pro', '5 000 FCFA/mois', '1er juin', 'Actif'],
          ['Tech Golfe', 'Premium', '10 000 FCFA/mois', '15 mai', 'Actif'],
          ['Naturelle', 'Gratuit', '—', '—', 'Actif'],
        ],
      ),
    );
  }
}

class AdminInvoicesPage extends StatelessWidget {
  const AdminInvoicesPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/invoices',
      child: const DataTablePage(
        title: 'Factures',
        headers: ['Numéro', 'Titulaire', 'Montant', 'Date', 'Statut', ''],
        rows: [
          [
            'FAC-2025-014',
            'Kossi Mode',
            '5 000 FCFA',
            'Mai 2025',
            'Émise',
            'PDF',
          ],
          [
            'FAC-2025-013',
            'Tech Golfe',
            '10 000 FCFA',
            'Mai 2025',
            'Payée',
            'PDF',
          ],
        ],
      ),
    );
  }
}

class AdminReportsPage extends StatelessWidget {
  const AdminReportsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/reports',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Rapports & exports', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          Wrap(
            spacing: 12,
            runSpacing: 12,
            children: [
              for (final r in const [
                ('Commandes', Icons.receipt_long_outlined),
                ('Transactions', Icons.payments_outlined),
                ('Commerçants', Icons.storefront_outlined),
                ('Livreurs', Icons.two_wheeler),
                ('Utilisateurs', Icons.people_outline),
              ])
                SizedBox(
                  width: 200,
                  child: PlechapCard(
                    onTap: () {},
                    child: Column(
                      children: [
                        Icon(r.$2, size: 32, color: AppColors.primary),
                        const SizedBox(height: 8),
                        Text(
                          r.$1,
                          style: AppTypography.bodyMedium().copyWith(
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        const SizedBox(height: 4),
                        const Text(
                          'Exporter CSV / PDF',
                          style: TextStyle(
                            fontSize: 12,
                            color: AppColors.textSecondary,
                          ),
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

class AdminComplaintsPage extends StatelessWidget {
  const AdminComplaintsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/complaints',
      child: const DataTablePage(
        title: 'Réclamations',
        headers: [
          'Référence',
          'Client',
          'Sujet',
          'Commande',
          'Statut',
          'Assigné',
        ],
        rows: [
          [
            'REC-0042',
            'Afi',
            'Colis endommagé',
            'PC-000284',
            'En cours',
            'Support 1',
          ],
          [
            'REC-0041',
            'Edem',
            'Article non conforme',
            'PC-000280',
            'Résolue',
            'Support 2',
          ],
          [
            'REC-0040',
            'Ama',
            'Retard de livraison',
            'PC-000278',
            'En cours',
            'Support 1',
          ],
        ],
      ),
    );
  }
}

class AdminTicketsPage extends StatelessWidget {
  const AdminTicketsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/tickets',
      child: const DataTablePage(
        title: 'Tickets support',
        headers: ['Référence', 'Demandeur', 'Sujet', 'Priorité', 'Statut'],
        rows: [
          ['TCK-0123', 'Kossi Mode', 'Problème de paiement', 'Haute', 'Ouvert'],
          ['TCK-0122', 'Yao Agbeko', 'Question gains', 'Normale', 'Répondu'],
          ['TCK-0121', 'Afi Mensah', 'Adresse erronée', 'Normale', 'Résolu'],
        ],
      ),
    );
  }
}

class AdminReviewsPage extends StatelessWidget {
  const AdminReviewsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/reviews',
      child: const DataTablePage(
        title: 'Avis & modération',
        headers: ['Auteur', 'Cible', 'Note', 'Commentaire', 'Statut'],
        rows: [
          ['Afi', 'PC-000284', '5★', 'Très bon produit', 'Publié'],
          ['Edem', 'Kossi Mode', '2★', 'Retard inhabituel', 'Signalé'],
        ],
      ),
    );
  }
}

class AdminNotificationsPage extends StatelessWidget {
  const AdminNotificationsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/notifications',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  'Notifications globales',
                  style: AppTypography.headlineMedium(),
                ),
              ),
              PlechapButton(
                label: 'Nouvelle notification',
                expand: false,
                height: 40,
                onPressed: () {},
              ),
            ],
          ),
          const SizedBox(height: 16),
          const PlechapCard(
            child: Column(
              children: [
                PlechapKeyValueRow(
                  label: 'Promo mode -10%',
                  value: 'Envoyée · 2 140 destinataires',
                ),
                PlechapKeyValueRow(
                  label: 'Nouveau livreur',
                  value: 'Diffusion sectorielle · Bè',
                ),
                PlechapKeyValueRow(
                  label: 'Maintenance',
                  value: 'Planifiée samedi 2h',
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class AdminContentPage extends StatelessWidget {
  const AdminContentPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/content',
      child: const DataTablePage(
        title: 'Contenus & catégories',
        headers: ['Type', 'Libellé', 'Ordre', 'Statut'],
        rows: [
          ['Catégorie', 'Mode', '1', 'Publiée'],
          ['Catégorie', 'Beauté', '2', 'Publiée'],
          ['Bannière', 'Promo Ramadan', '—', 'Planifiée'],
        ],
      ),
    );
  }
}

class AdminActivityPage extends StatelessWidget {
  const AdminActivityPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/activity',
      child: const DataTablePage(
        title: 'Journal d\'activité',
        headers: ['Heure', 'Administrateur', 'Action', 'Cible'],
        rows: [
          ['14:32', 'Admin Ops', 'Validation commerçant', 'Naturelle'],
          ['14:15', 'Admin Fin', 'Approbation retrait', 'RET-0032'],
          ['13:58', 'Support 1', 'Réponse ticket', 'TCK-0123'],
        ],
      ),
    );
  }
}

class AdminSettingsPage extends StatelessWidget {
  const AdminSettingsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/settings',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Paramètres de la plateforme',
            style: AppTypography.headlineMedium(),
          ),
          const SizedBox(height: 16),
          const PlechapCard(
            padding: EdgeInsets.all(14),
            child: Column(
              children: [
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('Maintenance'),
                  subtitle: Text('Mode maintenance public'),
                  value: false,
                  activeThumbColor: AppColors.primary,
                  onChanged: null,
                ),
                Divider(height: 1),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('Nouvelles inscriptions'),
                  subtitle: Text('Autoriser les inscriptions clients'),
                  value: true,
                  activeThumbColor: AppColors.primary,
                  onChanged: null,
                ),
                Divider(height: 1),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('Paiement à la livraison'),
                  subtitle: Text('Autoriser le paiement espèces'),
                  value: true,
                  activeThumbColor: AppColors.primary,
                  onChanged: null,
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          const PlechapCard(
            child: Column(
              children: [
                PlechapKeyValueRow(
                  label: 'Commission par défaut',
                  value: '10 %',
                ),
                PlechapKeyValueRow(
                  label: 'Plafond espèces livreur',
                  value: '100 000 FCFA',
                ),
                PlechapKeyValueRow(
                  label: 'Délai de livraison express',
                  value: '45 min',
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class AdminShopsPage extends StatelessWidget {
  const AdminShopsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/shops',
      child: const DataTablePage(
        title: 'Boutiques',
        headers: ['Nom', 'Commerçant', 'Quartier', 'Note', 'Statut', 'Action'],
        rows: [
          ['Kossi Mode', 'Kossi Mensah', 'Tokoin', '4,6', 'Publiée', 'Détail'],
          ['Naturelle', 'Afi Lawson', 'Bè', '4,4', 'En attente', 'Valider'],
          [
            'Tech Golfe',
            'Kodjo Agbeko',
            'Adidogomé',
            '4,2',
            'Publiée',
            'Détail',
          ],
        ],
      ),
    );
  }
}

class AdminProductsPage extends StatelessWidget {
  const AdminProductsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return DashboardShell(
      title: 'Administration',
      sections: adminSections,
      currentRoute: '/admin/products',
      child: const DataTablePage(
        title: 'Modération des produits',
        headers: [
          'Produit',
          'Boutique',
          'Prix',
          'Signalements',
          'Statut',
          'Action',
        ],
        rows: [
          ['Robe en wax', 'Kossi Mode', '12 500 FCFA', '0', 'Publié', 'Voir'],
          [
            'Huile miracle',
            'Naturelle',
            '8 000 FCFA',
            '3',
            'Signalé',
            'Modérer',
          ],
          ['Écouteurs BT', 'Tech Golfe', '6 000 FCFA', '0', 'Publié', 'Voir'],
        ],
      ),
    );
  }
}
