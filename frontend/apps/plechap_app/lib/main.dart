import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import 'plechap_home_screen.dart';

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
      home: const PlechapHomeScreen(),
    );
  }
}