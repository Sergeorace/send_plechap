import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../../app/demo_data.dart';

/// Site vitrine public : en-tête, pied de page, toutes les pages publiques.

/// Liens de navigation du site vitrine (menu hamburger sur petit écran).
const List<(String, String)> publicNavLinks = [
  ('Boutiques', '/shops'),
  ('Catalogue', '/catalog'),
  ('Comment ça marche', '/how-it-works'),
  ('Livraison', '/delivery'),
  ('FAQ', '/faq'),
  ('Télécharger', '/download'),
];

/// Champ de recherche du site vitrine : articles et boutiques.
class PublicSearchField extends StatefulWidget {
  const PublicSearchField({super.key, this.initialQuery, this.onSubmitted});

  final String? initialQuery;
  final VoidCallback? onSubmitted;

  @override
  State<PublicSearchField> createState() => _PublicSearchFieldState();
}

class _PublicSearchFieldState extends State<PublicSearchField> {
  late final TextEditingController _controller = TextEditingController(
    text: widget.initialQuery ?? '',
  );

  void _submit() {
    final q = _controller.text.trim();
    if (q.isEmpty) return;
    context.go('/catalog?q=${Uri.encodeComponent(q)}');
    widget.onSubmitted?.call();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return TextField(
      controller: _controller,
      onSubmitted: (_) => _submit(),
      textInputAction: TextInputAction.search,
      style: const TextStyle(fontSize: 14),
      decoration: InputDecoration(
        hintText: 'Rechercher un article ou une boutique…',
        hintStyle: const TextStyle(
          color: AppColors.textSecondary,
          fontSize: 13,
        ),
        prefixIcon: const Icon(
          Icons.search,
          size: 20,
          color: AppColors.textSecondary,
        ),
        suffixIcon: IconButton(
          icon: const Icon(Icons.arrow_forward, size: 18),
          color: AppColors.primary,
          onPressed: _submit,
        ),
        filled: true,
        fillColor: AppColors.white,
        contentPadding: const EdgeInsets.symmetric(vertical: 12),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide.none,
        ),
      ),
    );
  }
}

/// Normalise une chaîne pour la recherche (minuscules, sans accents).
String _norm(String s) => s
    .toLowerCase()
    .replaceAll('é', 'e')
    .replaceAll('è', 'e')
    .replaceAll('ê', 'e')
    .replaceAll('à', 'a')
    .replaceAll('ù', 'u')
    .replaceAll('ô', 'o')
    .replaceAll('î', 'i')
    .replaceAll('ç', 'c');

class PublicHeader extends StatelessWidget {
  const PublicHeader({super.key, required this.title});

  final String title;

