import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

/// Compte livreur : profil, documents, notifications, paramètres.
class CourierAccountPage extends StatelessWidget {
  const CourierAccountPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: const PlechapAppHeader(greetingName: 'Yao', roleLabel: 'Livreur'),
      bottomNav: PlechapBottomNav(
        items: const [
          PlechapNavItem(
            icon: Icons.home_outlined,
            label: 'Accueil',
            route: '/home',
          ),
          PlechapNavItem(
            icon: Icons.local_shipping_outlined,
            label: 'Courses',
            route: '/missions',
          ),
          PlechapNavItem(
            icon: Icons.payments_outlined,
            label: 'Gains',
            route: '/earnings',
          ),
          PlechapNavItem(
            icon: Icons.person_outline,
            label: 'Compte',
            route: '/account',
          ),
        ],
        currentIndex: 3,
        onTap: (i) =>
            context.go(['/home', '/missions', '/earnings', '/account'][i]),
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
                        'Yao Agbeko',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      Text(
                        '90 12 34 56 · Motos-taxi TG-4521',
                        style: TextStyle(
                          color: AppColors.textSecondary,
                          fontSize: 13,
                        ),
                      ),
                    ],
                  ),
                ),
                PlechapBadge('Vérifié', variant: PlechapBadgeVariant.ok),
              ],
            ),
          ),
          const SizedBox(height: 14),
          const PlechapSectionHeader(title: 'Mon activité'),
          _MenuList(
            items: const [
              ('Profil livreur', Icons.badge_outlined, '/account/profile'),
              (
                'Documents & justificatifs',
                Icons.folder_outlined,
                '/account/documents',
              ),
              (
                'Statut de validation',
                Icons.verified_outlined,
                '/account/status',
              ),
              (
                'Notifications',
                Icons.notifications_outlined,
                '/account/notifications',
              ),
            ],
          ),
          const SizedBox(height: 14),
          const PlechapSectionHeader(title: 'Paramètres'),
          _MenuList(
            items: const [
              ('Zone de travail', Icons.map_outlined, '/account/zones'),
              ('Préférences de course', Icons.tune, '/account/preferences'),
              ('Support', Icons.support_agent, '/account/support'),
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

/// Profil livreur.
class CourierProfilePage extends StatelessWidget {
  const CourierProfilePage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Profil livreur'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const PlechapCard(
            child: Column(
              children: [
                PlechapKeyValueRow(label: 'Nom complet', value: 'Yao Agbeko'),
                PlechapKeyValueRow(label: 'Téléphone', value: '90 12 34 56'),
                PlechapKeyValueRow(
                  label: 'Zone',
                  value: 'Lomé — Tous quartiers',
                ),
                PlechapKeyValueRow(label: 'Véhicule', value: 'Moto · TG-4521'),
                PlechapKeyValueRow(
                  label: 'Note moyenne',
                  value: '4,8/5 (312 courses)',
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          PlechapButton(
            label: 'Modifier le profil',
            variant: PlechapButtonVariant.outline,
            onPressed: () {},
          ),
        ],
      ),
    );
  }
}

/// Documents & justificatifs.
class CourierDocsPage extends StatelessWidget {
  const CourierDocsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Documents'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        children: [
          for (final d in const [
            ('Pièce d\'identité (CNI)', 'Vérifié', PlechapBadgeVariant.ok),
            ('Permis de conduire', 'Vérifié', PlechapBadgeVariant.ok),
            (
              'Carte grise / assurance',
              'En attente',
              PlechapBadgeVariant.warning,
            ),
            ('Photo du véhicule', 'Manquant', PlechapBadgeVariant.error),
          ])
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: PlechapCard(
                padding: const EdgeInsets.all(12),
                child: Row(
                  children: [
                    const Icon(
                      Icons.description_outlined,
                      color: AppColors.primary,
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            d.$1,
                            style: AppTypography.bodyMedium().copyWith(
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          Text(
                            'PDF · 1,2 Mo',
                            style: AppTypography.labelSmall(
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    PlechapBadge(d.$2, variant: d.$3),
                  ],
                ),
              ),
            ),
          PlechapButton(
            label: 'Ajouter un document',
            variant: PlechapButtonVariant.outline,
            icon: Icons.upload_file,
            onPressed: () {},
          ),
        ],
      ),
    );
  }
}

