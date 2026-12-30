import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../../app/demo_data.dart';

/// Compte client : profil, commandes, services — bottom nav « Compte ».
class AccountPage extends StatelessWidget {
  const AccountPage({super.key});

  @override
  Widget build(BuildContext context) {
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
        currentIndex: 4,
        onTap: (i) =>
            context.go(['/home', '/search', '/cart', '/orders', '/account'][i]),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const PlechapCard(
            child: Row(
              children: [
                CircleAvatar(
                  radius: 26,
                  backgroundColor: AppColors.primary,
                  child: Icon(Icons.person, color: Colors.white),
                ),
                SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        demoUserName,
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      Text(
                        demoUserPhone,
                        style: TextStyle(
                          color: AppColors.textSecondary,
                          fontSize: 13,
                        ),
                      ),
                    ],
                  ),
                ),
                PlechapBadge('Client', variant: PlechapBadgeVariant.info),
              ],
            ),
          ),
          const SizedBox(height: 14),
          const PlechapSectionHeader(title: 'Mes services'),
          _MenuGrid(
            items: const [
              ('Mes commandes', Icons.receipt_long_outlined, '/orders'),
              ('Mes adresses', Icons.place_outlined, '/addresses'),
              (
                'Portefeuille',
                Icons.account_balance_wallet_outlined,
                '/wallet',
              ),
              ('Transactions', Icons.swap_vert, '/transactions'),
              ('Mes favoris', Icons.favorite_border, '/favorites'),
              ('Mes avis', Icons.rate_review_outlined, '/reviews'),
            ],
          ),
          const SizedBox(height: 14),
          const PlechapSectionHeader(title: 'Paramètres'),
          _MenuList(
            items: const [
              ('Notifications', Icons.notifications_outlined, '/notifications'),
              ('Centre d\'aide', Icons.help_outline, '/help'),
              ('Réclamations', Icons.report_problem_outlined, '/complaints'),
              ('Modifier le profil', Icons.edit_outlined, '/profile/edit'),
              ('Sécurité du compte', Icons.lock_outline, '/security'),
              ('Préférences', Icons.tune, '/preferences'),
            ],
          ),
          const SizedBox(height: 14),
          PlechapButton(
            label: 'Se déconnecter',
            variant: PlechapButtonVariant.outline,
            icon: Icons.logout,
            onPressed: () => context.go('/welcome'),
          ),
        ],
      ),
    );
  }
}

class _MenuGrid extends StatelessWidget {
  const _MenuGrid({required this.items});

  final List<(String, IconData, String)> items;