  void _openMenu(BuildContext context) {
    showModalBottomSheet<void>(
      context: context,
      backgroundColor: AppColors.ink,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              for (final l in publicNavLinks)
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(
                    l.$1,
                    style: const TextStyle(
                      color: AppColors.textOnDark,
                      fontSize: 16,
                    ),
                  ),
                  onTap: () {
                    Navigator.of(ctx).pop();
                    context.go(l.$2);
                  },
                ),
              const Divider(color: Colors.white24),
              Row(
                children: [
                  Expanded(
                    child: PlechapButton(
                      label: 'Se connecter',
                      height: 44,
                      variant: PlechapButtonVariant.outline,
                      onPressed: () {
                        Navigator.of(ctx).pop();
                        context.go('/login');
                      },
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: PlechapButton(
                      label: 'Créer un compte',
                      height: 44,
                      onPressed: () {
                        Navigator.of(ctx).pop();
                        context.go('/register');
                      },
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final compact = MediaQuery.sizeOf(context).width < 720;
    return Container(
      color: AppColors.ink,
      padding: EdgeInsets.symmetric(
        horizontal: compact ? 16 : 32,
        vertical: 14,
      ),
      child: Row(
        children: [
          GestureDetector(
            onTap: () => context.go('/'),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  width: 34,
                  height: 34,
                  decoration: BoxDecoration(
                    color: AppColors.white,
                    borderRadius: BorderRadius.circular(9),
                  ),
                  padding: const EdgeInsets.all(4),
                  child: Image.asset(
                    'packages/plechap_design_system/assets/images/logo.png',
                    fit: BoxFit.contain,
                  ),
                ),
                if (!compact) ...[
                  const SizedBox(width: 10),
                  Text(
                    'Pléchap',
                    style: AppTypography.titleLarge(color: AppColors.white),
                  ),
                ],
              ],
            ),
          ),
          const Spacer(),
          if (compact)
            IconButton(
              icon: const Icon(Icons.menu, color: AppColors.white, size: 28),
              onPressed: () => _openMenu(context),
            )
          else ...[
            PlechapButton(
              label: 'Se connecter',
              expand: false,
              height: 40,
              variant: PlechapButtonVariant.outline,
              onPressed: () => context.go('/login'),
            ),
            const SizedBox(width: 10),
            PlechapButton(
              label: 'Créer un compte',
              expand: false,
              height: 40,
              onPressed: () => context.go('/register'),
            ),
          ],
        ],
      ),
    );
  }
}

/// Nombre de colonnes de grille adapté à la largeur d'écran.
int gridColumns(
  BuildContext context, {
  required int desktop,
  int tablet = 2,
  int mobile = 1,
}) {
  final w = MediaQuery.sizeOf(context).width;
  if (w >= 1000) return desktop;
  if (w >= 640) return tablet;
  return mobile;
}

class PublicFooter extends StatelessWidget {
  const PublicFooter({super.key});

  @override
  Widget build(BuildContext context) {
    Widget col(String title, List<(String, String)> links) => Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Text(title, style: AppTypography.labelSmall(color: AppColors.white)),
        const SizedBox(width: 10),
        for (var i = 0; i < links.length; i++) ...[
          if (i > 0)
            const Text('·', style: TextStyle(color: AppColors.textOnDarkMuted)),
          GestureDetector(
            onTap: () => context.go(links[i].$2),
            child: Text(
              links[i].$1,
              style: const TextStyle(
                color: AppColors.textOnDarkMuted,
                fontSize: 12,
              ),
            ),
          ),
        ],
      ],
    );

    return Container(
      color: AppColors.ink,
      padding: EdgeInsets.symmetric(
        horizontal: MediaQuery.sizeOf(context).width < 720 ? 16 : 32,
        vertical: 20,
      ),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 1100),
          child: Wrap(
            spacing: 64,
            runSpacing: 16,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    width: 28,
                    height: 28,
                    decoration: BoxDecoration(
                      color: AppColors.white,
                      borderRadius: BorderRadius.circular(7),
                    ),
                    padding: const EdgeInsets.all(3),
                    child: Image.asset(
                      'packages/plechap_design_system/assets/images/logo.png',
                      fit: BoxFit.contain,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    'Pléchap',
                    style: AppTypography.labelLarge(color: AppColors.white),
                  ),
                  const SizedBox(width: 10),
                  const Text(
                    '· Marketplace & livraison à Lomé',
                    style: TextStyle(
                      color: AppColors.textOnDarkMuted,
                      fontSize: 12,
                    ),
                  ),
                ],
              ),
              col('Légal', const [
                ('CGU', '/legal/cgu'),
                ('Confidentialité', '/legal/privacy'),
                ('Mentions légales', '/legal/legal'),
              ]),
              col('Aide', const [
                ('FAQ', '/faq'),
                ('Contact', '/contact'),
                ('Télécharger', '/download'),
              ]),
            ],
          ),
        ),
      ),
    );
  }
}

/// Gabarit de page publique : header sombre + contenu + footer.
class PublicPage extends StatelessWidget {
  const PublicPage({super.key, required this.title, required this.child});

