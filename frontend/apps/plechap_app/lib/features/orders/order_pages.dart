import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../../app/demo_data.dart';

/// Mes commandes : liste avec filtres statut.
class OrdersPage extends StatefulWidget {
  const OrdersPage({super.key});

  @override
  State<OrdersPage> createState() => _OrdersPageState();
}

class _OrdersPageState extends State<OrdersPage> {
  String _filter = 'Toutes';

  static const _filters = ['Toutes', 'En cours', 'Livrées', 'Annulées'];

  bool _matches(DemoOrder o) {
    switch (_filter) {
      case 'En cours':
        return o.status == 'En cours de livraison';
      case 'Livrées':
        return o.status == 'Livrée';
      case 'Annulées':
        return o.status == 'Annulée';
      default:
        return true;
    }
  }

  PlechapBadgeVariant _variant(String status) {
    switch (status) {
      case 'Livrée':
        return PlechapBadgeVariant.ok;
      case 'Annulée':
        return PlechapBadgeVariant.error;
      default:
        return PlechapBadgeVariant.info;
    }
  }

  @override
  Widget build(BuildContext context) {
    final orders = demoOrders.where(_matches).toList();
    return PlechapScreen(
      header: const PlechapAppHeader(
        greetingName: demoUserName,
        roleLabel: 'Client',
      ),
      bottomNav: PlechapBottomNav(
        items: const [
          PlechapNavItem(
            icon: Icons.home_outlined,
            label: 'Accueil',
            route: '/home',
          ),
          PlechapNavItem(
            icon: Icons.search,
            label: 'Recherche',
            route: '/search',
          ),
          PlechapNavItem(
            icon: Icons.shopping_bag_outlined,
            label: 'Panier',
            route: '/cart',
          ),
          PlechapNavItem(
            icon: Icons.receipt_long_outlined,
            label: 'Commandes',
            route: '/orders',
          ),
          PlechapNavItem(
            icon: Icons.person_outline,
            label: 'Compte',
            route: '/account',
          ),
        ],
        currentIndex: 3,
        onTap: (i) =>
            context.go(['/home', '/search', '/cart', '/orders', '/account'][i]),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            height: 34,
            child: ListView(
              scrollDirection: Axis.horizontal,
              children: [
                for (final f in _filters)
                  Padding(
                    padding: const EdgeInsets.only(right: 6),
                    child: PlechapChip(
                      label: f,
                      selected: _filter == f,
                      onTap: () => setState(() => _filter = f),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          if (orders.isEmpty)
            const PlechapEmptyState(
              icon: Icons.receipt_long_outlined,
              title: 'Aucune commande',
              message: 'Vos commandes apparaîtront ici.',
            )
          else
            for (final o in orders)
              Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: PlechapCard(
                  padding: const EdgeInsets.all(14),
                  onTap: () => context.push('/order/${o.reference}'),
                  child: Column(
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  o.reference,
                                  style: AppTypography.bodyMedium().copyWith(
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                Text(
                                  o.items,
                                  style: AppTypography.labelSmall(
                                    color: AppColors.textSecondary,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              Text(
                                o.amountLabel,
                                style: AppTypography.bodyMedium().copyWith(
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              PlechapBadge(
                                o.status,
                                variant: _variant(o.status),
                              ),
                            ],
                          ),
                        ],
                      ),
                      if (o.status != 'Livrée' && o.status != 'Annulée') ...[
                        const SizedBox(height: 10),
                        PlechapButton(
                          label: 'Suivre la livraison',
                          variant: PlechapButtonVariant.outline,
                          height: 36,
                          expand: false,
                          icon: Icons.local_shipping_outlined,
                          onPressed: () =>
                              context.push('/order/${o.reference}/tracking'),
                        ),
                      ],
                    ],
                  ),
                ),
              ),
        ],
      ),
    );
  }
}

/// Détail d'une commande.
class OrderDetailPage extends StatelessWidget {
  const OrderDetailPage({super.key, required this.reference});

  final String reference;

  DemoOrder? get _order {
    for (final o in demoOrders) {
      if (o.reference == reference) return o;
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    final o = _order;
    if (o == null) {
      return const Scaffold(body: Center(child: Text('Commande introuvable')));
    }
    return PlechapScreen(
      header: AppBar(
        title: Text(o.reference),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          PlechapCard(
            child: Row(
              children: [
                const Icon(
                  Icons.receipt_long_outlined,
                  color: AppColors.primary,
                  size: 28,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        o.status,
                        style: AppTypography.bodyMedium().copyWith(
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      Text(
                        '${o.items} · ${o.payment}',
                        style: AppTypography.labelSmall(
                          color: AppColors.textSecondary,
                        ),
                      ),
                    ],
                  ),
                ),
                Text(
                  o.amountLabel,
                  style: AppTypography.titleLarge().copyWith(
                    color: AppColors.primaryDark,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 10),
          const PlechapCard(
            child: Column(
              children: [
                PlechapKeyValueRow(
                  label: 'Adresse',
                  value: 'Face à la pharmacie du marché, Tokoin',
                ),
                PlechapKeyValueRow(
                  label: 'Mode de livraison',
                  value: 'Cet après-midi',
                ),
                PlechapKeyValueRow(
                  label: 'Paiement',
                  value: 'T-Money (séquestre)',
                ),
                PlechapKeyValueRow(label: 'Code de suivi', value: 'PLC-7F3K'),
              ],
            ),
          ),
          const SizedBox(height: 16),
          if (o.status != 'Livrée' && o.status != 'Annulée')
            PlechapButton(
              label: 'Suivre la livraison',
              icon: Icons.local_shipping_outlined,
              onPressed: () => context.push('/order/${o.reference}/tracking'),
            ),
          if (o.status == 'Livrée') ...[
            const SizedBox(height: 10),
            PlechapButton(
              label: 'Confirmer la réception',
              variant: PlechapButtonVariant.outline,
              icon: Icons.check,
              onPressed: () {},
            ),
            const SizedBox(height: 10),
            PlechapButton(
              label: 'Noter la commande',
              icon: Icons.star_outline,
              onPressed: () => context.push('/order/${o.reference}/review'),
            ),
          ],
        ],
      ),
    );
  }
}

/// Suivi de livraison : carte, étapes, infos livreur.
class OrderTrackingPage extends StatelessWidget {
  const OrderTrackingPage({super.key, required this.reference});

  final String reference;

  static const _steps = [
    ('Commandée', 'Aujourd’hui, 10:24', true),
    ('Confirmée par la boutique', 'Aujourd’hui, 10:31', true),
    ('Livreur assigné', 'Aujourd’hui, 10:40', true),
    ('Colis récupéré', 'En cours', false),
    ('En livraison', 'À venir', false),
    ('Livrée', 'À venir', false),
  ];

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Suivi de livraison'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const PlechapImagePlaceholder(
            height: 180,
            width: double.infinity,
            icon: Icons.map_outlined,
            label: 'Position du livreur',
          ),
          const SizedBox(height: 14),
          PlechapCard(
            child: Row(
              children: [
                const CircleAvatar(
                  backgroundColor: AppColors.primary,
                  child: Icon(Icons.person, color: Colors.white),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Livreur : Yao',
                        style: AppTypography.bodyMedium().copyWith(
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      Text(
                        'Motos-taxis · Plaque TG-4521',
                        style: AppTypography.labelSmall(
                          color: AppColors.textSecondary,
                        ),
                      ),
                      Text(
                        '4,8/5 · 312 livraisons',
                        style: AppTypography.labelSmall(
                          color: AppColors.textSecondary,
                        ),
                      ),
                    ],
                  ),
                ),
                PlechapButton(
                  label: 'Appeler',
                  expand: false,
                  height: 36,
                  icon: Icons.phone,
                  onPressed: () {},
                ),
              ],
            ),
          ),
          const SizedBox(height: 10),
          const PlechapCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Historique',
                  style: TextStyle(fontWeight: FontWeight.w700),
                ),
                SizedBox(height: 12),
                _StepList(),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _StepList extends StatelessWidget {
  const _StepList();

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        for (var i = 0; i < OrderTrackingPage._steps.length; i++) ...[
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 22,
                height: 22,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: OrderTrackingPage._steps[i].$3
                      ? AppColors.primary
                      : AppColors.borderStrong,
                ),
                child: const Icon(Icons.check, size: 14, color: Colors.white),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.only(bottom: 14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        OrderTrackingPage._steps[i].$1,
                        style: AppTypography.bodyMedium().copyWith(
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      Text(
                        OrderTrackingPage._steps[i].$2,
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
          if (i < OrderTrackingPage._steps.length - 1)
            Padding(
              padding: const EdgeInsets.only(left: 10),
              child: Container(width: 2, height: 10, color: AppColors.border),
            ),
        ],
      ],
    );
  }
}

/// Évaluation commande + livreur.
class OrderReviewPage extends StatefulWidget {
  const OrderReviewPage({super.key, required this.reference});

  final String reference;

  @override
  State<OrderReviewPage> createState() => _OrderReviewPageState();
}

class _OrderReviewPageState extends State<OrderReviewPage> {
  int _orderRating = 5;
  int _courierRating = 5;

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Évaluer'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const PlechapSectionHeader(title: 'Commande'),
          PlechapCard(
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    for (var i = 1; i <= 5; i++)
                      IconButton(
                        onPressed: () => setState(() => _orderRating = i),
                        icon: Icon(
                          i <= _orderRating ? Icons.star : Icons.star_border,
                          color: AppColors.warning,
                          size: 32,
                        ),
                      ),
                  ],
                ),
                const PlechapTextField(
                  hint: 'Votre commentaire (optionnel)',
                  maxLines: 3,
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          const PlechapSectionHeader(title: 'Livreur'),
          PlechapCard(
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    for (var i = 1; i <= 5; i++)
                      IconButton(
                        onPressed: () => setState(() => _courierRating = i),
                        icon: Icon(
                          i <= _courierRating ? Icons.star : Icons.star_border,
                          color: AppColors.warning,
                          size: 32,
                        ),
                      ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),
          PlechapButton(
            label: 'Envoyer mon avis',
            onPressed: () => context.pop(),
          ),
        ],
      ),
    );
  }
}

/// Annulation de commande.
class CancelOrderPage extends StatelessWidget {
  const CancelOrderPage({super.key, required this.reference});

  final String reference;

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Annuler la commande'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          PlechapCard(
            child: Column(
              children: [
                const Icon(
                  Icons.cancel_outlined,
                  size: 48,
                  color: AppColors.error,
                ),
                const SizedBox(height: 10),
                Text('Annuler $reference ?', style: AppTypography.titleLarge()),
                const SizedBox(height: 6),
                const Text(
                  'Si la boutique n\'a pas encore confirmé, le montant séquestré sera libéré immédiatement.',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: AppColors.textSecondary),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          PlechapButton(
            label: 'Confirmer l\'annulation',
            variant: PlechapButtonVariant.danger,
            onPressed: () => context.go('/orders'),
          ),
          const SizedBox(height: 10),
          PlechapButton(
            label: 'Garder la commande',
            variant: PlechapButtonVariant.outline,
            onPressed: () => context.pop(),
          ),
        ],
      ),
    );
  }
}
