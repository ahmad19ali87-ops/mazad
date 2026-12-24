import 'i18n/l10n.dart';

/// الغرض من الإعلان يحدد العبارات، وهل لحالة «جديد/مستعمل» معنى.
/// (يطابق App\Models\Listing في الخادم.)
const conditionTypes = ['sale', 'wanted'];
const noConditionCategories = ['services-jobs', 'jobs-employment', 'animals-pets'];

String listingKind(dynamic item) {
  final type = item['listing_type']?.toString() ?? 'sale';
  if (type == 'job_seek' || type == 'job_offer') return type;
  return switch (item['job_type']?.toString()) {
    'seeker' => 'job_seek',
    'vacancy' => 'job_offer',
    _ => type,
  };
}

bool conditionApplies(String kind, String? categorySlug) =>
    conditionTypes.contains(kind) && !noConditionCategories.contains(categorySlug);

bool hasCondition(dynamic item) =>
    conditionApplies(listingKind(item), item['category']?['slug']?.toString());

/// عبارة إغلاق الإعلان بدل «تم البيع» للجميع.
String doneLabel(dynamic item) => switch (listingKind(item)) {
      'wanted' => tr('تم الشراء'),
      'rent' => tr('تم التأجير'),
      'rent_wanted' => tr('تم الاستئجار'),
      'job_seek' => tr('تم الحصول على عمل'),
      'job_offer' => tr('تم التوظيف'),
      _ => tr('تم البيع'),
    };