  final String title;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.surface,
      body: Column(
        children: [
          PublicHeader(title: title),
          Expanded(
            child: SingleChildScrollView(
              child: Column(
                children: [
                  Padding(
                    padding: EdgeInsets.symmetric(
                      horizontal: MediaQuery.sizeOf(context).width < 720
                          ? 16
                          : 32,
                      vertical: 24,
                    ),
                    child: Center(
                      child: ConstrainedBox(
                        constraints: const BoxConstraints(maxWidth: 1100),
                        child: child,
                      ),
                    ),
                  ),
                  const PublicFooter(),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Accueil / landing : hero, catégories, boutiques, livreurs, CTA.
class LandingPage extends StatelessWidget {
  const LandingPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PublicPage(
      title: 'Pléchap',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Hero — photo vitrine en arrière-plan
          ClipRRect(
            borderRadius: BorderRadius.circular(24),
            child: SizedBox(
              width: double.infinity,
              height: 560,
              child: Stack(
                children: [
                  Positioned.fill(
                    child: Image.asset(
                      'assets/images/hero_vitrine.jpg',
                      fit: BoxFit.cover,
                    ),
                  ),
                  Positioned.fill(
                    child: DecoratedBox(
                      decoration: BoxDecoration(
                        gradient: LinearGradient(
                          begin: Alignment.centerLeft,
                          end: Alignment.centerRight,
                          colors: [
                            AppColors.white.withValues(alpha: 0.94),
                            AppColors.white.withValues(alpha: 0.72),
                            AppColors.white.withValues(alpha: 0.25),
                          ],
                        ),
                      ),
                    ),
                  ),
                  Positioned.fill(
                    child: Padding(
                      padding: EdgeInsets.symmetric(
                        horizontal: MediaQuery.sizeOf(context).width < 720
                            ? 24
                            : 48,
                        vertical: MediaQuery.sizeOf(context).width < 720
                            ? 28
                            : 40,
                      ),
                      child: MediaQuery.sizeOf(context).width < 720
                          ? const Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                _HeroText(),
                                SizedBox(height: 20),
                                _HeroSideInfo(),
                              ],
                            )
                          : const Row(
                              crossAxisAlignment: CrossAxisAlignment.center,
                              children: [
                                Expanded(child: _HeroText()),
                                SizedBox(width: 40),
                                _HeroSideInfo(),
                              ],
                            ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 24),
          const PlechapSectionHeader(title: 'Catégories'),
          Wrap(
            spacing: 10,
            runSpacing: 10,
            children: [
              for (final c in categories)
                PlechapChip(
                  label: c,
                  selected: false,
                  onTap: () =>
                      context.go('/catalog?cat=${Uri.encodeComponent(c)}'),
                ),
            ],
          ),
          const SizedBox(height: 20),
          Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 560),
              child: const PublicSearchField(),
            ),
          ),
          const SizedBox(height: 24),
          PlechapSectionHeader(
            title: 'Boutiques populaires',
            actionLabel: 'Tout voir',
            onAction: () => context.go('/shops'),
          ),
          GridView.count(
            crossAxisCount: gridColumns(context, desktop: 3),
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 14,
            crossAxisSpacing: 14,
            childAspectRatio: 1.8,
            children: [
              for (final s in shops.take(3))
                PlechapShopCard(
                  name: s.name,
                  meta: '${s.quarter} · ${s.category} · ${s.rating}/5',
                  onTap: () => context.go('/shop/${s.id}'),
                ),
            ],
          ),
          const SizedBox(height: 24),
          const PlechapSectionHeader(title: 'Produits à la une'),
          GridView.count(
            crossAxisCount: gridColumns(context, desktop: 4, mobile: 2),
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 14,
            crossAxisSpacing: 14,
            childAspectRatio: 0.75,
            children: [
              for (final p in products.take(4))
                PlechapProductCard(
                  name: p.name,
                  shopName: shopById(p.shopId)?.name ?? '',
                  price: p.priceLabel,
                  onTap: () => context.go('/product/${p.id}'),
                ),
            ],
          ),
          const SizedBox(height: 24),
          const PlechapSectionHeader(title: 'Comment ça marche'),
          if (MediaQuery.sizeOf(context).width < 720)
            Column(
              children: [
                for (var i = 0; i < 3; i++) ...[
                  if (i > 0) const SizedBox(height: 12),
                  _HowStep(i),
                ],
              ],
            )
          else
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                for (var i = 0; i < 3; i++) ...[
                  if (i > 0) const SizedBox(width: 14),
                  Expanded(child: _HowStep(i)),
                ],
              ],
            ),
          const SizedBox(height: 24),
          const PlechapSectionHeader(title: 'Questions fréquentes'),
          for (final f in const [
            (
              'Comment passer une commande ?',
              'Parcourez le catalogue ou les boutiques, ajoutez au panier et confirmez. Paiement Mobile Money, carte ou à la livraison.',
            ),
            (
              'Quels quartiers sont couverts ?',
              'Toute la ville de Lomé : Tokoin, Bè, Adidogomé, Cacavéli, Grand Marché, Agoè et environs.',
            ),
            (
              'Comment suivre ma livraison ?',
              'Un code de suivi vous est communiqué à la commande. Suivez le colis en temps réel depuis l\'application ou le site.',
            ),
            (
              'Que faire en cas de problème ?',
              'Ouvrez une réclamation depuis votre espace ou contactez le support. Réponse sous 24 h.',
            ),
          ])
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: PlechapCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(f.$1, style: AppTypography.titleLarge()),
                    const SizedBox(height: 6),
                    Text(
                      f.$2,
                      style: const TextStyle(
                        color: AppColors.textSecondary,
                        height: 1.5,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          const SizedBox(height: 24),
          const PlechapSectionHeader(title: 'Devenir livreur'),
          PlechapCard(
            child: MediaQuery.sizeOf(context).width < 720
                ? Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          const Icon(
                            Icons.two_wheeler,
                            size: 40,
                            color: AppColors.primary,
                          ),
                          const SizedBox(width: 16),
                          const Expanded(
                            child: Text(
                              'Gagnez jusqu\'à 3 000 FCFA par course. Inscription en ligne, documents vérifiés sous 48 h.',
                              style: TextStyle(fontSize: 15, height: 1.5),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),
                      PlechapButton(
                        label: 'S\'inscrire',
                        onPressed: () => context.go('/register/courier'),
                      ),
                    ],
                  )
                : Row(
                    children: [
                      const Icon(
                        Icons.two_wheeler,
                        size: 40,
                        color: AppColors.primary,
                      ),
                      const SizedBox(width: 16),
                      const Expanded(
                        child: Text(
                          'Gagnez jusqu\'à 3 000 FCFA par course. Inscription en ligne, documents vérifiés sous 48 h.',
                          style: TextStyle(fontSize: 15, height: 1.5),
                        ),
                      ),
                      PlechapButton(
                        label: 'S\'inscrire',
                        expand: false,
                        onPressed: () => context.go('/register/courier'),
                      ),
                    ],
                  ),
          ),
        ],
      ),
    );
  }
}

/// Texte du hero : badge, titre, sous-titre et boutons.
class _HeroText extends StatelessWidget {
  const _HeroText();

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Tout Lomé, livrée chez vous',
          style: AppTypography.displaySmall(color: AppColors.ink),
        ),
        const SizedBox(height: 12),
        const Text(
          'Achetez auprès des boutiques locales et recevez vos colis le jour même. Paiement Mobile Money, carte ou à la livraison.',
          style: TextStyle(
            color: AppColors.textSecondary,
            fontSize: 15,
            height: 1.6,
          ),
        ),
        const SizedBox(height: 22),
        const Wrap(
          spacing: 8,
          runSpacing: 6,
          children: [
            _HeroInfoChip(icon: Icons.phone_android, label: 'T-Money'),
            _HeroInfoChip(icon: Icons.account_balance_wallet, label: 'Flooz'),
            _HeroInfoChip(icon: Icons.credit_card, label: 'Carte bancaire'),
            _HeroInfoChip(
              icon: Icons.payments_outlined,
              label: 'À la livraison',
            ),
          ],
        ),
      ],
    );
  }
}

