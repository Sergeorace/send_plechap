import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

/// Tableau de bord livreur : disponibilité, gains du jour,
/// missions en cours, proposition Pass.
class CourierDashboardPage extends StatefulWidget {
  const CourierDashboardPage({super.key});

  @override
  State<CourierDashboardPage> createState() => _CourierDashboardPageState();
}

class _CourierDashboardPageState extends State<CourierDashboardPage> {
  bool _available = true;
  bool _paused = false;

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
        currentIndex: 0,
        onTap: (i) =>
            context.go(['/home', '/missions', '/earnings', '/account'][i]),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Disponibilité
          PlechapCard(
            padding: const EdgeInsets.all(14),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        _available && !_paused
                            ? 'Vous êtes disponible'
                            : 'Vous êtes en pause',
                        style: AppTypography.bodyMedium().copyWith(
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      Text(
                        _available && !_paused
                            ? 'Les nouvelles courses vous seront proposées'
                            : 'Aucune course ne vous sera proposée',
                        style: AppTypography.labelSmall(
                          color: AppColors.textSecondary,
                        ),
                      ),
                    ],
                  ),
                ),
                Switch(
                  value: _available && !_paused,
                  activeThumbColor: AppColors.primary,
                  onChanged: (v) => setState(() {
                    _available = v;
                    _paused = false;
                  }),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: PlechapStatTile(
                  value: '4 300 FCFA',
                  label: 'Gagné aujourd’hui',
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: PlechapStatTile(
                  value: '7',
                  label: 'Courses aujourd’hui',
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: PlechapStatTile(value: '4,8', label: 'Note moyenne'),
              ),
            ],
          ),
          const SizedBox(height: 12),
          const PlechapSectionHeader(title: 'Course en cours'),
          PlechapCard(
            padding: const EdgeInsets.all(14),
            onTap: () => context.push('/mission/active'),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(
                      Icons.local_shipping_outlined,
                      color: AppColors.primary,
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        'PC-000127 · Kossi Mode → Afi',
                        style: AppTypography.bodyMedium().copyWith(
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                    PlechapBadge('En cours', variant: PlechapBadgeVariant.info),
                  ],
                ),
                const SizedBox(height: 8),
                const PlechapImagePlaceholder(
                  height: 120,
                  width: double.infinity,
                  icon: Icons.map_outlined,
                  label: 'Itinéraire GPS',
                ),
                const SizedBox(height: 8),
                Text(
                  'Colis récupéré · 13 500 FCFA à encaisser',
                  style: AppTypography.labelSmall(
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          PlechapButton(
            label: 'Voir les courses disponibles',
            icon: Icons.radar,
            onPressed: () => context.push('/missions'),
          ),
          const SizedBox(height: 10),
          PlechapButton(
            label: 'Pass livreur — 1 500 FCFA/mois',
            variant: PlechapButtonVariant.dark,
            icon: Icons.workspace_premium_outlined,
            onPressed: () {},
          ),
        ],
      ),
    );
  }
}
