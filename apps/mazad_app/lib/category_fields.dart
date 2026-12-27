import 'i18n/l10n.dart';

/// حقول القسم كما تديرها الإدارة (يطابق App\Support\CategoryFields في الخادم).
/// حقول وأمثلة القسم الفرعي تحل محل الرئيسي، وما لم يُحدَّد يُورَّث.
class CategoryInfo {
  final Map<String, dynamic>? category;
  final Map<String, dynamic>? sub;
  final List<dynamic> subcategories;

  const CategoryInfo(this.category, this.sub, this.subcategories);

  /// لا تظهر حقول الإعلان قبل اختيار القسم، والفرعي إن وُجدت فروع.
  bool get ready => category != null && (subcategories.isEmpty || sub != null);

  List<Map<String, dynamic>> get fields {
    final list = sub?['fields'] ?? category?['fields'];
    if (list is! List) return [];
    return list.map((f) => Map<String, dynamic>.from(f as Map)).toList();
  }

  bool get hasCondition => (sub?['has_condition'] ?? category?['has_condition']) != false;

  String get titleHint => _text('title_hint');
  String get descHint => _text('desc_hint');

  String _text(String key) {
    final own = sub?[key]?.toString() ?? '';
    return own.isNotEmpty ? own : (category?[key]?.toString() ?? '');
  }
}

Map<String, dynamic>? _byId(List<dynamic> rows, int? id) {
  for (final row in rows) {
    if (row is Map && row['id'] == id) return Map<String, dynamic>.from(row);
  }
  return null;
}

CategoryInfo categoryInfo(List<dynamic> categories, int? categoryId, int? subcategoryId) {
  final category = _byId(categories, categoryId);
  final subs = category?['subcategories'] as List<dynamic>? ?? [];
  return CategoryInfo(category, _byId(subs, subcategoryId), subs);
}

/// اسم الحقل بلغة الواجهة.
String fieldLabel(Map<String, dynamic> field) {
  final english = field['label_en']?.toString() ?? '';
  if (L10n.en && english.isNotEmpty) return english;
  return tr(field['key'].toString());
}

/// الحقول الإلزامية تُفرض على من يعرض شيئاً، لا على من يبحث عنه.
const requiredFieldTypes = ['sale', 'rent'];
