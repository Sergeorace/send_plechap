import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

/// Coque des espaces Web (client, commerçant, admin) :
/// barre latérale sombre + en-tête + contenu, responsive.
class DashboardShell extends StatelessWidget {
  const DashboardShell({
    super.key,
    required this.title,
    required this.sections,
    required this.currentRoute,
    required this.child,
  });

  final String title;
  final List<PlechapNavSection> sections;
  final String currentRoute;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    final wide = MediaQuery.sizeOf(context).width > 900;
    return Scaffold(
      backgroundColor: AppColors.surface,
      body: Row(
        children: [
          if (wide)
            PlechapSidebar(
              title: title,
              sections: sections,
              currentRoute: currentRoute,
              onNavigate: (route) => context.go(route),
              footer: Padding(
                padding: const EdgeInsets.only(top: 16),
                child: PlechapButton(
                  label: 'Déconnexion',
                  variant: PlechapButtonVariant.outline,
                  height: 40,
                  onPressed: () => context.go('/login'),
                ),
              ),
            ),
          Expanded(
            child: Column(
              children: [
                // En-tête web
                Container(
                  height: 60,
                  color: AppColors.white,
                  padding: const EdgeInsets.symmetric(horizontal: 24),
                  child: Row(
                    children: [
                      if (!wide)
                        IconButton(
                          icon: const Icon(Icons.menu, color: AppColors.ink),
                          onPressed: () => _showDrawer(context),
                        ),
                      Text(
                        _titleFor(currentRoute),
                        style: AppTypography.titleLarge(),
                      ),
                      const Spacer(),
                      IconButton(
                        icon: const Icon(
                          Icons.notifications_outlined,
                          color: AppColors.ink,
                        ),
                        onPressed: () {},
                      ),
                      const SizedBox(width: 8),
                      const CircleAvatar(
                        backgroundColor: AppColors.primary,
                        child: Icon(Icons.person, color: Colors.white),
                      ),
                    ],
                  ),
                ),
                Expanded(
                  child: SingleChildScrollView(
                    padding: const EdgeInsets.all(24),
                    child: Center(
                      child: ConstrainedBox(
                        constraints: const BoxConstraints(maxWidth: 1200),
                        child: child,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  String _titleFor(String route) {
    for (final s in sections) {
      for (final i in s.items) {
        if (i.route == route) return i.label;
      }
    }
    return title;
  }

  void _showDrawer(BuildContext context) {
    showModalBottomSheet<void>(
      context: context,
      builder: (ctx) => PlechapSidebar(
        title: title,
        sections: sections,
        currentRoute: currentRoute,
        onNavigate: (route) {
          Navigator.of(ctx).pop();
          context.go(route);
        },
      ),
    );
  }
}

/// Tableau de bord type : KPI + graphiques + listes.
class DashboardPage extends StatelessWidget {
  const DashboardPage({
    super.key,
    required this.kpis,
    required this.recentTitle,
    required this.rows,
    this.chartLabel,
  });

  final List<(String, String, String)> kpis;
  final String recentTitle;
  final List<(String, String, String)> rows;
  final String? chartLabel;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text('Vue d\'ensemble', style: AppTypography.headlineMedium()),
        const SizedBox(height: 18),
        Wrap(
          spacing: 14,
          runSpacing: 14,
          children: [
            for (final k in kpis)
              SizedBox(
                width: 240,
                child: PlechapCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        k.$1,
                        style: AppTypography.labelSmall(
                          color: AppColors.textSecondary,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(k.$2, style: AppTypography.displaySmall()),
                      const SizedBox(height: 4),
                      Text(
                        k.$3,
                        style: AppTypography.labelSmall(
                          color: AppColors.textSecondary,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            SizedBox(
              width: 480,
              child: PlechapDarkCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      chartLabel ?? 'Activité récente',
                      style: const TextStyle(
                        color: AppColors.textOnDarkMuted,
                        fontSize: 13,
                      ),
                    ),
                    const SizedBox(height: 14),
                    const PlechapImagePlaceholder(
                      height: 140,
                      width: double.infinity,
                      icon: Icons.bar_chart,
                      label: 'Graphique',
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 20),
        PlechapSectionHeader(title: recentTitle),
        PlechapCard(
          padding: EdgeInsets.zero,
          child: Column(
            children: [
              for (var i = 0; i < rows.length; i++) ...[
                if (i > 0) const Divider(height: 1),
                Padding(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 12,
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Text(
                          rows[i].$1,
                          style: AppTypography.bodyMedium().copyWith(
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                      Text(
                        rows[i].$2,
                        style: AppTypography.labelSmall(
                          color: AppColors.textSecondary,
                        ),
                      ),
                      const SizedBox(width: 16),
                      PlechapBadge(
                        rows[i].$3,
                        variant: PlechapBadgeVariant.info,
                      ),
                    ],
                  ),
                ),
              ],
            ],
          ),
        ),
      ],
    );
  }
}

/// Tableau de données générique (utilisateurs, commandes, transactions…).
class DataTablePage extends StatelessWidget {
  const DataTablePage({
    super.key,
    required this.title,
    required this.headers,
    required this.rows,
    this.actions,
  });

  final String title;
  final List<String> headers;
  final List<List<String>> rows;
  final List<Widget>? actions;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Expanded(child: Text(title, style: AppTypography.headlineMedium())),
            ...?actions,
          ],
        ),
        const SizedBox(height: 16),
        PlechapCard(
          padding: EdgeInsets.zero,
          child: SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: DataTable(
              columns: [for (final h in headers) DataColumn(label: Text(h))],
              rows: [
                for (final r in rows)
                  DataRow(cells: [for (final c in r) DataCell(Text(c))]),
              ],
            ),
          ),
        ),
      ],
    );
  }
}
