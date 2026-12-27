import '../i18n/l10n.dart';
import '../listing_purpose.dart';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart' as intl;
import 'shimmer_cards.dart';

/// Shared high-craft listing card supporting all 6 ad types (sale, wanted, rent, rent_wanted, job_seek, job_offer)
/// with Shimmer cached thumbnails and contextual price/budget/salary labels.
class MazadListingCard extends StatelessWidget {
  final dynamic item;
  final String Function(String?) resolveUrl;
  final VoidCallback onTap;

  const MazadListingCard({
    super.key,
    required this.item,
    required this.resolveUrl,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    const maroon = Color(0xFF8B1D30);
    const amber = Color(0xFFF59E0B);
    const emerald = Color(0xFF059669);
    const blue = Color(0xFF2563EB);
    const purple = Color(0xFF7C3AED);

    final images = item['images'] as List<dynamic>? ?? [];
    final String imgUrl = (images.isNotEmpty && images[0]['image_path'] != null)
        ? resolveUrl(images[0]['image_path'].toString())
        : 'https://images.unsplash.com/photo-1584438784894-089d6a62b8fa?auto=format&fit=crop&w=400&q=80';

    final String listingType = listingKind(item);
    final bool isNew = item['condition'] == 'new';
    final bool isSold = item['is_sold'] == true;
    final bool isFeatured = item['is_featured'] == true;
    final bool isPinned = item['is_pinned'] == true;
    final String? jobType = item['job_type']?.toString();

    final double price = double.tryParse(item['price']?.toString() ?? '0') ?? 0;
    final String currency = item['currency'] == 'USD' ? '\$' : tr('ل.س');
    final formatter = intl.NumberFormat('#,###');

    Color badgeColor;
    String badgeLabel;
    if (isSold) {
      badgeColor = Colors.black87;
      badgeLabel = doneLabel(item);
    } else if (isFeatured) {
      badgeColor = amber;
      badgeLabel = 'VIP ⭐';
    } else {
      switch (listingType) {
        case 'wanted':
          badgeColor = purple;
          badgeLabel = tr('مطلوب شراء');
          break;
        case 'rent':
          badgeColor = Colors.teal;
          badgeLabel = tr('للإيجار');
          break;
        case 'rent_wanted':
          badgeColor = Colors.indigo;
          badgeLabel = tr('مطلوب إيجار');
          break;
        case 'job_seek':
          badgeColor = const Color(0xFF4F46E5);
          badgeLabel = tr('باحث عن عمل');
          break;
        case 'job_offer':
          badgeColor = Colors.deepOrange;
          badgeLabel = tr('فرصة عمل');
          break;
        case 'lost':
          badgeColor = const Color(0xFFB45309);
          badgeLabel = tr('مفقود');
          break;
        case 'found':
          badgeColor = const Color(0xFF0D9488);
          badgeLabel = tr('معثور عليه');
          break;
        default:
          if (hasCondition(item)) {
            badgeColor = isNew ? emerald : blue;
            badgeLabel = isNew ? tr('جديد') : tr('مستعمل');
          } else {
            badgeColor = blue;
            badgeLabel = tr('للبيع');
          }
      }
    }

    String pricePrefix = '';
    if (listingType == 'job_seek') {
      pricePrefix = tr('الراتب المتوقع: ');
    } else if (listingType == 'job_offer') {
      pricePrefix = tr('الراتب: ');
    } else if (listingType == 'wanted' || listingType == 'rent_wanted') {
      pricePrefix = tr('الميزانية: ');
    } else if (listingType == 'rent') {
      pricePrefix = tr('الإيجار: ');
    }

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: Colors.grey.shade200),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.025),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(10),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Stack(
                children: [
                  MazadCachedImage(
                    imageUrl: imgUrl,
                    width: 96,
                    height: 96,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  // الإعلان المثبت: دبوس في الزاوية دون كلمات
                  if (isPinned)
                    Positioned(
                      top: 4,
                      left: 4,
                      child: Container(
                        padding: const EdgeInsets.all(4),
                        decoration: const BoxDecoration(color: maroon, shape: BoxShape.circle),
                        child: const Icon(Icons.push_pin_rounded, size: 12, color: Colors.white),
                      ),
                    ),
                  Positioned(
                    top: 4,
                    right: 4,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                      decoration: BoxDecoration(
                        color: badgeColor,
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        badgeLabel,
                        style: TextStyle(
                          color: isFeatured && !isSold ? Colors.black87 : Colors.white,
                          fontSize: 9,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (jobType != null && listingType != 'job_seek' && listingType != 'job_offer')
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1.5),
                        margin: const EdgeInsets.only(bottom: 3),
                        decoration: BoxDecoration(
                          color: jobType == 'vacancy' ? Colors.orange.shade100 : Colors.indigo.shade100,
                          borderRadius: BorderRadius.circular(4),
                        ),
                        child: Text(
                          jobType == 'vacancy' ? tr('🏢 فرصة عمل شاغرة') : tr('👨‍💼 باحث عن عمل'),
                          style: TextStyle(
                            fontSize: 9,
                            fontWeight: FontWeight.bold,
                            color: jobType == 'vacancy' ? Colors.orange.shade900 : Colors.indigo.shade900,
                          ),
                        ),
                      ),
                    Text(
                      item['title']?.toString() ?? '',
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13, height: 1.3),
                    ),
                    const SizedBox(height: 4),
                    Row(
                      children: [
                        const Icon(Icons.location_on_rounded, size: 12, color: amber),
                        const SizedBox(width: 2),
                        Expanded(
                          child: Text(
                            '${nameOf(item['governorate']) ?? ''}${item['region'] != null ? ' - ${nameOf(item['region'])}' : ''}',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(fontSize: 11, color: Colors.grey.shade600),
                          ),
                        ),
                        Icon(Icons.visibility_outlined, size: 13, color: Colors.grey.shade600),
                        const SizedBox(width: 2),
                        Text('${item['views_count'] ?? 0}', style: TextStyle(fontSize: 11, color: Colors.grey.shade600)),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Flexible(
                          child: Text(
                            hasPrice(item) ? '$pricePrefix${formatter.format(price)} $currency' : priceText(item),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w900,
                              color: (listingType == 'wanted' || listingType == 'rent_wanted') ? purple : maroon,
                            ),
                          ),
                        ),
                        if (item['is_negotiable'] == true)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1.5),
                            decoration: BoxDecoration(
                              color: emerald.withValues(alpha: 0.12),
                              borderRadius: BorderRadius.circular(4),
                            ),
                            child: Text(
                              tr('قابل للتفاوض'),
                              style: TextStyle(color: emerald, fontSize: 9, fontWeight: FontWeight.bold),
                            ),
                          ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