/// Colonne d'infos projet du hero : zones, suivi, livreurs.
class _HeroSideInfo extends StatelessWidget {
  const _HeroSideInfo();

  static const _items = [
    (
      Icons.location_on_outlined,
      'Toute Lomé livrée',
      'Tokoin, Bè, Adidogomé, Cacavéli, Grand Marché et environs.',
    ),
    (
      Icons.track_changes,
      'Suivi en temps réel',
      'Un code de suivi vous est communiqué dès la commande.',
    ),
    (
      Icons.verified_user_outlined,
      'Livreurs vérifiés',
      'Identité et documents contrôlés avant activation.',
    ),
  ];

  @override
  Widget build(BuildContext context) {
    final cardWidth = MediaQuery.sizeOf(context).width < 720
        ? MediaQuery.sizeOf(context).width - 48
        : 280.0;
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        for (final item in _items)
          Container(
            width: cardWidth,
            margin: const EdgeInsets.only(bottom: 8),
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            decoration: BoxDecoration(
              color: AppColors.white.withValues(alpha: 0.9),
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: AppColors.border),
            ),
            child: Row(
              children: [
                Container(
                  width: 36,
                  height: 36,
                  decoration: BoxDecoration(
                    color: AppColors.cream,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Icon(item.$1, color: AppColors.primary, size: 20),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(item.$2, style: AppTypography.titleLarge()),
                      Text(
                        item.$3,
                        style: const TextStyle(
                          color: AppColors.textSecondary,
                          fontSize: 11.5,
                          height: 1.35,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }
}

class _HeroInfoChip extends StatelessWidget {
  const _HeroInfoChip({required this.icon, required this.label});

  final IconData icon;
  final String label;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 9),
      decoration: BoxDecoration(
        color: AppColors.white.withValues(alpha: 0.85),
        borderRadius: BorderRadius.circular(24),
        border: Border.all(color: AppColors.border),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 20, color: AppColors.primary),
          const SizedBox(width: 7),
          Text(label, style: const TextStyle(fontSize: 13)),
        ],
      ),
    );
  }
}

/// Étape « Comment ça marche » sur la page d'accueil.
class _HowStep extends StatelessWidget {
  const _HowStep(this.index);

  final int index;

  static const _data = [
    ('1', 'Choisissez', 'Parcourez boutiques et catalogue de Lomé.'),
    (
      '2',
      'Payez',
      'Mobile Money, carte ou à la livraison. Argent séquestré jusqu\'à la remise.',
    ),
    ('3', 'Recevez', 'Un livreur vérifié livre votre colis le jour même.'),
  ];

