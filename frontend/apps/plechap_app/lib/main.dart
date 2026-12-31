import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import 'catalog_page.dart';
import 'home_page.dart';
import 'login_page.dart';
import 'tracking_page.dart';

void main() {
  runApp(const ProviderScope(child: PlechapApp()));
}

class PlechapApp extends StatelessWidget {
  const PlechapApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Pléchap',
      theme: AppTheme.light,
      home: const HomeShell(),
    );
  }
}

class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;

  @override
  Widget build(BuildContext context) {
    final pages = <Widget>[
      const HomePage(),
      const CatalogPage(),
      const TrackingPage(),
      const LoginPage(),
    ];

    return Scaffold(
      body: IndexedStack(index: _index, children: pages),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (index) => setState(() => _index = index),
        destinations: const [
          NavigationDestination(icon: Icon(Icons.home_outlined), label: 'Accueil'),
          NavigationDestination(icon: Icon(Icons.search_outlined), label: 'Catalogue'),
          NavigationDestination(icon: Icon(Icons.local_shipping_outlined), label: 'Suivi'),
          NavigationDestination(icon: Icon(Icons.person_outline), label: 'Compte'),
        ],
      ),
    );
  }
}