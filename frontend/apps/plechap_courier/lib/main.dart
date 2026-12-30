import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import 'app/router.dart';

void main() {
  runApp(const PlechapCourierApp());
}

class PlechapCourierApp extends StatelessWidget {
  const PlechapCourierApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp.router(
      title: 'Pléchap Livreur',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light,
      routerConfig: courierRouter,
      locale: const Locale('fr'),
      supportedLocales: const [Locale('fr'), Locale('en')],
      localizationsDelegates: GlobalMaterialLocalizations.delegates,
    );
  }
}
