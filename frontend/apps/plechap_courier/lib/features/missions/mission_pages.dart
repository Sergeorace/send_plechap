import 'dart:async';

import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../../app/demo_data.dart';

/// Courses disponibles : offres avec compte à rebours,
/// accepter / refuser. Reproduit l'esprit de la maquette livreur.
class MissionsPage extends StatefulWidget {
  const MissionsPage({super.key});

  @override
  State<MissionsPage> createState() => _MissionsPageState();
}

class _MissionsPageState extends State<MissionsPage> {
  final Map<String, int> _remaining = {
    for (final m in demoMissions) m.id: _parse(m.expiresIn),
  };
  Timer? _timer;

  static int _parse(String t) {
    final parts = t.split(':');
    return int.parse(parts[0]) * 60 + int.parse(parts[1]);
  }

  @override
  void initState() {
    super.initState();
    _timer = Timer.periodic(const Duration(seconds: 1), (_) {
      setState(() {
        for (final id in _remaining.keys.toList()) {
          if (_remaining[id]! > 0) _remaining[id] = _remaining[id]! - 1;
        }
      });
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  String _fmt(int s) => '${s ~/ 60}:${(s % 60).toString().padLeft(2, '0')}';

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Courses disponibles'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const PlechapDarkCard(
            child: Row(
              children: [
                Icon(
                  Icons.info_outline,
                  color: AppColors.primaryLight,
                  size: 20,
                ),
                SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'Plafond espèces : 100 000 FCFA. Refusez les courses dépassant votre capacité.',
                    style: TextStyle(color: AppColors.textOnDark, fontSize: 13),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          for (final m in demoMissions)
            Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: PlechapCard(
                padding: const EdgeInsets.all(14),
                onTap: () => context.push('/mission/${m.id}'),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            '${m.shop} · ${m.distanceKm} km',
                            style: AppTypography.bodyMedium().copyWith(
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                        PlechapBadge(
                          _fmt(_remaining[m.id] ?? 0),
                          variant: (_remaining[m.id] ?? 0) < 30
                              ? PlechapBadgeVariant.error
                              : PlechapBadgeVariant.warning,
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    _RouteLine(from: m.pickup, to: m.dropoff),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Course : ${m.feeLabel}',
                                style: AppTypography.bodyMedium().copyWith(
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.primary,
                                ),
                              ),
                              Text(
                                'Espèces : ${m.cashLabel}',
                                style: AppTypography.labelSmall(
                                  color: AppColors.textSecondary,
                                ),
                              ),
                            ],
                          ),
                        ),
                        PlechapButton(
                          label: 'Accepter',
                          expand: false,
                          height: 40,
                          onPressed: () => context.push('/mission/${m.id}'),
                        ),
                        const SizedBox(width: 8),
                        PlechapButton(
                          label: 'Refuser',
                          expand: false,
                          height: 40,
                          variant: PlechapButtonVariant.outline,
                          onPressed: () {},
                        ),
                      ],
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

class _RouteLine extends StatelessWidget {
  const _RouteLine({required this.from, required this.to});

  final String from;
  final String to;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            const Icon(Icons.trip_origin, size: 16, color: AppColors.primary),
            const SizedBox(width: 8),
            Expanded(child: Text(from, style: AppTypography.labelSmall())),
          ],
        ),
        Padding(
          padding: const EdgeInsets.only(left: 7),
          child: Container(width: 2, height: 12, color: AppColors.borderStrong),
        ),
        Row(
          children: [
            const Icon(Icons.location_on, size: 16, color: AppColors.error),
            const SizedBox(width: 8),
            Expanded(child: Text(to, style: AppTypography.labelSmall())),
          ],
        ),
      ],
    );
  }
}

/// Détail d'une course proposée.
class MissionDetailPage extends StatelessWidget {
  const MissionDetailPage({super.key, required this.id});

  final String id;

