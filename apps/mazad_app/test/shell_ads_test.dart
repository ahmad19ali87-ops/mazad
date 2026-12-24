import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mazad_app/widgets/shell_ads.dart';

Widget _list(String prefix) => ListView.builder(
      itemCount: 50,
      itemBuilder: (_, i) => SizedBox(height: 60, child: Text('$prefix $i')),
    );

void main() {
  testWidgets('ads scroll away with the page, on the first page and on pushed pages', (tester) async {
    final navKey = GlobalKey<NavigatorState>();
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: ShellAdsScope(
          header: const SizedBox(height: 150, child: Text('ADS')),
          child: Builder(
            builder: (context) => Theme(
              data: ShellAdsTransitions.apply(Theme.of(context)),
              child: Navigator(
                key: navKey,
                onGenerateRoute: (_) => MaterialPageRoute(builder: (_) => _list('home')),
              ),
            ),
          ),
        ),
      ),
    ));

    expect(find.text('ADS'), findsOneWidget);
    await tester.drag(find.text('home 3'), const Offset(0, -500));
    await tester.pumpAndSettle();
    expect(find.text('ADS'), findsNothing);

    navKey.currentState!.push(MaterialPageRoute(builder: (_) => _list('inner')));
    await tester.pumpAndSettle();
    expect(find.text('ADS'), findsOneWidget);
    await tester.drag(find.text('inner 3'), const Offset(0, -500));
    await tester.pumpAndSettle();
    expect(find.text('ADS'), findsNothing);
  });

  testWidgets('featured strip moves by itself', (tester) async {
    late ScrollController controller;
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: SizedBox(
          height: 60,
          child: AutoScrollStrip(
            step: 200,
            builder: (c) {
              controller = c;
              return ListView.builder(
                controller: c,
                scrollDirection: Axis.horizontal,
                itemCount: 20,
                itemBuilder: (_, i) => SizedBox(width: 200, child: Text('vip $i')),
              );
            },
          ),
        ),
      ),
    ));

    expect(controller.offset, 0);
    await tester.pump(const Duration(seconds: 3));
    await tester.pumpAndSettle();
    expect(controller.offset, 200);
  });
}
