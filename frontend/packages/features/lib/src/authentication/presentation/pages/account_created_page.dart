import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../widgets/auth_scaffold.dart';

/// Confirmation de création de compte.
class AccountCreatedPage extends StatelessWidget {
  const AccountCreatedPage({super.key});

  @override
  Widget build(BuildContext context) {
    return AuthScaffold(
      title: 'Compte créé !',
      subtitle: 'Bienvenue sur Pléchap. Commencez vos achats dès maintenant.',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          PlechapCard(
            child: Column(
              children: [
                const Icon(
                  Icons.check_circle_outline,
                  size: 56,
                  color: AppColors.success,
                ),
                const SizedBox(height: 12),
                Text(
                  'Votre compte est prêt. Vous pouvez explorer le catalogue et passer votre première commande.',
                  style: AppTypography.bodyMedium(),
                  textAlign: TextAlign.center,
                ),
              ],
            ),
          ),
          const SizedBox(height: 24),
          PlechapButton(
            label: 'Explorer Pléchap',
            onPressed: () => context.go('/home'),
          ),
        ],
      ),
    );
  }
}
