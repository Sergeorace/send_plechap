import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

void main() {
  runApp(const ProviderScope(child: PlechapCourierApp()));
}

final GoRouter _router = GoRouter(
  initialLocation: '/',
  routes: [GoRoute(path: '/', builder: (context, state) => const HomePage())],
);

class PlechapCourierApp extends StatelessWidget {
  const PlechapCourierApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp.router(
      title: 'Pléchap Livreur',
      theme: AppTheme.light,
      routerConfig: _router,
    );
  }
}

class HomePage extends StatelessWidget {
  const HomePage({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Pléchap Livreur')),
      body: const Center(child: Text('Application Pléchap — coursier')),
    );
  }
}
