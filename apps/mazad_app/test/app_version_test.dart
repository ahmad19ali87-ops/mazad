import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:mazad_app/main.dart';

void main() {
  test('الرقم المعروض داخل التطبيق يطابق رقم النسخة في pubspec.yaml', () {
    final line = File('pubspec.yaml').readAsLinesSync().firstWhere((l) => l.startsWith('version:'));
    expect(AppConfig.appVersion, line.split(':')[1].trim());
  });
}
