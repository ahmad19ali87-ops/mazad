import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';
import 'package:mazad_app/i18n/l10n.dart';
import 'package:mazad_app/main.dart';
import 'package:mazad_app/widgets/shell_ads.dart';

/// يشغّل التطبيق على المحاكي (ببيانات الموقع الحي) ويلتقط صور الشاشات الأساسية.
void main() {
  final binding = IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('screenshots of the main screens', (tester) async {
    // لا نستخدم pumpAndSettle: البنرات والشريط المتحرك لا تتوقف أبداً
    Future<void> wait([int seconds = 4]) async {
      for (var i = 0; i < seconds * 10; i++) {
        await tester.pump(const Duration(milliseconds: 100));
      }
    }

    // تعثّر خطوة لا يمنع بقية الصور
    Future<void> shot(String name, [Future<void> Function()? action]) async {
      try {
        if (action != null) await action();
        await wait();
        await binding.takeScreenshot(name);
      } catch (e) {
        debugPrint('SKIPPED $name: $e');
      }
    }

    Future<void> scroll(double dy) => tester.drag(find.byType(NestedScrollView).last, Offset(0, dy));

    await L10n.load();
    await AppState.init();
    await tester.pumpWidget(const MazadApp());
    await wait(15);

    await shot('01_home');
    await shot('02_home_scrolled', () => scroll(-450));
    await shot('03_more_menu', () async {
      await scroll(900);
      await wait(1);
      await tester.tap(find.byIcon(Icons.more_horiz_rounded));
    });
    await shot('04_listing_page', () async {
      Navigator.of(tester.element(find.byType(MoreMenuSheet))).pop();
      await wait(2);
      // الشريط يتحرك وحده، فنضغط أول بطاقة ظاهرة على الشاشة
      final cards = find.descendant(of: find.byType(AutoScrollStrip), matching: find.byType(InkWell));
      await tester.tap(cards.hitTestable().first);
      await wait(6);
    });
    await shot('05_listing_scrolled', () => scroll(-500));
    await shot('06_login', () async {
      await tester.tap(find.byIcon(Icons.home_filled));
      await wait(2);
      await tester.tap(find.byIcon(Icons.person_outline_rounded));
    });
  });
}
