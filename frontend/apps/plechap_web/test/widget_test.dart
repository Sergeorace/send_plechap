import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_web/main.dart';

void main() {
  testWidgets('Web app shell smoke test', (WidgetTester tester) async {
    // L'espace web est conçu pour desktop : on simule une fenêtre large.
    tester.view.physicalSize = const Size(1440, 900);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    await tester.pumpWidget(const PlechapWebApp());
    await tester.pumpAndSettle();

    expect(find.textContaining('Pléchap'), findsWidgets);
  });
}
