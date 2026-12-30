import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../../app/demo_data.dart';

/// Gains : solde, stats, historique, retraits, Pass.
class EarningsPage extends StatelessWidget {
  const EarningsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Mes gains'),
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
                  '42 500 FCFA',
                  style: TextStyle(fontSize: 30, fontWeight: FontWeight.w700),
                ),
                SizedBox(height: 4),
                Text(
                  'Versé chaque semaine le vendredi',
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
                child: PlechapStatTile(
                  value: '68 200',
                  label: 'FCFA cette semaine',
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: PlechapStatTile(value: '86', label: 'Courses ce mois'),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: PlechapButton(
                  label: 'Retirer',
                  height: 44,
                  onPressed: () => context.push('/earnings/withdraw'),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: PlechapButton(
                  label: 'Détails',
                  height: 44,
                  variant: PlechapButtonVariant.outline,
                  onPressed: () => context.push('/earnings/history'),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          PlechapButton(
            label: 'Pass livreur — 8% de commission · 1 500 FCFA/mois',
            variant: PlechapButtonVariant.dark,
            icon: Icons.workspace_premium_outlined,
            onPressed: () => context.push('/earnings/pass'),
          ),
        ],
      ),
    );
  }
}

/// Historique des gains.
class EarningsHistoryPage extends StatelessWidget {
  const EarningsHistoryPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Historique des gains'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        children: [
          for (final e in demoEarnings)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: PlechapCard(
                padding: const EdgeInsets.all(12),
                onTap: () => context.push('/earnings/${e.reference}'),
                child: Row(
                  children: [
                    const Icon(Icons.two_wheeler, color: AppColors.primary),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Course ${e.reference} · ${e.client}',
                            style: AppTypography.bodyMedium().copyWith(
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          Text(
                            '${e.date} · ${e.status}',
                            style: AppTypography.labelSmall(
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Text(
                      '+${e.feeLabel}',
                      style: AppTypography.bodyMedium().copyWith(
                        fontWeight: FontWeight.w700,
                        color: AppColors.success,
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

/// Détail d'une course terminée.
class EarningDetailPage extends StatelessWidget {
  const EarningDetailPage({super.key, required this.reference});

  final String reference;

  @override
  Widget build(BuildContext context) {
    final e = demoEarnings.firstWhere(
      (x) => x.reference == reference,
      orElse: () => demoEarnings.first,
    );
    return PlechapScreen(
      header: AppBar(
        title: Text('Course $reference'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          PlechapCard(
            padding: const EdgeInsets.all(16),
            child: Column(
              children: [
                const Icon(
                  Icons.check_circle,
                  size: 48,
                  color: AppColors.success,
                ),
                const SizedBox(height: 8),
                Text(
                  'Livraison terminée',
                  style: AppTypography.headlineMedium(),
                ),
                const SizedBox(height: 10),
                PlechapKeyValueRow(label: 'Course', value: e.reference),
                PlechapKeyValueRow(label: 'Client', value: e.client),
                PlechapKeyValueRow(
                  label: 'Gain livreur',
                  value: e.feeLabel,
                  emphasize: true,
                ),
                PlechapKeyValueRow(label: 'Statut', value: e.status),
                PlechapKeyValueRow(label: 'Date', value: e.date),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Demande de retrait.
class WithdrawPage extends StatelessWidget {
  const WithdrawPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Retirer mes gains'),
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
                  '42 500 FCFA',
                  style: TextStyle(fontSize: 26, fontWeight: FontWeight.w700),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final a in [5000, 10000, 20000, 42500])
                PlechapChip(label: '$a FCFA', selected: false, onTap: () {}),
            ],
          ),
          const SizedBox(height: 14),
          const PlechapTextField(
            label: 'Numéro Mobile Money',
            hint: 'Ex. 90 00 00 00',
            keyboardType: TextInputType.phone,
          ),
          const SizedBox(height: 6),
          const Text(
            'Versement sous 24 h ouvrées',
            style: TextStyle(color: AppColors.textSecondary, fontSize: 12),
          ),
          const SizedBox(height: 16),
          PlechapButton(
            label: 'Demander le retrait',
            onPressed: () => context.pop(),
          ),
        ],
      ),
    );
  }
}

/// Formules Pass livreur.
class PassPage extends StatelessWidget {
  const PassPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Pass livreur'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          PlechapCard(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(
                      Icons.workspace_premium,
                      color: AppColors.primary,
                    ),
                    const SizedBox(width: 10),
                    Text('Pass Mensuel', style: AppTypography.titleLarge()),
                  ],
                ),
                const SizedBox(height: 10),
                const PlechapKeyValueRow(
                  label: 'Commission',
                  value: '8 % par course',
                ),
                const PlechapKeyValueRow(
                  label: 'Prix',
                  value: '1 500 FCFA / mois',
                ),
                const SizedBox(height: 8),
                const Text(
                  'Réduisez vos frais sur chaque livraison. Sans Pass, la commission est de 15 %.',
                  style: TextStyle(
                    color: AppColors.textSecondary,
                    fontSize: 13,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          PlechapButton(
            label: 'Souscrire — 1 500 FCFA',
            onPressed: () => context.pop(),
          ),
        ],
      ),
    );
  }
}