  DemoMission? get _mission {
    for (final m in demoMissions) {
      if (m.id == id) return m;
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    final m = _mission;
    if (m == null) {
      return const Scaffold(body: Center(child: Text('Course introuvable')));
    }
    final exceedsCap = m.cashAmount > cashFloatCapFcfa;

    return PlechapScreen(
      header: AppBar(
        title: Text('Course ${m.id}'),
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
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Course : ${m.feeLabel}',
                            style: AppTypography.titleLarge().copyWith(
                              color: AppColors.primary,
                            ),
                          ),
                          Text(
                            '${m.distanceKm} km · ${m.type == 'express' ? 'Express' : 'Standard'}',
                            style: AppTypography.labelSmall(
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    PlechapBadge(
                      'Expire dans ${m.expiresIn}',
                      variant: PlechapBadgeVariant.warning,
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                _RouteLine(from: m.pickup, to: m.dropoff),
              ],
            ),
          ),
          const SizedBox(height: 10),
          PlechapCard(
            padding: const EdgeInsets.all(14),
            child: Column(
              children: [
                PlechapKeyValueRow(label: 'Boutique', value: m.shop),
                PlechapKeyValueRow(
                  label: 'Client',
                  value: '${m.client} · à remettre',
                ),
                PlechapKeyValueRow(
                  label: 'Espèces à encaisser',
                  value: m.cashLabel,
                  emphasize: true,
                ),
              ],
            ),
          ),
          if (exceedsCap) ...[
            const SizedBox(height: 10),
            PlechapCard(
              padding: const EdgeInsets.all(14),
              child: Row(
                children: [
                  const Icon(Icons.warning_amber, color: AppColors.warning),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      'Montant supérieur au plafond de 100 000 FCFA — cette course ne peut pas être acceptée.',
                      style: AppTypography.labelSmall(color: AppColors.warning),
                    ),
                  ),
                ],
              ),
            ),
          ],
          const SizedBox(height: 10),
          const PlechapImagePlaceholder(
            height: 160,
            width: double.infinity,
            icon: Icons.map_outlined,
            label: 'Itinéraire estimé',
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: PlechapButton(
                  label: exceedsCap ? 'Plafond dépassé' : 'Accepter la course',
                  height: 52,
                  onPressed: exceedsCap
                      ? null
                      : () => context.push('/mission/${m.id}/active'),
                ),
              ),
              const SizedBox(width: 10),
              PlechapButton(
                label: 'Refuser',
                height: 52,
                variant: PlechapButtonVariant.outline,
                expand: false,
                onPressed: () => context.pop(),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

/// Livraison en cours : étapes récupérer → livrer → preuve.
class ActiveMissionPage extends StatefulWidget {
  const ActiveMissionPage({super.key, required this.id});

  final String id;

  @override
  State<ActiveMissionPage> createState() => _ActiveMissionPageState();
}

class _ActiveMissionPageState extends State<ActiveMissionPage> {
  int _step = 0;

  static const _steps = [
    'Rejoindre la boutique',
    'Récupérer le colis',
    'Livrer au client',
  ];

  @override
  Widget build(BuildContext context) {
    final m = demoMissions.firstWhere(
      (e) => e.id == widget.id,
      orElse: () => demoMissions.first,
    );
    return PlechapScreen(
      header: AppBar(
        title: Text('Course ${m.id}'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const PlechapImagePlaceholder(
            height: 180,
            width: double.infinity,
            icon: Icons.navigation_outlined,
            label: 'Navigation GPS',
          ),
          const SizedBox(height: 12),
          PlechapCard(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                for (var i = 0; i < _steps.length; i++)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: Row(
                      children: [
                        Icon(
                          i < _step
                              ? Icons.check_circle
                              : i == _step
                              ? Icons.radio_button_checked
                              : Icons.radio_button_off,
                          size: 20,
                          color: i <= _step
                              ? AppColors.primary
                              : AppColors.textSecondary,
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            _steps[i],
                            style: AppTypography.bodyMedium().copyWith(
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                const Divider(height: 16),
                _RouteLine(from: m.pickup, to: m.dropoff),
              ],
            ),
          ),
          const SizedBox(height: 12),
          PlechapDarkCard(
            child: Row(
              children: [
                const Icon(
                  Icons.payments_outlined,
                  color: AppColors.primaryLight,
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'Encaisser ${m.cashLabel} à la livraison',
                    style: const TextStyle(
                      color: AppColors.textOnDark,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          if (_step < _steps.length - 1)
            PlechapButton(
              label: _step == 0 ? 'Colis récupéré' : 'Colis livré',
              height: 52,
              onPressed: () => setState(() => _step++),
            )
          else ...[
            const PlechapSectionHeader(title: 'Preuve de livraison'),
            const PlechapImagePlaceholder(
              height: 160,
              width: double.infinity,
              icon: Icons.photo_camera_outlined,
              label: 'Photo / signature',
            ),
            const SizedBox(height: 12),
            PlechapButton(
              label: 'Confirmer la livraison',
              height: 52,
              onPressed: () => context.go('/home'),
            ),
            const SizedBox(height: 10),
            PlechapButton(
              label: 'Signaler un incident',
              variant: PlechapButtonVariant.danger,
              onPressed: () => _showIncidentDialog(context),
            ),
          ],
        ],
      ),
    );
  }

  void _showIncidentDialog(BuildContext context) {
    showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Signaler un incident'),
        content: const Text(
          'Client injoignable, adresse introuvable, colis endommagé…',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: const Text('Annuler'),
          ),
          PlechapButton(
            label: 'Envoyer',
            expand: false,
            onPressed: () => Navigator.of(ctx).pop(),
          ),
        ],
      ),
    );
  }
}
