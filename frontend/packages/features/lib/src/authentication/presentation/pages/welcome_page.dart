import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../widgets/auth_scaffold.dart';

/// Écran de bienvenue / choix d'entrée.
class WelcomePage extends StatelessWidget {
  const WelcomePage({super.key});

  @override
  Widget build(BuildContext context) {
    return AuthScaffold(
      title: 'Bienvenue sur Pléchap',
      subtitle: 'La vente locale, livrée en confiance.',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const PlechapDarkCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Achetez local, vendez proche, livrez vite.',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
                ),
                SizedBox(height: 6),
                Text(
                  'Des boutiques de votre quartier, un suivi en direct.',
                  style: TextStyle(
                    fontSize: 13,
                    color: AppColors.textOnDarkMuted,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 28),
          PlechapButton(
            label: 'Se connecter',
            onPressed: () => context.push('/login'),
          ),
          const SizedBox(height: 12),
          PlechapButton(
            label: 'Créer un compte',
            variant: PlechapButtonVariant.outline,
            onPressed: () => context.push('/register'),
          ),
          const SizedBox(height: 20),
          Text(
            'Client, commerçant ou livreur : choisissez votre espace après l\'inscription.',
            style: AppTypography.labelSmall(color: AppColors.textSecondary),
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }
}