  @override
  Widget build(BuildContext context) {
    final s = _data[index];
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: AppColors.cream,
                  border: Border.all(color: AppColors.primaryLight),
                ),
                alignment: Alignment.center,
                child: Text(
                  s.$1,
                  style: AppTypography.titleLarge(color: AppColors.primary),
                ),
              ),
              const Spacer(),
              Icon(
                switch (index) {
                  0 => Icons.storefront_outlined,
                  1 => Icons.payments_outlined,
                  _ => Icons.two_wheeler_outlined,
                },
                color: AppColors.primaryLight,
                size: 26,
              ),
            ],
          ),
          const SizedBox(height: 14),
          Text(s.$2, style: AppTypography.titleLarge()),
          const SizedBox(height: 6),
          Text(
            s.$3,
            style: const TextStyle(
              color: AppColors.textSecondary,
              height: 1.5,
              fontSize: 13,
            ),
          ),
        ],
      ),
    );
  }
}

/// Présentation de Pléchap.
class AboutPage extends StatelessWidget {
  const AboutPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PublicPage(
      title: 'À propos',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Pléchap, la marketplace de Lomé',
            style: AppTypography.headlineMedium(),
          ),
          const SizedBox(height: 12),
          const Text(
            'Pléchap connecte les commerçants de Lomé à leurs clients et à un réseau de livreurs vérifiés. '
            'Nous facilitons l\'achat local : mode, beauté, cuisine, électronique et fournitures scolaires, '
            'livrés le jour même dans tous les quartiers de la capitale.',
            style: TextStyle(fontSize: 15, height: 1.6),
          ),
          const SizedBox(height: 20),
          Wrap(
            spacing: 12,
            runSpacing: 12,
            children: [
              for (final t in const [
                ('150+', 'Boutiques partenaires'),
                ('12 000+', 'Clients actifs'),
                ('200+', 'Livreurs'),
              ])
                SizedBox(
                  width: MediaQuery.sizeOf(context).width < 720
                      ? (MediaQuery.sizeOf(context).width - 56) / 2
                      : 240,
                  child: PlechapStatTile(value: t.$1, label: t.$2),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

/// Liste des boutiques.
class ShopsListPage extends StatelessWidget {
  const ShopsListPage({super.key, this.query});

  final String? query;

  @override
  Widget build(BuildContext context) {
    final q = _norm(query ?? '');
    final list = q.isEmpty
        ? shops
        : shops
              .where(
                (s) =>
                    _norm(s.name).contains(q) ||
                    _norm(s.quarter).contains(q) ||
                    _norm(s.category).contains(q),
              )
              .toList();
    return PublicPage(
      title: 'Boutiques',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            query == null || query!.isEmpty
                ? 'Découvrir les boutiques'
                : 'Boutiques pour « ${query!} »',
            style: AppTypography.headlineMedium(),
          ),
          const SizedBox(height: 16),
          if (list.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 24),
              child: Text(
                'Aucune boutique ne correspond à cette recherche.',
                style: TextStyle(color: AppColors.textSecondary),
              ),
            )
          else
            for (final s in list)
              Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: PlechapShopCard(
                  name: s.name,
                  meta: '${s.quarter} · ${s.category} · Note ${s.rating}/5',
                  onTap: () => context.go('/shop/${s.id}'),
                ),
              ),
        ],
      ),
    );
  }
}

/// Catalogue public avec filtre catégorie et recherche.
class CatalogPage extends StatelessWidget {
  const CatalogPage({super.key, this.category, this.query});

  final String? category;
  final String? query;

