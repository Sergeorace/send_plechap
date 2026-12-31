import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import 'home_page.dart';
import 'product_page.dart';
import 'search_page.dart';
import 'tracking_page.dart';

void main() {
  runApp(const ProviderScope(child: PlechapWebApp()));
}

final GoRouter _router = GoRouter(
  initialLocation: '/',
  routes: [
    GoRoute(path: '/', builder: (context, state) => const HomePage()),
    GoRoute(
      path: '/search',
      builder: (context, state) => SearchPage(
        q: state.uri.queryParameters['q'],
        category: state.uri.queryParameters['category'],
        shop: state.uri.queryParameters['shop'],
      ),
    ),
    GoRoute(
      path: '/product/:id',
      builder: (context, state) => ProductPage(
        id: int.parse(state.pathParameters['id']!),
      ),
    ),
    GoRoute(
      path: '/track',
      builder: (context, state) => TrackingPage(
        code: state.uri.queryParameters['code'],
      ),
    ),
  ],
);

class PlechapWebApp extends StatelessWidget {
  const PlechapWebApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp.router(
      title: 'Pléchap',
      theme: AppTheme.light,
      routerConfig: _router,
    );
  }
}