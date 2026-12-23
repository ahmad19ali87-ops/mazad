import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'en.dart';

/// App language (Arabic by default). Listen to [code] to rebuild the app.
class L10n {
  static const String _prefKey = 'app_language';
  static final ValueNotifier<String> code = ValueNotifier<String>('ar');

  static bool get en => code.value == 'en';

  static Future<void> load() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      code.value = prefs.getString(_prefKey) == 'en' ? 'en' : 'ar';
    } catch (e) {
      debugPrint('Language load error: $e');
    }
  }

  static Future<void> set(String value) async {
    code.value = value;
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_prefKey, value);
    } catch (e) {
      debugPrint('Language save error: $e');
    }
  }
}

/// Translates an Arabic source text, filling {0}, {1}... with [args]
String tr(String arabic, [List<Object?> args = const []]) {
  var text = L10n.en ? (kEn[arabic] ?? arabic) : arabic;
  if (args.isNotEmpty) {
    text = text.replaceAllMapped(
      RegExp(r'\{(\d+)\}'),
      (m) => '${args[int.parse(m.group(1)!)]}',
    );
  }
  return text;
}

/// Name of a category / location row in the current language
String? nameOf(dynamic row) {
  if (row == null) return null;
  final english = row['name_en']?.toString() ?? '';
  if (L10n.en && english.isNotEmpty) return english;
  return row['name_ar']?.toString();
}

/// Server messages are Arabic only, so in English the local fallback is used
String? serverText(dynamic message) => L10n.en ? null : message?.toString();
