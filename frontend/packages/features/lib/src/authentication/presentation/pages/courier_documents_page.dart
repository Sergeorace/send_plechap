import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../widgets/auth_scaffold.dart';

/// Documents justificatifs du livreur (pièce d'identité, permis, assurance).
class CourierDocumentsPage extends StatelessWidget {
  const CourierDocumentsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return AuthScaffold(
      title: 'Documents livreur',
      subtitle: 'Votre dossier sera vérifié par notre équipe avant activation.',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const _DocTile(
            icon: Icons.badge_outlined,
            label: 'Pièce d\'identité',
            hint: 'CNI ou passeport',
          ),
          const SizedBox(height: 12),
          const _DocTile(
            icon: Icons.two_wheeler_outlined,
            label: 'Permis de conduire',
            hint: 'Si applicable',
          ),
          const SizedBox(height: 12),
          const _DocTile(
            icon: Icons.description_outlined,
            label: 'Assurance véhicule',
            hint: 'Optionnel',
          ),
          const SizedBox(height: 24),
          PlechapButton(
            label: 'Envoyer le dossier',
            onPressed: () => context.go('/account-status?status=pending'),
          ),
          const SizedBox(height: 12),
          PlechapButton(
            label: 'Plus tard',
            variant: PlechapButtonVariant.outline,
            onPressed: () => context.go('/account-status?status=pending'),
          ),
        ],
      ),
    );
  }
}

class _DocTile extends StatelessWidget {
  const _DocTile({required this.icon, required this.label, required this.hint});

  final IconData icon;
  final String label;
  final String hint;

  @override
  Widget build(BuildContext context) {
    return PlechapCard(
      padding: const EdgeInsets.all(14),
      child: Row(
        children: [
          Container(
            width: 42,
            height: 42,
            decoration: BoxDecoration(
              color: AppColors.surface,
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(icon, color: AppColors.primary, size: 22),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: AppTypography.bodyMedium().copyWith(
                    fontWeight: FontWeight.w600,
                  ),
                ),
                Text(
                  hint,
                  style: AppTypography.labelSmall(
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
          ),
          PlechapBadge('À fournir', variant: PlechapBadgeVariant.warning),
        ],
      ),
    );
  }
}