  @override
  Widget build(BuildContext context) {
    final q = _norm(query ?? '');
    final searching = q.isNotEmpty;
    var list = category == null
        ? products
        : products.where((p) => p.category == category).toList();
    if (searching) {
      list = list.where((p) {
        final shop = shopById(p.shopId);
        return _norm(p.name).contains(q) ||
            _norm(p.category).contains(q) ||
            (shop != null &&
                (_norm(shop.name).contains(q) ||
                    _norm(shop.quarter).contains(q)));
      }).toList();
    }
    final shopResults = searching
        ? shops
              .where(
                (s) =>
                    _norm(s.name).contains(q) ||
                    _norm(s.quarter).contains(q) ||
                    _norm(s.category).contains(q),
              )
              .toList()
        : const <Shop>[];
    return PublicPage(
      title: 'Catalogue',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            searching
                ? 'Résultats pour « ${query!} »'
                : (category ?? 'Catalogue'),
            style: AppTypography.headlineMedium(),
          ),
          const SizedBox(height: 14),
          Wrap(
            spacing: 8,
            children: [
              for (final c in categories)
                PlechapChip(
                  label: c,
                  selected: category == c,
                  onTap: () => context.go(
                    '/catalog?cat=${Uri.encodeComponent(c)}'
                    '${searching ? '&q=${Uri.encodeComponent(query!)}' : ''}',
                  ),
                ),
            ],
          ),
          if (shopResults.isNotEmpty) ...[
            const SizedBox(height: 20),
            const PlechapSectionHeader(title: 'Boutiques'),
            for (final s in shopResults)
              Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: PlechapShopCard(
                  name: s.name,
                  meta: '${s.quarter} · ${s.category} · Note ${s.rating}/5',
                  onTap: () => context.go('/shop/${s.id}'),
                ),
              ),
          ],
          const SizedBox(height: 16),
          if (list.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 24),
              child: Text(
                'Aucun produit ne correspond à cette recherche.',
                style: TextStyle(color: AppColors.textSecondary),
              ),
            )
          else
            GridView.count(
              crossAxisCount: gridColumns(context, desktop: 4, mobile: 2),
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              mainAxisSpacing: 14,
              crossAxisSpacing: 14,
              childAspectRatio: 0.75,
              children: [
                for (final p in list)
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

/// Détail produit public.
class ProductPage extends StatelessWidget {
  const ProductPage({super.key, required this.id});

  final String id;

  Product? get _product {
    for (final p in products) {
      if (p.id == id) return p;
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    final p = _product;
    if (p == null) {
      return const PublicPage(
        title: 'Produit',
        child: Center(child: Text('Produit introuvable')),
      );
    }
    final shop = shopById(p.shopId);
    return PublicPage(
      title: p.name,
      child: MediaQuery.sizeOf(context).width < 720
          ? Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const PlechapImagePlaceholder(
                  height: 280,
                  width: double.infinity,
                  icon: Icons.image_outlined,
                ),
                const SizedBox(height: 20),
                _ProductInfo(p: p, shop: shop),
              ],
            )
          : Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  flex: 3,
                  child: const PlechapImagePlaceholder(
                    height: 380,
                    width: double.infinity,
                    icon: Icons.image_outlined,
                  ),
                ),
                const SizedBox(width: 28),
                Expanded(
                  flex: 2,
                  child: _ProductInfo(p: p, shop: shop),
                ),
              ],
            ),
    );
  }
}

/// Détail boutique publique.
class ShopPage extends StatelessWidget {
  const ShopPage({super.key, required this.id});

  final String id;

  Shop? get _shop => shopById(id);

  @override
  Widget build(BuildContext context) {
    final s = _shop;
    if (s == null) {
      return const PublicPage(
        title: 'Boutique',
        child: Center(child: Text('Boutique introuvable')),
      );
    }
    final items = products.where((p) => p.shopId == id).toList();
    return PublicPage(
      title: s.name,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(s.name, style: AppTypography.headlineMedium()),
                    const SizedBox(height: 4),
                    Text(
                      '${s.quarter} · ${s.category} · Note ${s.rating}/5',
                      style: AppTypography.bodyMedium(
                        color: AppColors.textSecondary,
                      ),
                    ),
                  ],
                ),
              ),
              PlechapButton(
                label: 'Suivre',
                expand: false,
                variant: PlechapButtonVariant.outline,
                onPressed: () {},
              ),
            ],
          ),
          const SizedBox(height: 16),
          const PlechapImagePlaceholder(
            height: 200,
            width: double.infinity,
            icon: Icons.storefront_outlined,
            label: 'Photo de la boutique',
          ),
          const SizedBox(height: 20),
          Text('Produits (${items.length})', style: AppTypography.titleLarge()),
          const SizedBox(height: 12),
          GridView.count(
            crossAxisCount: gridColumns(context, desktop: 4, mobile: 2),
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 14,
            crossAxisSpacing: 14,
            childAspectRatio: 0.75,
            children: [
              for (final p in items)
                PlechapProductCard(
                  name: p.name,
                  shopName: s.name,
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

class _ProductInfo extends StatelessWidget {
  const _ProductInfo({required this.p, required this.shop});

  final Product p;
  final Shop? shop;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(p.name, style: AppTypography.headlineMedium()),
        const SizedBox(height: 6),
        GestureDetector(
          onTap: () => context.go('/shop/${p.shopId}'),
          child: Text(
            shop?.name ?? '',
            style: AppTypography.bodyLarge(color: AppColors.primary),
          ),
        ),
        const SizedBox(height: 14),
        Text(
          p.priceLabel,
          style: AppTypography.displaySmall().copyWith(
            color: AppColors.primary,
          ),
        ),
        const SizedBox(height: 8),
        const PlechapBadge(
          'Disponible · Livraison le jour même',
          variant: PlechapBadgeVariant.ok,
        ),
        const SizedBox(height: 20),
        Wrap(
          spacing: 12,
          runSpacing: 8,
          crossAxisAlignment: WrapCrossAlignment.center,
          children: [
            SizedBox(
              width: 110,
              child: PlechapTextField(
                hint: 'Quantité',
                keyboardType: TextInputType.number,
              ),
            ),
            PlechapButton(
              label: 'Ajouter au panier',
              expand: false,
              onPressed: () => context.go('/cart'),
            ),
          ],
        ),
        const SizedBox(height: 12),
        PlechapButton(
          label: 'Acheter maintenant',
          variant: PlechapButtonVariant.dark,
          onPressed: () => context.go('/cart'),
        ),
      ],
    );
  }
}

