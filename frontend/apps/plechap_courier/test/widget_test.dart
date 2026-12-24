import 'package:flutter_test/flutter_test.dart';
import 'package:plechap_courier/main.dart';

void main() {
  testWidgets('Courier app shell smoke test', (WidgetTester tester) async {
    await tester.pumpWidget(const PlechapCourierApp());
    await tester.pumpAndSettle();

    expect(find.textContaining('Bienvenue sur Pléchap'), findsWidgets);
  });
}
