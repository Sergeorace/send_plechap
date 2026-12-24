import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../widgets/auth_scaffold.dart';

/// Écran de statut de compte : pending (validation), suspended, rejected.
class AccountStatusPage extends StatelessWidget {
  const AccountStatusPage({super.key, this.status = 'pending'});

  final String status;

  @override
  Widget build(BuildContext context) {
    final (icon, title, message, badge) = switch (status) {
      'suspended' => (
        Icons.pause_circle_outline,
        'Compte suspendu',
        'Votre compte a été suspendu. Contactez le support pour plus d\'informations.',
        PlechapBadge('Suspendu', variant: PlechapBadgeVariant.error),
      ),
      'rejected' => (
        Icons.cancel_outlined,
        'Dossier refusé',
        'Votre dossier n\'a pas été retenu. Vous pouvez corriger vos informations et soumettre à nouveau.',
        PlechapBadge('Refusé', variant: PlechapBadgeVariant.error),
      ),
      _ => (
        Icons.hourglass_top_rounded,
        'Compte en attente de validation',
        'Votre dossier est en cours d\'examen par notre équipe. Vous serez notifié dès sa validation.',
        PlechapBadge('En attente', variant: PlechapBadgeVariant.warning),
      ),
    };

    return AuthScaffold(
      title: title,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Center(child: badge),
          const SizedBox(height: 24),
          PlechapCard(
            child: Column(
              children: [
                Icon(icon, size: 56, color: AppColors.primary),
                const SizedBox(height: 16),
                Text(
                  message,
                  style: AppTypography.bodyMedium(),
                  textAlign: TextAlign.center,
                ),
              ],
            ),
          ),
          const SizedBox(height: 24),
          PlechapButton(
            label: 'Contacter le support',
            variant: PlechapButtonVariant.outline,
            onPressed: () => context.push('/support'),
          ),
          const SizedBox(height: 12),
          PlechapButton(
            label: 'Retour à l\'accueil',
            onPressed: () => context.go('/'),
          ),
        ],
      ),
    );
  }
}