  @override
  Widget build(BuildContext context) {
    return PlechapCard(
      padding: const EdgeInsets.all(14),
      child: GridView.count(
        crossAxisCount: 3,
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        mainAxisSpacing: 14,
        crossAxisSpacing: 8,
        childAspectRatio: 1.1,
        children: [
          for (final i in items)
            InkWell(
              onTap: () => context.push(i.$3),
              borderRadius: BorderRadius.circular(10),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Container(
                    width: 44,
                    height: 44,
                    decoration: BoxDecoration(
                      color: AppColors.cream,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Icon(i.$2, color: AppColors.primary),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    i.$1,
                    style: AppTypography.labelSmall(),
                    textAlign: TextAlign.center,
                    maxLines: 2,
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }
}

class _MenuList extends StatelessWidget {
  const _MenuList({required this.items});

  final List<(String, IconData, String)> items;

  @override
  Widget build(BuildContext context) {
    return PlechapCard(
      padding: const EdgeInsets.symmetric(horizontal: 14),
      child: Column(
        children: [
          for (var i = 0; i < items.length; i++) ...[
            if (i > 0) const Divider(height: 1),
            ListTile(
              contentPadding: EdgeInsets.zero,
              leading: Icon(items[i].$2, color: AppColors.primary, size: 22),
              title: Text(items[i].$1, style: AppTypography.bodyMedium()),
              trailing: const Icon(
                Icons.chevron_right,
                color: AppColors.textSecondary,
              ),
              onTap: () => context.push(items[i].$3),
            ),
          ],
        ],
      ),
    );
  }
}

/// Modification du profil.
class EditProfilePage extends StatelessWidget {
  const EditProfilePage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Modifier le profil'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Center(
            child: Stack(
              children: [
                const CircleAvatar(
                  radius: 44,
                  backgroundColor: AppColors.cream,
                  child: Icon(Icons.person, size: 48, color: AppColors.primary),
                ),
                Positioned(
                  right: 0,
                  bottom: 0,
                  child: Container(
                    padding: const EdgeInsets.all(6),
                    decoration: const BoxDecoration(
                      color: AppColors.primary,
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(
                      Icons.camera_alt,
                      size: 16,
                      color: Colors.white,
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),
          PlechapTextField(
            controller: TextEditingController(text: 'Afi'),
            label: 'Nom complet',
            hint: 'Ex. Afi Mensah',
          ),
          const SizedBox(height: 14),
          const PlechapTextField(
            label: 'Téléphone',
            hint: 'Ex. 90 00 00 00',
            keyboardType: TextInputType.phone,
          ),
          const SizedBox(height: 14),
          const PlechapTextField(
            label: 'Email (optionnel)',
            hint: 'vous@exemple.com',
            keyboardType: TextInputType.emailAddress,
          ),
          const SizedBox(height: 20),
          PlechapButton(label: 'Enregistrer', onPressed: () => context.pop()),
        ],
      ),
    );
  }
}

/// Portefeuille : solde + actions.
class WalletPage extends StatelessWidget {
  const WalletPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Mon portefeuille'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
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
                  style: TextStyle(fontSize: 30, fontWeight: FontWeight.w700),
                ),
                SizedBox(height: 4),
                Text(
                  'Crédits de remboursement et promos',
                  style: TextStyle(
                    color: AppColors.textOnDarkMuted,
                    fontSize: 12,
                  ),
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
                  onPressed: () => context.push('/wallet/recharge'),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: PlechapButton(
                  label: 'Retirer',
                  height: 44,
                  variant: PlechapButtonVariant.outline,
                  onPressed: () {},
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          PlechapSectionHeader(
            title: 'Dernières transactions',
            actionLabel: 'Tout voir',
            onAction: () => context.push('/transactions'),
          ),
          for (final t in const [
            ('Remboursement PC-000112', '-5 000 FCFA', 'Remboursement', false),
            ('Bonus parrainage', '+2 000 FCFA', 'Bonus', true),
            ('Crédit promo', '+1 500 FCFA', 'Promotion', true),
          ])
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: PlechapCard(
                padding: const EdgeInsets.all(12),
                child: Row(
                  children: [
                    Icon(
                      t.$4 ? Icons.arrow_downward : Icons.arrow_upward,
                      color: t.$4 ? AppColors.success : AppColors.error,
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            t.$1,
                            style: AppTypography.bodyMedium().copyWith(
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          Text(
                            t.$3,
                            style: AppTypography.labelSmall(
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Text(
                      t.$2,
                      style: AppTypography.bodyMedium().copyWith(
                        fontWeight: FontWeight.w700,
                        color: t.$4 ? AppColors.success : AppColors.ink,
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

/// Recharge du portefeuille.
class WalletRechargePage extends StatelessWidget {
  const WalletRechargePage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Recharger'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final a in [1000, 2500, 5000, 10000, 25000])
                PlechapChip(label: '$a FCFA', selected: false, onTap: () {}),
            ],
          ),
          const SizedBox(height: 14),
          const PlechapTextField(
            label: 'Montant',
            hint: 'Ex. 5 000 FCFA',
            keyboardType: TextInputType.number,
          ),
          const SizedBox(height: 14),
          const PlechapTextField(
            label: 'Numéro Mobile Money',
            hint: 'Ex. 90 00 00 00',
            keyboardType: TextInputType.phone,
          ),
          const SizedBox(height: 20),
          PlechapButton(label: 'Recharger', onPressed: () => context.pop()),
        ],
      ),
    );
  }
}

/// Historique des transactions.
class TransactionsPage extends StatelessWidget {
  const TransactionsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Transactions'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        children: [
          for (final t in demoOrders.take(6))
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: PlechapCard(
                padding: const EdgeInsets.all(12),
                child: Row(
                  children: [
                    const Icon(
                      Icons.shopping_bag_outlined,
                      color: AppColors.primary,
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Commande ${t.reference}',
                            style: AppTypography.bodyMedium().copyWith(
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          Text(
                            '${t.payment} · ${t.status}',
                            style: AppTypography.labelSmall(
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Text(
                      '-${t.amountLabel}',
                      style: AppTypography.bodyMedium().copyWith(
                        fontWeight: FontWeight.w700,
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

/// Mes avis.
class MyReviewsPage extends StatelessWidget {
  const MyReviewsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Mes avis'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        children: [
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
              padding: const EdgeInsets.only(bottom: 10),
              child: PlechapCard(
                padding: const EdgeInsets.all(12),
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
                    Text(r.$3, style: AppTypography.bodyMedium()),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}

/// Notifications.
class NotificationsPage extends StatelessWidget {
  const NotificationsPage({super.key});

  static const _items = [
    (
      'Commande confirmée',
      'La boutique Kossi Mode a confirmé PC-000128.',
      'Il y a 2 h',
      true,
    ),
    ('Livreur en route', 'Yao arrive avec votre colis.', 'Il y a 30 min', true),
    ('Promotion', '-10% sur la mode ce week-end.', 'Hier', false),
    (
      'Remboursement',
      '5 000 FCFA recrédités sur votre portefeuille.',
      'Lundi',
      false,
    ),
  ];

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Notifications'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        children: [
          for (final n in _items)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: PlechapCard(
                padding: const EdgeInsets.all(12),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Icon(
                      n.$4
                          ? Icons.notifications_active
                          : Icons.notifications_none,
                      color: n.$4 ? AppColors.primary : AppColors.textSecondary,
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

/// Centre d'aide.
class HelpPage extends StatelessWidget {
  const HelpPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Centre d\'aide'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        children: [
          const PlechapTextField(
            hint: 'Rechercher une question',
            prefixIcon: Icons.search,
          ),
          const SizedBox(height: 14),
          for (final f in const [
            (
              'Comment passer une commande ?',
              'Accueil → produit → panier → confirmer.',
            ),
            (
              'Quels modes de paiement sont acceptés ?',
              'Mobile Money (T-Money, Flooz), carte bancaire et paiement à la livraison.',
            ),
            (
              'Que faire si ma commande est en retard ?',
              'Contactez le livreur depuis le suivi ou ouvrez une réclamation.',
            ),
            (
              'Comment être remboursé ?',
              'Le montant est recrédité sur votre portefeuille sous 24 h.',
            ),
          ])
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: PlechapCard(
                padding: const EdgeInsets.all(14),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      f.$1,
                      style: AppTypography.bodyMedium().copyWith(
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      f.$2,
                      style: AppTypography.bodyMedium(
                        color: AppColors.textSecondary,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          PlechapButton(
            label: 'Contacter le support',
            variant: PlechapButtonVariant.outline,
            icon: Icons.support_agent,
            onPressed: () => context.push('/complaints/new'),
          ),
        ],
      ),
    );
  }
}

/// Liste des réclamations.
class ComplaintsPage extends StatelessWidget {
  const ComplaintsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Mes réclamations'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          PlechapButton(
            label: 'Nouvelle réclamation',
            icon: Icons.add,
            onPressed: () => context.push('/complaints/new'),
          ),
          const SizedBox(height: 14),
          for (final c in const [
            (
              'REC-0042',
              'Colis endommagé à la livraison',
              'En cours',
              PlechapBadgeVariant.info,
            ),
            (
              'REC-0038',
              'Article non conforme',
              'Résolue',
              PlechapBadgeVariant.ok,
            ),
          ])
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: PlechapCard(
                padding: const EdgeInsets.all(14),
                onTap: () => context.push('/complaints/${c.$1}'),
                child: Row(
                  children: [
                    const Icon(
                      Icons.report_problem_outlined,
                      color: AppColors.warning,
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            c.$2,
                            style: AppTypography.bodyMedium().copyWith(
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          Text(
                            c.$1,
                            style: AppTypography.labelSmall(
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    PlechapBadge(c.$3, variant: c.$4),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}

/// Détail réclamation + conversation.
class ComplaintDetailPage extends StatelessWidget {
  const ComplaintDetailPage({super.key, required this.id});

  final String id;

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: Text('Réclamation $id'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        children: [
          const PlechapCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                PlechapKeyValueRow(
                  label: 'Sujet',
                  value: 'Colis endommagé à la livraison',
                ),
                PlechapKeyValueRow(label: 'Commande', value: 'PC-000127'),
                PlechapKeyValueRow(
                  label: 'Statut',
                  value: 'En cours de traitement',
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
                  'Conversation',
                  style: TextStyle(fontWeight: FontWeight.w700),
                ),
                SizedBox(height: 10),
                _Bubble(
                  text:
                      'Bonjour, mon colis est arrivé abîmé. Je joins des photos.',
                  mine: false,
                ),
                SizedBox(height: 8),
                _Bubble(
                  text:
                      'Bonjour Afi, nous sommes désolés. Envoyez-nous les photos ici.',
                  mine: true,
                ),
              ],
            ),
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Expanded(child: PlechapTextField(hint: 'Écrire un message...')),
              const SizedBox(width: 8),
              PlechapButton(
                label: '',
                expand: false,
                icon: Icons.send,
                height: 44,
                onPressed: () {},
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _Bubble extends StatelessWidget {
  const _Bubble({required this.text, required this.mine});

  final String text;
  final bool mine;

  @override
  Widget build(BuildContext context) {
    return Align(
      alignment: mine ? Alignment.centerRight : Alignment.centerLeft,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        decoration: BoxDecoration(
          color: mine ? AppColors.primary : AppColors.cream,
          borderRadius: BorderRadius.circular(12),
        ),
        child: Text(
          text,
          style: TextStyle(
            color: mine ? Colors.white : AppColors.ink,
            fontSize: 13,
          ),
        ),
      ),
    );
  }
}

/// Création d'une réclamation.
class NewComplaintPage extends StatelessWidget {
  const NewComplaintPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Nouvelle réclamation'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const PlechapTextField(
            label: 'Commande concernée',
            hint: 'Ex. PC-000127',
          ),
          const SizedBox(height: 14),
          const PlechapTextField(label: 'Sujet', hint: 'Décrivez le problème'),
          const SizedBox(height: 14),
          const PlechapTextField(
            label: 'Description',
            hint: 'Détails, photos jointes...',
            maxLines: 4,
          ),
          const SizedBox(height: 14),
          PlechapButton(
            label: 'Envoyer',
            icon: Icons.send,
            onPressed: () => context.push('/complaints'),
          ),
        ],
      ),
    );
  }
}

/// Sécurité du compte.
class SecurityPage extends StatelessWidget {
  const SecurityPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Sécurité'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        children: [
          _SecurityTile(
            title: 'Mot de passe',
            subtitle: 'Dernière modification il y a 3 mois',
            onTap: () {},
          ),
          const SizedBox(height: 10),
          _SecurityTile(
            title: 'Vérification en deux étapes',
            subtitle: 'Désactivée',
            onTap: () {},
          ),
          const SizedBox(height: 10),
          _SecurityTile(
            title: 'Appareils connectés',
            subtitle: '2 appareils',
            onTap: () {},
          ),
          const SizedBox(height: 10),
          _SecurityTile(
            title: 'Sessions actives',
            subtitle: 'Gérer vos sessions',
            onTap: () {},
          ),
        ],
      ),
    );
  }
}

class _SecurityTile extends StatelessWidget {
  const _SecurityTile({
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  final String title;
  final String subtitle;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return PlechapCard(
      padding: const EdgeInsets.all(14),
      onTap: onTap,
      child: Row(
        children: [
          const Icon(Icons.lock_outline, color: AppColors.primary),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: AppTypography.bodyMedium().copyWith(
                    fontWeight: FontWeight.w600,
                  ),
                ),
                Text(
                  subtitle,
                  style: AppTypography.labelSmall(
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
          ),
          const Icon(Icons.chevron_right, color: AppColors.textSecondary),
        ],
      ),
    );
  }
}

/// Préférences.
class PreferencesPage extends StatelessWidget {
  const PreferencesPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Préférences'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        children: [
          const PlechapCard(
            padding: EdgeInsets.all(14),
            child: Column(
              children: [
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('Notifications push'),
                  subtitle: Text('Suivi de commande, promos'),
                  value: true,
                  activeThumbColor: AppColors.primary,
                  onChanged: null,
                ),
                Divider(height: 1),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('Notifications SMS'),
                  subtitle: Text('Confirmations de commande'),
                  value: false,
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
              ],
            ),
          ),
          const SizedBox(height: 10),
          const PlechapSectionHeader(title: 'Langue'),
          const PlechapCard(
            padding: EdgeInsets.symmetric(horizontal: 14),
            child: Column(
              children: [
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('Français'),
                  trailing: Icon(Icons.check, color: AppColors.primary),
                ),
                Divider(height: 1),
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('English'),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