/// Statut de validation du compte.
class CourierStatusPage extends StatelessWidget {
  const CourierStatusPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Statut du compte'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        children: [
          PlechapCard(
            padding: const EdgeInsets.all(20),
            child: Column(
              children: [
                const Icon(
                  Icons.verified_user,
                  size: 56,
                  color: AppColors.success,
                ),
                const SizedBox(height: 10),
                Text('Compte vérifié', style: AppTypography.headlineMedium()),
                const SizedBox(height: 6),
                const Text(
                  'Votre dossier a été validé. Vous pouvez prendre des courses.',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: AppColors.textSecondary),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          const PlechapCard(
            child: Column(
              children: [
                PlechapKeyValueRow(label: 'Inscription', value: '12 mars 2025'),
                PlechapKeyValueRow(label: 'Validation', value: '14 mars 2025'),
                PlechapKeyValueRow(label: 'Courses réalisées', value: '312'),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Notifications livreur.
class CourierNotificationsPage extends StatelessWidget {
  const CourierNotificationsPage({super.key});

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
          for (final n in const [
            (
              'Nouvelle course',
              'PC-000128 · 1 800 FCFA · 4,5 km',
              'Il y a 2 min',
              true,
            ),
            (
              'Course expirée',
              'Vous n\'avez pas répondu à M-1040.',
              'Il y a 1 h',
              false,
            ),
            (
              'Paiement versé',
              '42 500 FCFA virés sur votre Mobile Money.',
              'Hier',
              false,
            ),
          ])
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

/// Zone de travail.
class CourierZonesPage extends StatelessWidget {
  const CourierZonesPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Zone de travail'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        children: [
          const PlechapImagePlaceholder(
            height: 160,
            width: double.infinity,
            icon: Icons.map_outlined,
            label: 'Quartiers desservis',
          ),
          const SizedBox(height: 12),
          for (final z in const [
            'Tokoin',
            'Bè',
            'Adidogomé',
            'Cacavéli',
            'Grand Marché',
          ])
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: PlechapCard(
                padding: const EdgeInsets.symmetric(
                  horizontal: 14,
                  vertical: 4,
                ),
                child: SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(z),
                  value: true,
                  activeThumbColor: AppColors.primary,
                  onChanged: (_) {},
                ),
              ),
            ),
        ],
      ),
    );
  }
}

/// Préférences de course.
class CourierPreferencesPage extends StatelessWidget {
  const CourierPreferencesPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Préférences de course'),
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
                  title: Text('Courses express'),
                  subtitle: Text('Priorité aux livraisons urgentes'),
                  value: true,
                  activeThumbColor: AppColors.primary,
                  onChanged: null,
                ),
                Divider(height: 1),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('Espèces uniquement'),
                  subtitle: Text('Refuser les courses payées en ligne'),
                  value: false,
                  activeThumbColor: AppColors.primary,
                  onChanged: null,
                ),
                Divider(height: 1),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text('Notifications sonores'),
                  subtitle: Text('Sonnerie pour les nouvelles courses'),
                  value: true,
                  activeThumbColor: AppColors.primary,
                  onChanged: null,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Support livreur.
class CourierSupportPage extends StatelessWidget {
  const CourierSupportPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Support'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const PlechapTextField(hint: 'Décrivez votre problème', maxLines: 4),
          const SizedBox(height: 14),
          PlechapButton(
            label: 'Envoyer au support',
            icon: Icons.send,
            onPressed: () => context.pop(),
          ),
          const SizedBox(height: 14),
          const PlechapSectionHeader(title: 'Aide rapide'),
          const PlechapCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                PlechapKeyValueRow(
                  label: 'Centre d\'aide',
                  value: 'Disponible 7j/7',
                ),
                PlechapKeyValueRow(
                  label: 'WhatsApp support',
                  value: '+228 90 00 00 00',
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
