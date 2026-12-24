import 'package:flutter_test/flutter_test.dart';
import 'package:plechap_web/main.dart';

void main() {
  testWidgets('Web app shell smoke test', (WidgetTester tester) async {
    await tester.pumpWidget(const PlechapWebApp());
    await tester.pumpAndSettle();

    expect(find.text('Pléchap'), findsWidgets);
  });
}
