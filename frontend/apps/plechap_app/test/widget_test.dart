import 'package:flutter_test/flutter_test.dart';
import 'package:plechap_app/main.dart';

void main() {
  testWidgets('App shell smoke test', (WidgetTester tester) async {
    await tester.pumpWidget(const PlechapApp());
    await tester.pumpAndSettle();

    expect(find.textContaining('Pléchap'), findsWidgets);
  });
}
