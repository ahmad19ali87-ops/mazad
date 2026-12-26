import 'package:flutter/material.dart';

/// أيقونة ولون كل قسم حسب الـ slug. مدمجة في التطبيق، فلا تُحمَّل من السيرفر.
class CategoryStyle {
  final IconData icon;
  final Color color;

  const CategoryStyle(this.icon, this.color);

  static const _bySlug = <String, CategoryStyle>{
    'lost-found': CategoryStyle(Icons.manage_search_rounded, Color(0xFF854F0B)),
    'cars-vehicles': CategoryStyle(Icons.directions_car_rounded, Color(0xFF185FA5)),
    'real-estate': CategoryStyle(Icons.home_work_rounded, Color(0xFF0F6E56)),
    'electronics': CategoryStyle(Icons.devices_rounded, Color(0xFF534AB7)),
    'furniture-decor': CategoryStyle(Icons.chair_rounded, Color(0xFF993C1D)),
    'fashion-beauty': CategoryStyle(Icons.checkroom_rounded, Color(0xFF993556)),
    'services-jobs': CategoryStyle(Icons.handyman_rounded, Color(0xFF0C447C)),
    'jobs-employment': CategoryStyle(Icons.work_rounded, Color(0xFF3B6D11)),
    'animals-pets': CategoryStyle(Icons.pets_rounded, Color(0xFF712B13)),
    'industrial-construction': CategoryStyle(Icons.construction_rounded, Color(0xFF5E5E5E)),
  };

  /// الأقسام التي تضيفها الإدارة لاحقاً تأخذ الشكل العام
  static CategoryStyle of(dynamic slug) =>
      _bySlug[slug?.toString()] ?? const CategoryStyle(Icons.category_rounded, Color(0xFF8B1D30));
}
