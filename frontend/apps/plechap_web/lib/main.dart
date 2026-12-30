import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import 'app/router.dart';

void main() {
  runApp(const PlechapWebApp());
}

class PlechapWebApp extends StatelessWidget {
  const PlechapWebApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp.router(
      title: 'Pléchap — Marketplace & livraison à Lomé',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light,
      routerConfig: webRouter,
      locale: const Locale('fr'),
      supportedLocales: const [Locale('fr'), Locale('en')],
      localizationsDelegates: GlobalMaterialLocalizations.delegates,
    );
  }
}
