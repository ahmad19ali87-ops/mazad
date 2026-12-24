import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/material.dart';

/// محتوى الإعلانات (البنرات + المميزة) المشترك بين كل صفحات التطبيق.
class ShellAdsScope extends InheritedWidget {
  final Widget header;

  const ShellAdsScope({super.key, required this.header, required super.child});

  static Widget headerOf(BuildContext context) =>
      context.dependOnInheritedWidgetOfExactType<ShellAdsScope>()?.header ?? const SizedBox.shrink();

  @override
  bool updateShouldNotify(ShellAdsScope oldWidget) => header != oldWidget.header;
}

/// يضع الإعلانات أعلى الصفحة بحيث تصعد مع التمرير بدل أن تبقى ثابتة.
class ShellAdsPage extends StatelessWidget {
  final Widget child;

  const ShellAdsPage({super.key, required this.child});

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Theme.of(context).scaffoldBackgroundColor,
      child: NestedScrollView(
        headerSliverBuilder: (context, _) => [
          SliverToBoxAdapter(child: Builder(builder: ShellAdsScope.headerOf)),
        ],
        body: child,
      ),
    );
  }
}

/// يلفّ كل صفحة تُفتح بـ MaterialPageRoute بـ [ShellAdsPage] مع إبقاء حركة الانتقال الأصلية.
class ShellAdsTransitions extends PageTransitionsBuilder {
  final PageTransitionsTheme base;

  const ShellAdsTransitions(this.base);

  static ThemeData apply(ThemeData theme) {
    final builder = ShellAdsTransitions(theme.pageTransitionsTheme);
    return theme.copyWith(
      pageTransitionsTheme: PageTransitionsTheme(
        builders: {for (final platform in TargetPlatform.values) platform: builder},
      ),
    );
  }

  @override
  Widget buildTransitions<T>(
    PageRoute<T> route,
    BuildContext context,
    Animation<double> animation,
    Animation<double> secondaryAnimation,
    Widget child,
  ) {
    return base.buildTransitions<T>(route, context, animation, secondaryAnimation, ShellAdsPage(child: child));
  }
}

/// يمرّر الشريط الأفقي تلقائياً كل بضع ثوانٍ، ويتوقف أثناء لمسه.
class AutoScrollStrip extends StatefulWidget {
  final double step;
  final Duration interval;
  final Widget Function(ScrollController controller) builder;

  const AutoScrollStrip({
    super.key,
    required this.step,
    required this.builder,
    this.interval = const Duration(seconds: 3),
  });

  @override
  State<AutoScrollStrip> createState() => _AutoScrollStripState();
}

class _AutoScrollStripState extends State<AutoScrollStrip> {
  final ScrollController _controller = ScrollController();
  Timer? _timer;
  bool _touching = false;
  ModalRoute<dynamic>? _route;

  @override
  void initState() {
    super.initState();
    _startTimer();
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _route = ModalRoute.of(context);
  }

  void _startTimer() {
    _timer?.cancel();
    _timer = Timer.periodic(widget.interval, (_) => _advance());
  }

  void _advance() {
    // لا نحرّك شريط صفحة مخفية خلف صفحة أخرى
    if (!mounted || _touching || !(_route?.isCurrent ?? true) || !_controller.hasClients) return;
    final position = _controller.position;
    if (position.maxScrollExtent <= 0) return;
    final next = position.pixels >= position.maxScrollExtent - 1
        ? 0.0
        : math.min(position.pixels + widget.step, position.maxScrollExtent);
    _controller.animateTo(next, duration: const Duration(milliseconds: 600), curve: Curves.easeInOut);
  }

  void _release() {
    _touching = false;
    _startTimer(); // مهلة كاملة بعد رفع الإصبع
  }

  @override
  void dispose() {
    _timer?.cancel();
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Listener(
      onPointerDown: (_) => _touching = true,
      onPointerUp: (_) => _release(),
      onPointerCancel: (_) => _release(),
      child: widget.builder(_controller),
    );
  }
}