/// Comment ça marche.
class HowItWorksPage extends StatelessWidget {
  const HowItWorksPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PublicPage(
      title: 'Comment ça marche',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Comment ça marche ?', style: AppTypography.headlineMedium()),
          const SizedBox(height: 20),
          for (final s in const [
            (
              '1',
              'Choisissez vos produits',
              'Parcourez les boutiques et le catalogue de Lomé.',
            ),
            (
              '2',
              'Payez en toute sécurité',
              'Mobile Money, carte bancaire ou à la livraison. Votre argent est séquestré jusqu\'à la remise.',
            ),
            (
              '3',
              'Suivez votre colis',
              'Un livreur vérifié récupère et livre votre commande le jour même.',
            ),
          ])
            Padding(
              padding: const EdgeInsets.only(bottom: 16),
              child: PlechapCard(
                child: Row(
                  children: [
                    CircleAvatar(
                      radius: 22,
                      backgroundColor: AppColors.primary,
                      child: Text(
                        s.$1,
                        style: const TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                    const SizedBox(width: 16),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(s.$2, style: AppTypography.titleLarge()),
                          Text(
                            s.$3,
                            style: const TextStyle(
                              color: AppColors.textSecondary,
                              height: 1.4,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          const SizedBox(height: 12),
          PlechapButton(
            label: 'Créer mon compte',
            onPressed: () => context.go('/register'),
          ),
        ],
      ),
    );
  }
}

/// Service de livraison.
class DeliveryPage extends StatelessWidget {
  const DeliveryPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PublicPage(
      title: 'Livraison',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Notre service de livraison',
            style: AppTypography.headlineMedium(),
          ),
          const SizedBox(height: 16),
          const Text(
            'Livraison le jour même dans tous les quartiers de Lomé : Tokoin, Bè, Adidogomé, Cacavéli, Grand Marché et environs.',
            style: TextStyle(fontSize: 15, height: 1.6),
          ),
          const SizedBox(height: 20),
          Wrap(
            spacing: 12,
            runSpacing: 12,
            children: [
              for (final t in const [
                ('45 min', 'Livraison express'),
                ('1 000', 'FCFA livraison standard'),
                ('100%', 'Livreurs vérifiés'),
              ])
                SizedBox(
                  width: MediaQuery.sizeOf(context).width < 720
                      ? (MediaQuery.sizeOf(context).width - 56) / 2
                      : 240,
                  child: PlechapStatTile(value: t.$1, label: t.$2),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

/// FAQ.
class FaqPage extends StatelessWidget {
  const FaqPage({super.key});

  static const _items = [
    (
      'Comment passer une commande ?',
      'Parcourez le catalogue ou les boutiques, ajoutez au panier et confirmez. Vous pouvez payer par Mobile Money, carte ou à la livraison.',
    ),
    (
      'Quels quartiers sont couverts ?',
      'Toute la ville de Lomé : Tokoin, Bè, Adidogomé, Cacavéli, Grand Marché, Agoè et environs.',
    ),
    (
      'Comment suivre ma livraison ?',
      'Un code de suivi vous est communiqué à la commande. Suivez le colis en temps réel depuis l\'application ou le site.',
    ),
    (
      'Que faire en cas de problème ?',
      'Ouvrez une réclamation depuis votre espace ou contactez le support. Réponse sous 24 h.',
    ),
  ];

  @override
  Widget build(BuildContext context) {
    return PublicPage(
      title: 'FAQ',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Questions fréquentes', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          for (final f in _items)
            Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: PlechapCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(f.$1, style: AppTypography.titleLarge()),
                    const SizedBox(height: 6),
                    Text(
                      f.$2,
                      style: const TextStyle(
                        color: AppColors.textSecondary,
                        height: 1.5,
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

/// Contact.
class ContactPage extends StatelessWidget {
  const ContactPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PublicPage(
      title: 'Contact',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Contactez-nous', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          const PlechapTextField(label: 'Nom', hint: 'Votre nom'),
          const SizedBox(height: 14),
          const PlechapTextField(
            label: 'Email',
            hint: 'vous@exemple.com',
            keyboardType: TextInputType.emailAddress,
          ),
          const SizedBox(height: 14),
          const PlechapTextField(
            label: 'Message',
            hint: 'Votre message...',
            maxLines: 4,
          ),
          const SizedBox(height: 16),
          PlechapButton(label: 'Envoyer', onPressed: () {}),
          const SizedBox(height: 16),
          const PlechapCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                PlechapKeyValueRow(label: 'Email', value: 'contact@plechap.tg'),
                PlechapKeyValueRow(
                  label: 'Téléphone',
                  value: '+228 90 00 00 00',
                ),
                PlechapKeyValueRow(label: 'Adresse', value: 'Lomé, Togo'),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Pages légales (CGU, confidentialité, mentions).
class LegalPage extends StatelessWidget {
  const LegalPage({super.key, required this.slug});

  final String slug;

  static const _titles = {
    'cgu': 'Conditions générales d\'utilisation',
    'privacy': 'Politique de confidentialité',
    'legal': 'Mentions légales',
  };

  @override
  Widget build(BuildContext context) {
    return PublicPage(
      title: _titles[slug] ?? 'Légal',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            _titles[slug] ?? 'Document',
            style: AppTypography.headlineMedium(),
          ),
          const SizedBox(height: 14),
          const Text(
            'Ce document décrit les conditions d\'utilisation de la plateforme Pléchap. '
            'En créant un compte ou en passant commande, vous acceptez ces conditions. '
            'Le contenu complet sera disponible prochainement.',
            style: TextStyle(
              fontSize: 15,
              height: 1.7,
              color: AppColors.textSecondary,
            ),
          ),
        ],
      ),
    );
  }
}

/// Page de téléchargement des applications.
class DownloadPage extends StatelessWidget {
  const DownloadPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PublicPage(
      title: 'Télécharger',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Pléchap dans votre poche',
            style: AppTypography.headlineMedium(),
          ),
          const SizedBox(height: 8),
          const Text(
            'Application client, espace commerçant et application livreur.',
            style: TextStyle(color: AppColors.textSecondary),
          ),
          const SizedBox(height: 20),
          Wrap(
            spacing: 16,
            runSpacing: 12,
            children: [
              SizedBox(
                width: MediaQuery.sizeOf(context).width < 720
                    ? double.infinity
                    : 220,
                child: _StoreCard(
                  title: 'Google Play',
                  subtitle: 'Application client',
                  icon: Icons.shop,
                ),
              ),
              SizedBox(
                width: MediaQuery.sizeOf(context).width < 720
                    ? double.infinity
                    : 220,
                child: _StoreCard(
                  title: 'App Store',
                  subtitle: 'Application client',
                  icon: Icons.apple,
                ),
              ),
              SizedBox(
                width: MediaQuery.sizeOf(context).width < 720
                    ? double.infinity
                    : 220,
                child: _StoreCard(
                  title: 'Web',
                  subtitle: 'Espace client, commerçant, admin',
                  icon: Icons.language,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _StoreCard extends StatelessWidget {
  const _StoreCard({
    required this.title,
    required this.subtitle,
    required this.icon,
  });

  final String title;
  final String subtitle;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return PlechapCard(
      child: Column(
        children: [
          Icon(icon, size: 40, color: AppColors.primary),
          const SizedBox(height: 10),
          Text(title, style: AppTypography.titleLarge()),
          Text(
            subtitle,
            style: AppTypography.labelSmall(color: AppColors.textSecondary),
          ),
        ],
      ),
    );
  }
}

/// Page 404.
class NotFoundPage extends StatelessWidget {
  const NotFoundPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PublicPage(
      title: '404',
      child: Column(
        children: [
          const SizedBox(height: 60),
          const Icon(
            Icons.wrong_location_outlined,
            size: 80,
            color: AppColors.textSecondary,
          ),
          const SizedBox(height: 16),
          Text('Page introuvable', style: AppTypography.headlineMedium()),
          const SizedBox(height: 8),
          const Text(
            'Cette page n\'existe pas ou a été déplacée.',
            style: TextStyle(color: AppColors.textSecondary),
          ),
          const SizedBox(height: 20),
          PlechapButton(
            label: 'Retour à l\'accueil',
            expand: false,
            onPressed: () => context.go('/'),
          ),
        ],
      ),
    );
  }
}
