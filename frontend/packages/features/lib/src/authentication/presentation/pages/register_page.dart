import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../widgets/auth_scaffold.dart';

/// Choix du type de compte : client, commerçant, livreur.
class RegisterPage extends StatelessWidget {
  const RegisterPage({super.key});

  @override
  Widget build(BuildContext context) {
    return AuthScaffold(
      title: 'Créer un compte',
      subtitle: 'Choisissez votre espace Pléchap',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _RoleCard(
            icon: Icons.shopping_bag_outlined,
            title: 'Client',
            description:
                'Achetez auprès des boutiques locales et suivez vos colis.',
            onTap: () => context.push('/register/client'),
          ),
          const SizedBox(height: 12),
          _RoleCard(
            icon: Icons.storefront_outlined,
            title: 'Commerçant',
            description: 'Ouvrez votre boutique et gérez vos ventes.',
            onTap: () => context.push('/register/merchant'),
          ),
          const SizedBox(height: 12),
          _RoleCard(
            icon: Icons.delivery_dining_outlined,
            title: 'Livreur',
            description: 'Livrez des colis et gagnez avec Pléchap.',
            onTap: () => context.push('/register/courier'),
          ),
          const SizedBox(height: 20),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Text(
                'Déjà inscrit ?',
                style: AppTypography.bodyMedium(color: AppColors.textSecondary),
              ),
              TextButton(
                onPressed: () => context.push('/login'),
                child: Text(
                  'Se connecter',
                  style: AppTypography.labelLarge(color: AppColors.primary),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _RoleCard extends StatelessWidget {
  const _RoleCard({
    required this.icon,
    required this.title,
    required this.description,
    required this.onTap,
  });

  final IconData icon;
  final String title;
  final String description;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return PlechapCard(
      padding: const EdgeInsets.all(16),
      onTap: onTap,
      child: Row(
        children: [
          Container(
            width: 46,
            height: 46,
            decoration: BoxDecoration(
              color: AppColors.cream,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(icon, color: AppColors.primary, size: 24),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: AppTypography.titleLarge()),
                const SizedBox(height: 2),
                Text(
                  description,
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
