import '../i18n/l10n.dart';
import '../listing_purpose.dart';
import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';
import '../services/resilient_api.dart';

/// 3-Step Interactive Ad Creation Wizard matching the user's dynamic workflow:
/// Step 1: Select Ad Type (بيع، شراء، تأجير، استئجار، بحث عن وظيفة، عرض عمل) -> التالي
/// Step 2: Category & Subcategory -> Tailored Fields (Price / Salary / Budget + Specs) -> التالي
/// Step 3: Upload Photos + Mandatory Disclaimer Agreement -> نشر الإعلان
class CreateListingWizardView extends StatefulWidget {
  final String baseUrl;
  final String? authToken;
  final bool isLoggedIn;
  final Map<String, dynamic>? currentUser;
  final List<dynamic> initialCategories;
  final List<dynamic> initialGovernorates;
  final VoidCallback onSuccess;
  final VoidCallback onCancel;
  final VoidCallback onRequireAuth;

  const CreateListingWizardView({
    super.key,
    required this.baseUrl,
    required this.authToken,
    required this.isLoggedIn,
    required this.currentUser,
    required this.initialCategories,
    required this.initialGovernorates,
    required this.onSuccess,
    required this.onCancel,
    required this.onRequireAuth,
  });

  @override
  State<CreateListingWizardView> createState() => _CreateListingWizardViewState();
}

class _CreateListingWizardViewState extends State<CreateListingWizardView> {
  static const Color maroon = Color(0xFF8B1D30);
  static const Color emerald = Color(0xFF059669);

  int _step = 1; // 1, 2, 3
  bool _isLoading = false;

  // Step 1
  String _listingType = 'sale'; // sale, wanted, rent, rent_wanted, job_seek, job_offer

  // Step 2
  int? _selectedCategoryId;
  int? _selectedSubcategoryId;
  int? _selectedGovernorateId;
  int? _selectedRegionId;
  String _condition = 'used';
  String _currency = 'SYP';
  bool _isNegotiable = true;
  bool _allowComments = true;

  final _titleController = TextEditingController();
  final _priceController = TextEditingController();
  final _descController = TextEditingController();
  final _districtController = TextEditingController();
  final _streetController = TextEditingController();
  final _phoneController = TextEditingController();
  final Map<String, TextEditingController> _dynamicControllers = {};
  final Map<String, String> _dynamicDropdowns = {};

  // Step 3
  final ImagePicker _imagePicker = ImagePicker();
  final List<XFile> _selectedImages = [];
  bool _termsAccepted = false;

  List<dynamic> _categories = [];
  List<dynamic> _governorates = [];
  List<dynamic> _regions = [];

  static List<Map<String, dynamic>> get _adTypeMeta => [
    {
      'value': 'sale',
      'title': tr('بيع'),
      'subtitle': tr('عرض سلعة أو عقار أو سيارة للبيع'),
      'icon': Icons.sell_rounded,
      'color': Color(0xFF059669),
    },
    {
      'value': 'wanted',
      'title': tr('شراء (مطلوب)'),
      'subtitle': tr('أبحث عن سلعة للشراء بميزانية محددة'),
      'icon': Icons.shopping_bag_rounded,
      'color': Color(0xFFD97706),
    },
    {
      'value': 'rent',
      'title': tr('أعرض للإيجار'),
      'subtitle': tr('عندي عقار أو سيارة أو معدات وأريد تأجيرها'),
      'icon': Icons.vpn_key_rounded,
      'color': Color(0xFF2563EB),
    },
    {
      'value': 'rent_wanted',
      'title': tr('أبحث عن إيجار'),
      'subtitle': tr('أريد أن أستأجر شقة أو محلاً أو سيارة'),
      'icon': Icons.home_work_rounded,
      'color': Color(0xFF7C3AED),
    },
    {
      'value': 'job_seek',
      'title': tr('بحث عن وظيفة'),
      'subtitle': tr('سيرة ذاتية وخبرة والراتب المتوقع'),
      'icon': Icons.person_search_rounded,
      'color': Color(0xFF4F46E5),
    },
    {
      'value': 'job_offer',
      'title': tr('عرض عمل (توظيف)'),
      'subtitle': tr('إعلان وظيفة شاغرة والراتب المعروض'),
      'icon': Icons.work_rounded,
      'color': Color(0xFF8B1D30),
    },
    {
      'value': 'lost',
      'title': tr('فقدت شيئاً'),
      'subtitle': tr('أبحث عن غرض ضائع'),
      'icon': Icons.search_rounded,
      'color': Color(0xFFB45309),
    },
    {
      'value': 'found',
      'title': tr('وجدت شيئاً'),
      'subtitle': tr('عثرت على غرض وأبحث عن صاحبه'),
      'icon': Icons.volunteer_activism_rounded,
      'color': Color(0xFF0D9488),
    },
  ];

  bool get _isLostFound => lostFoundTypes.contains(_listingType);

  int? get _lostFoundCategoryId =>
      _categories.where((c) => c['slug'] == lostFoundCategory).map((c) => c['id'] as int).firstOrNull;

  /// لا تظهر «فقدت/وجدت» قبل وجود قسم المفقودات.
  List<Map<String, dynamic>> get _adTypes => _lostFoundCategoryId != null
      ? _adTypeMeta
      : _adTypeMeta.where((t) => !lostFoundTypes.contains(t['value'])).toList();

  void _selectType(String value) {
    setState(() {
      final wasLostFound = _isLostFound;
      _listingType = value;
      if (_isLostFound) {
        if (_selectedCategoryId != _lostFoundCategoryId) _selectedSubcategoryId = null;
        _selectedCategoryId = _lostFoundCategoryId;
      } else if (wasLostFound) {
        _selectedCategoryId = null;
        _selectedSubcategoryId = null;
      }
    });
  }

  @override
  void initState() {
    super.initState();
    _categories = widget.initialCategories;
    _governorates = widget.initialGovernorates;
    if (widget.currentUser?['phone'] != null) {
      _phoneController.text = widget.currentUser!['phone'].toString();
    }
    if (_categories.isEmpty || _governorates.isEmpty) {
      _loadMetadata();
    }
  }

  @override
  void dispose() {
    _titleController.dispose();
    _priceController.dispose();
    _descController.dispose();
    _districtController.dispose();
    _streetController.dispose();
    _phoneController.dispose();
    for (final c in _dynamicControllers.values) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _loadMetadata() async {
    try {
      final catRes = await ResilientApi.getWithRetry(Uri.parse('${widget.baseUrl}/categories'));
      final locRes = await ResilientApi.getWithRetry(Uri.parse('${widget.baseUrl}/locations'));
      if (!mounted) return;
      setState(() {
        if (catRes != null && catRes.statusCode == 200) {
          _categories = jsonDecode(catRes.body)['data'] ?? _categories;
        }
        if (locRes != null && locRes.statusCode == 200) {
          _governorates = jsonDecode(locRes.body)['data'] ?? _governorates;
        }
      });
    } catch (_) {}
  }

  bool get _isJobType => _listingType == 'job_seek' || _listingType == 'job_offer';
  bool get _isBudgetType => _listingType == 'wanted' || _listingType == 'rent_wanted';
  bool get _requireImages => _listingType == 'sale' || _listingType == 'rent';

  String get _priceFieldLabel {
    switch (_listingType) {
      case 'wanted':
        return tr('الميزانية المتوقعة للشراء *');
      case 'rent':
        return tr('قيمة الإيجار المطلوب *');
      case 'rent_wanted':
        return tr('ميزانية الإيجار المتوقعة *');
      case 'job_seek':
        return tr('الراتب المتوقع *');
      case 'job_offer':
        return tr('الراتب المعروض *');
      default:
        return tr('السعر المطلوب *');
    }
  }

  String get _titleFieldLabel {
    switch (_listingType) {
      case 'wanted':
        return tr('ما الذي ترغب بشرائه؟ *');
      case 'rent':
        return tr('عنوان العقار أو السلعة للإيجار *');
      case 'rent_wanted':
        return tr('عنوان طلب الاستئجار *');
      case 'job_seek':
        return tr('المسمى الوظيفي أو التخصص المطلوب *');
      case 'job_offer':
        return tr('المسمى الوظيفي الشاغر *');
      case 'lost':
        return tr('ماذا فقدت؟ *');
      case 'found':
        return tr('ماذا وجدت؟ *');
      default:
        return tr('اسم القطعة أو السلعة المعروضة للبيع *');
    }
  }

  String get _titleHint {
    switch (_listingType) {
      case 'wanted':
        return tr('مثال: مطلوب سيارة كيا أو آيفون 15 نظيف');
      case 'rent':
        return tr('مثال: شقة مفروشة للإيجار في المالكي');
      case 'rent_wanted':
        return tr('مثال: مطلوب شقة عائلية للإيجار السنوي');
      case 'job_seek':
        return tr('مثال: محاسب مالي بخبرة 5 سنوات');
      case 'job_offer':
        return tr('مثال: مطلوب موظف مبيعات لشركة تجارية');
      case 'lost':
        return tr('مثال: فقدت محفظة سوداء في ساحة المحافظة');
      case 'found':
        return tr('مثال: وجدت مفاتيح سيارة قرب الجامعة');
      default:
        return tr('مثال: هيونداي توسان 2023 خالية العلام');
    }
  }

  // حقول القسم الفرعي تحل محل حقول القسم الرئيسي حتى لا تُسأل الأرض عن عدد الغرف
  static const Map<String, List<Map<String, dynamic>>> _subcategoryFields = {
    'apartments-sale': [{'key': 'المساحة (م²)', 'hint': 'مثال: 140 م²'}, {'key': 'عدد الغرف', 'hint': 'مثال: 3 غرف وصالون'}, {'key': 'الطابق', 'hint': 'مثال: الطابق الثاني مع مصعد'}, {'key': 'الفرش والجاهزية', 'options': ['مفروش بالكامل', 'غير مفروش (على العظم/بلاط)', 'إكساء سوبر ديلوكس']}],
    'apartments-rent': [{'key': 'المساحة (م²)', 'hint': 'مثال: 140 م²'}, {'key': 'عدد الغرف', 'hint': 'مثال: 3 غرف وصالون'}, {'key': 'الطابق', 'hint': 'مثال: الطابق الثاني مع مصعد'}, {'key': 'الفرش والجاهزية', 'options': ['مفروش بالكامل', 'غير مفروش (على العظم/بلاط)', 'إكساء سوبر ديلوكس']}],
    'houses-villas': [{'key': 'المساحة (م²)', 'hint': 'مثال: 140 م²'}, {'key': 'عدد الغرف', 'hint': 'مثال: 3 غرف وصالون'}, {'key': 'الطابق', 'hint': 'مثال: الطابق الثاني مع مصعد'}, {'key': 'الفرش والجاهزية', 'options': ['مفروش بالكامل', 'غير مفروش (على العظم/بلاط)', 'إكساء سوبر ديلوكس']}],
    'lands-farms': [{'key': 'المساحة (م²)', 'hint': 'مثال: 500 م² أو 4 دونم'}, {'key': 'نوع الأرض', 'options': ['سكنية', 'زراعية', 'مزرعة', 'تجارية', 'صناعية']}, {'key': 'نوع الملكية', 'options': ['طابو أخضر', 'أسهم', 'حكم محكمة', 'كاتب عدل', 'وكالة', 'غير ذلك']}],
    'commercial-offices': [{'key': 'المساحة (م²)', 'hint': 'مثال: 140 م²'}, {'key': 'الطابق', 'hint': 'مثال: الطابق الثاني مع مصعد'}, {'key': 'الإكساء والجاهزية', 'options': ['جاهز', 'على العظم', 'يحتاج ترميم']}],
    'warehouses': [{'key': 'المساحة (م²)', 'hint': 'مثال: 500 م² أو 4 دونم'}, {'key': 'الخدمات المتوفرة', 'hint': 'مثال: كهرباء، ماء، مدخل شاحنات'}],
    'auto-parts': [{'key': 'القطعة متوافقة مع', 'hint': 'مثال: كيا ريو 2012'}],
    'special-plates': [],
    'motorcycles': [{'key': 'سنة الصنع / الموديل', 'hint': 'مثال: 2022'}, {'key': 'الممشى (كم)', 'hint': 'مثال: 45,000 كم'}, {'key': 'سعة المحرك', 'hint': 'مثال: 150 سي سي'}],
    'boats-marine': [{'key': 'سنة الصنع / الموديل', 'hint': 'مثال: 2022'}, {'key': 'الطول (م)', 'hint': 'مثال: 6 أمتار'}],
    'tvs-screens': [{'key': 'الماركة والموديل', 'hint': 'مثال: Samsung S24 / iPhone 15'}, {'key': 'حجم الشاشة', 'hint': 'مثال: 55 بوصة'}],
    'solar-energy': [{'key': 'الماركة والموديل', 'hint': 'مثال: Samsung S24 / iPhone 15'}, {'key': 'القدرة / السعة', 'hint': 'مثال: لوح 550 واط أو بطارية 200 أمبير'}],
    'home-appliances': [{'key': 'الماركة والموديل', 'hint': 'مثال: Samsung S24 / iPhone 15'}],
    'cameras': [{'key': 'الماركة والموديل', 'hint': 'مثال: Samsung S24 / iPhone 15'}],
    'video-games': [{'key': 'الماركة والموديل', 'hint': 'مثال: Samsung S24 / iPhone 15'}],
  };

  List<Map<String, dynamic>> _getTailoredFields() {
    final List<Map<String, dynamic>> fields = [];

    if (_listingType == 'wanted') {
      fields.add({'key': 'المواصفات المطلوبة', 'hint': 'مثال: موديل حديث أو لون محدد'});
      fields.add({'key': 'طريقة الدفع', 'hint': 'مثال: نقدي فوري عند المعاينة'});
    } else if (_listingType == 'rent') {
      fields.add({
        'key': 'مدة الإيجار',
        'options': ['شهري', 'يومي', 'سنوي', 'موسمي'],
      });
      fields.add({'key': 'التأمين المسترد', 'hint': 'مثال: شهر واحد أو لا يوجد'});
    } else if (_listingType == 'rent_wanted') {
      fields.add({
        'key': 'مدة الإيجار المطلوبة',
        'options': ['شهري', 'يومي', 'سنوي'],
      });
      fields.add({'key': 'عدد الأشخاص / الغرض', 'hint': 'مثال: عائلة، مكتب شركة'});
    } else if (_listingType == 'job_seek') {
      fields.add({
        'key': 'نوع الدوام المطلوب',
        'options': ['دوام كامل', 'دوام جزئي', 'عن بُعد (Remote)', 'عمل حر'],
      });
      fields.add({'key': 'سنوات الخبرة', 'hint': 'مثال: 3 سنوات'});
      fields.add({'key': 'المؤهل العلمي', 'hint': 'مثال: إجازة جامعية / معهد'});
    } else if (_listingType == 'job_offer') {
      fields.add({'key': 'اسم الشركة / الجهة', 'hint': 'مثال: شركة النور للتجارة'});
      fields.add({
        'key': 'نوع الدوام',
        'options': ['دوام كامل', 'دوام جزئي', 'عن بُعد (Remote)', 'ورديات'],
      });
      fields.add({'key': 'سنوات الخبرة المطلوبة', 'hint': 'مثال: سنتان على الأقل'});
      fields.add({'key': 'المؤهل المطلوب', 'hint': 'مثال: شهادة جامعية أو خبرة عملية'});
    } else if (_listingType == 'lost') {
      fields.add({'key': 'مكان الفقدان', 'hint': 'مثال: قرب ساحة المحافظة'});
      fields.add({'key': 'تاريخ الفقدان', 'hint': 'مثال: 20 كانون الأول'});
      fields.add({'key': 'علامات مميزة', 'hint': 'مثال: ميدالية زرقاء'});
    } else if (_listingType == 'found') {
      fields.add({'key': 'مكان العثور', 'hint': 'مثال: قرب ساحة المحافظة'});
      fields.add({'key': 'تاريخ العثور', 'hint': 'مثال: 20 كانون الأول'});
    }

    if (!_isJobType && _selectedCategoryId != null) {
      final cat = _categories.firstWhere((c) => c['id'] == _selectedCategoryId, orElse: () => {});
      final slug = cat['slug']?.toString() ?? '';
      final subs = cat['subcategories'] as List<dynamic>? ?? [];
      final subSlug = subs
          .where((s) => s['id'] == _selectedSubcategoryId)
          .map((s) => s['slug']?.toString())
          .firstOrNull;
      final subFields = _subcategoryFields[subSlug];
      if (subFields != null) {
        fields.addAll(subFields);
      } else if (slug == 'cars-vehicles') {
        fields.add({'key': 'سنة الصنع', 'hint': 'مثال: 2022'});
        fields.add({'key': 'الممشى (كم)', 'hint': 'مثال: 45,000 كم'});
        fields.add({
          'key': 'ناقل الحركة',
          'options': ['أوتوماتيك', 'عادي'],
        });
      } else if (slug == 'real-estate') {
        fields.add({'key': 'المساحة (م²)', 'hint': 'مثال: 140 م²'});
      } else if (slug == 'electronics') {
        fields.add({'key': 'الماركة والموديل', 'hint': 'مثال: Samsung S24 / iPhone 15'});
        fields.add({'key': 'السعة / المواصفات', 'hint': 'مثال: 256GB / 8GB RAM'});
      }
    }

    return fields;
  }

  TextEditingController _ctrlFor(String key) {
    return _dynamicControllers.putIfAbsent(key, () => TextEditingController());
  }

  void _showMsg(String msg, {bool isError = false}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        backgroundColor: isError ? Colors.red.shade700 : emerald,
      ),
    );
  }

  void _onNextFromStep2() {
    if (_selectedCategoryId == null) {
      _showMsg(tr('يرجى اختيار القسم الرئيسي أولاً'), isError: true);
      return;
    }
    if (_titleController.text.trim().length < 5) {
      _showMsg(tr('يرجى كتابة عنوان واضح (5 أحرف على الأقل)'), isError: true);
      return;
    }
    if (!_isLostFound && _priceController.text.trim().isEmpty) {
      _showMsg(tr('يرجى تحديد القيمة المالية (السعر / الراتب / الميزانية)'), isError: true);
      return;
    }
    if (_selectedGovernorateId == null) {
      _showMsg(tr('يرجى اختيار المحافظة السورية'), isError: true);
      return;
    }
    if (_descController.text.trim().length < 15) {
      _showMsg(tr('يرجى كتابة وصف تفصيلي لا يقل عن 15 حرفاً'), isError: true);
      return;
    }
    setState(() => _step = 3);
  }

  Future<void> _submitListing() async {
    if (!widget.isLoggedIn) {
      _showMsg(tr('يرجى تسجيل الدخول أولاً لنشر الإعلان'), isError: true);
      widget.onRequireAuth();
      return;
    }

    if (_requireImages && _selectedImages.isEmpty) {
      _showMsg(tr('يرجى إضافة صورة واحدة على الأقل للإعلان المعروض'), isError: true);
      return;
    }

    if (!_termsAccepted) {
      _showMsg(tr('يجب الموافقة على إقرار مسؤولية المعلن قبل النشر'), isError: true);
      return;
    }

    setState(() => _isLoading = true);
    try {
      final uri = Uri.parse('${widget.baseUrl}/listings');
      final request = http.MultipartRequest('POST', uri);
      request.headers.addAll({
        'Accept': 'application/json',
        if (widget.authToken != null) 'Authorization': 'Bearer ${widget.authToken}',
      });

      request.fields['wizard_submitted'] = '1';
      request.fields['terms_accepted'] = '1';
      request.fields['title'] = _titleController.text.trim();
      request.fields['category_id'] = _selectedCategoryId.toString();
      if (_selectedSubcategoryId != null) {
        request.fields['subcategory_id'] = _selectedSubcategoryId.toString();
      }
      request.fields['listing_type'] = _listingType;
      if (_listingType == 'job_seek') {
        request.fields['job_type'] = 'seeker';
      } else if (_listingType == 'job_offer') {
        request.fields['job_type'] = 'vacancy';
      }
      request.fields['condition'] = _isJobType ? 'used' : _condition;
      request.fields['price'] = _isLostFound ? '0' : _priceController.text.trim();
      request.fields['currency'] = _currency;
      request.fields['is_negotiable'] = !_isLostFound && _isNegotiable ? '1' : '0';
      request.fields['allow_comments'] = _allowComments ? '1' : '0';
      request.fields['description'] = _descController.text.trim();
      request.fields['governorate_id'] = _selectedGovernorateId.toString();

      if (_selectedRegionId != null) {
        request.fields['region_id'] = _selectedRegionId.toString();
      }
      if (_districtController.text.trim().isNotEmpty) {
        request.fields['district_name'] = _districtController.text.trim();
      }
      if (_streetController.text.trim().isNotEmpty) {
        request.fields['street_address'] = _streetController.text.trim();
      }
      if (_phoneController.text.trim().isNotEmpty) {
        request.fields['phone'] = _phoneController.text.trim();
      }

      // Collect tailored dynamic specs
      final Map<String, String> specs = {};
      for (final f in _getTailoredFields()) {
        final key = f['key'].toString();
        if (f['options'] != null) {
          final opts = f['options'] as List<String>;
          final val = _dynamicDropdowns[key] ?? opts.first;
          if (val.isNotEmpty) specs[key] = val;
        } else {
          final val = _ctrlFor(key).text.trim();
          if (val.isNotEmpty) specs[key] = val;
        }
      }
      if (specs.isNotEmpty) {
        request.fields['specs'] = jsonEncode(specs);
      }

      for (int i = 0; i < _selectedImages.length; i++) {
        request.files.add(await http.MultipartFile.fromPath(
          'images[$i]',
          _selectedImages[i].path,
        ));
      }

      final streamed = await request.send().timeout(const Duration(seconds: 25));
      final res = await http.Response.fromStream(streamed);

      if (res.statusCode == 201) {
        _showMsg(tr('تم نشر إعلانك بنجاح وإشعار المتابعين!'));
        widget.onSuccess();
      } else {
        String errMsg = tr('تعذر نشر الإعلان، يرجى التحقق من البيانات');
        try {
          final body = jsonDecode(res.body);
          if (body['errors'] is Map && (body['errors'] as Map).isNotEmpty) {
            final first = (body['errors'] as Map).values.first;
            if (first is List && first.isNotEmpty) errMsg = first.first.toString();
          } else if (body['message'] != null) {
            errMsg = body['message'].toString();
          }
        } catch (_) {}
        _showMsg(errMsg, isError: true);
      }
    } catch (e) {
      _showMsg(tr('الخادم مشغول أو الشبكة بطيئة، يرجى المحاولة بعد لحظات'), isError: true);
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _pickImagesFromGallery() async {
    if (_selectedImages.length >= 10) {
      _showMsg(tr('الحد الأقصى 10 صور'), isError: true);
      return;
    }
    try {
      final picked = await _imagePicker.pickMultiImage(
        imageQuality: 85,
        maxWidth: 1600,
        maxHeight: 1600,
      );
      if (picked.isEmpty) return;
      setState(() {
        for (final file in picked) {
          if (_selectedImages.length < 10 && !_selectedImages.any((e) => e.path == file.path)) {
            _selectedImages.add(file);
          }
        }
      });
    } catch (e) {
      _showMsg(tr('تعذر فتح المعرض: {0}', [e]), isError: true);
    }
  }

  Future<void> _pickImageFromCamera() async {
    if (_selectedImages.length >= 10) {
      _showMsg(tr('الحد الأقصى 10 صور'), isError: true);
      return;
    }
    try {
      final photo = await _imagePicker.pickImage(
        source: ImageSource.camera,
        imageQuality: 85,
        maxWidth: 1600,
        maxHeight: 1600,
      );
      if (photo != null) {
        setState(() => _selectedImages.add(photo));
      }
    } catch (e) {
      _showMsg(tr('تعذر فتح الكاميرا: {0}', [e]), isError: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        // Persistent Inline Sub-header inside shell
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
          decoration: BoxDecoration(
            color: Colors.white,
            border: Border(bottom: BorderSide(color: Colors.grey.shade200)),
          ),
          child: Row(
            children: [
              InkWell(
                onTap: _step > 1 ? () => setState(() => _step--) : widget.onCancel,
                borderRadius: BorderRadius.circular(8),
                child: Container(
                  padding: const EdgeInsets.all(6),
                  decoration: BoxDecoration(
                    color: Colors.grey.shade100,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Icon(Icons.arrow_back_rounded, size: 18, color: maroon),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      tr('إضافة إعلان جديد'),
                      style: TextStyle(fontWeight: FontWeight.w900, fontSize: 14),
                    ),
                    Text(
                      tr('الخطوة {0} من 3: {1}', [_step, _step == 1 ? tr('اختيار نوع الإعلان') : (_step == 2 ? tr('القسم والمواصفات') : tr('الصور والموافقة'))]),
                      style: const TextStyle(fontSize: 10, color: Colors.grey),
                    ),
                  ],
                ),
              ),
              // Progress pills
              Row(
                children: [1, 2, 3].map((s) {
                  final active = _step >= s;
                  return Container(
                    margin: const EdgeInsets.only(right: 4),
                    width: active ? 22 : 10,
                    height: 6,
                    decoration: BoxDecoration(
                      color: active ? maroon : Colors.grey.shade300,
                      borderRadius: BorderRadius.circular(4),
                    ),
                  );
                }).toList(),
              ),
            ],
          ),
        ),

        // Wizard Body
        Expanded(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(16),
            child: _step == 1
                ? _buildStep1()
                : (_step == 2 ? _buildStep2() : _buildStep3()),
          ),
        ),
      ],
    );
  }

  Widget _buildStep1() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(
          tr('اختر نوع الإعلان المناسب لك:'),
          style: TextStyle(fontSize: 15, fontWeight: FontWeight.w900),
        ),
        const SizedBox(height: 4),
        Text(
          tr('سيتم تجهيز الحقول تلقائياً (سعر / ميزانية / راتب) بناءً على اختيارك'),
          style: TextStyle(fontSize: 11, color: Colors.grey),
        ),
        const SizedBox(height: 14),
        GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 2,
            mainAxisSpacing: 10,
            crossAxisSpacing: 10,
            childAspectRatio: 1.25,
          ),
          itemCount: _adTypes.length,
          itemBuilder: (context, idx) {
            final item = _adTypes[idx];
            final val = item['value'] as String;
            final color = item['color'] as Color;
            final selected = _listingType == val;

            return InkWell(
              onTap: () => _selectType(val),
              borderRadius: BorderRadius.circular(16),
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 200),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: selected ? color.withValues(alpha: 0.08) : Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: selected ? color : Colors.grey.shade300,
                    width: selected ? 2 : 1,
                  ),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Container(
                          padding: const EdgeInsets.all(7),
                          decoration: BoxDecoration(
                            color: color.withValues(alpha: 0.14),
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Icon(item['icon'] as IconData, color: color, size: 20),
                        ),
                        if (selected) Icon(Icons.check_circle_rounded, color: color, size: 20),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Text(
                      item['title'] as String,
                      style: TextStyle(
                        fontWeight: FontWeight.w900,
                        fontSize: 13,
                        color: selected ? color : Colors.black87,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      item['subtitle'] as String,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 10, color: Colors.grey, height: 1.25),
                    ),
                  ],
                ),
              ),
            );
          },
        ),
        const SizedBox(height: 20),
        ElevatedButton.icon(
          onPressed: () {
            if (!widget.isLoggedIn) {
              _showMsg(tr('يرجى تسجيل الدخول لإكمال نشر الإعلان'), isError: true);
              widget.onRequireAuth();
              return;
            }
            setState(() => _step = 2);
          },
          icon: Icon(Icons.arrow_forward_rounded),
          label: Text(tr('التالي: اختيار القسم والتفاصيل'), style: TextStyle(fontWeight: FontWeight.bold)),
          style: ElevatedButton.styleFrom(
            backgroundColor: maroon,
            foregroundColor: Colors.white,
            minimumSize: const Size.fromHeight(48),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
          ),
        ),
      ],
    );
  }

  Widget _buildStep2() {
    final selectedCat = _categories.firstWhere((c) => c['id'] == _selectedCategoryId, orElse: () => {});
    final subcategories = selectedCat['subcategories'] as List<dynamic>? ?? [];
    final tailoredFields = _getTailoredFields();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Category
        DropdownButtonFormField<int>(
          initialValue: _selectedCategoryId,
          decoration: InputDecoration(
            labelText: tr('القسم الرئيسي *'),
            filled: true,
            fillColor: Colors.white,
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
          ),
          items: _categories.where((c) => (c['slug'] == lostFoundCategory) == _isLostFound).map<DropdownMenuItem<int>>((c) {
            return DropdownMenuItem<int>(
              value: c['id'],
              child: Text(nameOf(c) ?? ''),
            );
          }).toList(),
          onChanged: (val) {
            setState(() {
              _selectedCategoryId = val;
              _selectedSubcategoryId = null;
            });
          },
        ),
        const SizedBox(height: 12),

        // Subcategory
        if (subcategories.isNotEmpty) ...[
          DropdownButtonFormField<int>(
            initialValue: _selectedSubcategoryId,
            decoration: InputDecoration(
              labelText: tr('القسم الفرعي'),
              filled: true,
              fillColor: Colors.white,
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
            ),
            items: subcategories.map<DropdownMenuItem<int>>((s) {
              return DropdownMenuItem<int>(
                value: s['id'],
                child: Text(nameOf(s) ?? ''),
              );
            }).toList(),
            onChanged: (val) => setState(() => _selectedSubcategoryId = val),
          ),
          const SizedBox(height: 12),
        ],

        // Title
        TextField(
          controller: _titleController,
          decoration: InputDecoration(
            labelText: _titleFieldLabel,
            hintText: _titleHint,
            filled: true,
            fillColor: Colors.white,
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
          ),
        ),
        const SizedBox(height: 12),

        if (_listingType == 'found') ...[
          Container(
            padding: const EdgeInsets.all(12),
            margin: const EdgeInsets.only(bottom: 12),
            decoration: BoxDecoration(color: const Color(0xFFFFFBEB), borderRadius: BorderRadius.circular(12)),
            child: Text(
              tr('للأمان: لا تذكر كل تفاصيل ما وجدته ولا تنشر صور الوثائق. اطلب من صاحبه وصفه ليثبت أنه له.'),
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Colors.brown),
            ),
          ),
        ],

        if (!_isLostFound) ...[
          // Tailored Price / Salary / Budget + Currency
          Row(
            children: [
              Expanded(
                flex: 2,
                child: TextField(
                  controller: _priceController,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(
                    labelText: _priceFieldLabel,
                    filled: true,
                    fillColor: Colors.white,
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: DropdownButtonFormField<String>(
                  initialValue: _currency,
                  decoration: InputDecoration(
                    filled: true,
                    fillColor: Colors.white,
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  items: [
                    DropdownMenuItem(value: 'SYP', child: Text(tr('ل.س'))),
                    DropdownMenuItem(value: 'USD', child: Text('\$')),
                  ],
                  onChanged: (v) {
                    if (v != null) setState(() => _currency = v);
                  },
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),

          // Negotiable Toggle
          SwitchListTile.adaptive(
            contentPadding: EdgeInsets.zero,
            title: Text(
              _isJobType ? tr('الراتب قابل للتفاوض والمناقشة') : (_isBudgetType ? tr('الميزانية مرنة') : tr('السعر قابل للتفاوض')),
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
            ),
            value: _isNegotiable,
            activeTrackColor: emerald,
            onChanged: (v) => setState(() => _isNegotiable = v),
          ),
        ],

        // Condition (sale / wanted only)
        if (conditionApplies(_listingType, selectedCat['slug']?.toString())) ...[
          Text(tr('الحالة *'), style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
          const SizedBox(height: 6),
          Row(
            children: [
              Expanded(
                child: ChoiceChip(
                  label: Center(child: Text(tr('جديد (زيرو)'))),
                  selected: _condition == 'new',
                  selectedColor: emerald,
                  labelStyle: TextStyle(
                    color: _condition == 'new' ? Colors.white : Colors.black87,
                    fontSize: 12,
                  ),
                  onSelected: (_) => setState(() => _condition = 'new'),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: ChoiceChip(
                  label: Center(child: Text(tr('مستعمل'))),
                  selected: _condition == 'used',
                  selectedColor: const Color(0xFF2563EB),
                  labelStyle: TextStyle(
                    color: _condition == 'used' ? Colors.white : Colors.black87,
                    fontSize: 12,
                  ),
                  onSelected: (_) => setState(() => _condition = 'used'),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
        ],

        // Tailored Dynamic Fields
        if (tailoredFields.isNotEmpty) ...[
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: const Color(0xFFFFFBEB),
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: Colors.amber.shade200),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  tr('مواصفات وتفاصيل مخصصة لاختيارك:'),
                  style: TextStyle(fontWeight: FontWeight.w900, fontSize: 12, color: Colors.brown),
                ),
                const SizedBox(height: 10),
                ...tailoredFields.map((f) {
                  final key = f['key'].toString();
                  if (f['options'] != null) {
                    final opts = f['options'] as List<String>;
                    final currentVal = _dynamicDropdowns[key] ?? opts.first;
                    return Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: DropdownButtonFormField<String>(
                        initialValue: currentVal,
                        decoration: InputDecoration(
                          labelText: tr(key),
                          filled: true,
                          fillColor: Colors.white,
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                          contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                        ),
                        items: opts
                            .map((o) => DropdownMenuItem(value: o, child: Text(tr(o), style: const TextStyle(fontSize: 12))))
                            .toList(),
                        onChanged: (v) {
                          if (v != null) setState(() => _dynamicDropdowns[key] = v);
                        },
                      ),
                    );
                  }
                  return Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: TextField(
                      controller: _ctrlFor(key),
                      decoration: InputDecoration(
                        labelText: tr(key),
                        hintText: tr(f['hint']?.toString() ?? ''),
                        filled: true,
                        fillColor: Colors.white,
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                      ),
                    ),
                  );
                }),
              ],
            ),
          ),
          const SizedBox(height: 12),
        ],

        // Governorate
        DropdownButtonFormField<int>(
          initialValue: _selectedGovernorateId,
          decoration: InputDecoration(
            labelText: tr('المحافظة السورية *'),
            filled: true,
            fillColor: Colors.white,
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
          ),
          items: _governorates.map<DropdownMenuItem<int>>((g) {
            return DropdownMenuItem<int>(
              value: g['id'],
              child: Text(nameOf(g) ?? ''),
            );
          }).toList(),
          onChanged: (govId) {
            setState(() {
              _selectedGovernorateId = govId;
              _selectedRegionId = null;
              _regions = [];
              if (govId != null) {
                final gov = _governorates.firstWhere((g) => g['id'] == govId, orElse: () => null);
                if (gov != null && gov['regions'] != null) {
                  _regions = gov['regions'];
                }
              }
            });
          },
        ),
        const SizedBox(height: 12),

        if (_regions.isNotEmpty) ...[
          DropdownButtonFormField<int>(
            initialValue: _selectedRegionId,
            decoration: InputDecoration(
              labelText: tr('المنطقة / المدينة'),
              filled: true,
              fillColor: Colors.white,
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
            ),
            items: _regions.map<DropdownMenuItem<int>>((r) {
              return DropdownMenuItem<int>(
                value: r['id'],
                child: Text(nameOf(r) ?? ''),
              );
            }).toList(),
            onChanged: (v) => setState(() => _selectedRegionId = v),
          ),
          const SizedBox(height: 12),
        ],

        TextField(
          controller: _districtController,
          decoration: InputDecoration(
            labelText: tr('الحي / العنوان المختصر'),
            filled: true,
            fillColor: Colors.white,
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
          ),
        ),
        const SizedBox(height: 12),

        TextField(
          controller: _phoneController,
          keyboardType: TextInputType.phone,
          decoration: InputDecoration(
            labelText: tr('رقم الهاتف للتواصل'),
            prefixIcon: const Icon(Icons.phone_outlined),
            filled: true,
            fillColor: Colors.white,
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
          ),
        ),
        const SizedBox(height: 12),

        TextField(
          controller: _descController,
          maxLines: 4,
          decoration: InputDecoration(
            labelText: tr('الوصف التفصيلي *'),
            hintText: tr('اكتب كافة التفاصيل بوضوح (15 حرفاً على الأقل)...'),
            filled: true,
            fillColor: Colors.white,
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
          ),
        ),
        const SizedBox(height: 20),

        Row(
          children: [
            Expanded(
              child: OutlinedButton(
                onPressed: () => setState(() => _step = 1),
                style: OutlinedButton.styleFrom(
                  minimumSize: const Size.fromHeight(46),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                child: Text(tr('السابق')),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              flex: 2,
              child: ElevatedButton.icon(
                onPressed: _onNextFromStep2,
                icon: Icon(Icons.arrow_forward_rounded),
                label: Text(tr('التالي: الصور والموافقة'), style: TextStyle(fontWeight: FontWeight.bold)),
                style: ElevatedButton.styleFrom(
                  backgroundColor: maroon,
                  foregroundColor: Colors.white,
                  minimumSize: const Size.fromHeight(46),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildStep3() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(
              _requireImages ? tr('صور الإعلان (مطلوب صورة واحدة على الأقل)') : tr('الصور والمرفقات (اختياري)'),
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
            ),
            Text('${_selectedImages.length}/10', style: const TextStyle(fontSize: 12, color: Colors.grey)),
          ],
        ),
        const SizedBox(height: 10),

        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: Colors.grey.shade300),
          ),
          child: Column(
            children: [
              if (_selectedImages.isNotEmpty)
                SizedBox(
                  height: 95,
                  child: ListView.builder(
                    scrollDirection: Axis.horizontal,
                    itemCount: _selectedImages.length,
                    itemBuilder: (context, idx) {
                      return Container(
                        width: 85,
                        margin: const EdgeInsets.only(left: 10),
                        child: Stack(
                          children: [
                            ClipRRect(
                              borderRadius: BorderRadius.circular(10),
                              child: Image.file(
                                File(_selectedImages[idx].path),
                                width: 85,
                                height: 85,
                                fit: BoxFit.cover,
                              ),
                            ),
                            Positioned(
                              top: 2,
                              left: 2,
                              child: InkWell(
                                onTap: () => setState(() => _selectedImages.removeAt(idx)),
                                child: Container(
                                  padding: const EdgeInsets.all(3),
                                  decoration: const BoxDecoration(color: Colors.red, shape: BoxShape.circle),
                                  child: const Icon(Icons.close, color: Colors.white, size: 13),
                                ),
                              ),
                            ),
                          ],
                        ),
                      );
                    },
                  ),
                )
              else
                Padding(
                  padding: EdgeInsets.symmetric(vertical: 14),
                  child: Text(
                    tr('أضف صوراً واضحة لزيادة الثقة ومعدل التواصل على إعلانك'),
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 11, color: Colors.grey),
                  ),
                ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: _pickImagesFromGallery,
                      icon: const Icon(Icons.photo_library_rounded, size: 16),
                      label: Text(tr('من المعرض'), style: TextStyle(fontSize: 12)),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: _pickImageFromCamera,
                      icon: const Icon(Icons.camera_alt_rounded, size: 16),
                      label: Text(tr('التقاط صورة'), style: TextStyle(fontSize: 12)),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),

        const SizedBox(height: 12),

        SwitchListTile.adaptive(
          contentPadding: EdgeInsets.zero,
          title: Text(tr('السماح بالتعليقات والاستفسارات على الإعلان'), style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
          value: _allowComments,
          activeTrackColor: maroon,
          onChanged: (v) => setState(() => _allowComments = v),
        ),

        const SizedBox(height: 10),

        // Mandatory Legal Disclaimer Checkbox
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: const Color(0xFFFFF1F2),
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: const Color(0xFFFECDD3)),
          ),
          child: CheckboxListTile(
            contentPadding: EdgeInsets.zero,
            controlAffinity: ListTileControlAffinity.leading,
            activeColor: maroon,
            value: _termsAccepted,
            onChanged: (v) => setState(() => _termsAccepted = v ?? false),
            title: Text(
              tr('أقر وأتعهد بأنني المعلن/البائع المسؤول عن صحة المعلومات وجودة المعروض، وأن منصة صفقه Safqah وسيط عرض فقط ولا تتحمل أي مسؤولية قانونية أو مالية.'),
              style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.bold, height: 1.45),
            ),
          ),
        ),

        const SizedBox(height: 20),

        Row(
          children: [
            Expanded(
              child: OutlinedButton(
                onPressed: _isLoading ? null : () => setState(() => _step = 2),
                style: OutlinedButton.styleFrom(
                  minimumSize: const Size.fromHeight(48),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                child: Text(tr('السابق')),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              flex: 2,
              child: ElevatedButton.icon(
                onPressed: _isLoading ? null : _submitListing,
                icon: _isLoading
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                      )
                    : const Icon(Icons.check_circle_outline_rounded),
                label: Text(tr('الموافقة ونشر الإعلان'), style: TextStyle(fontWeight: FontWeight.bold)),
                style: ElevatedButton.styleFrom(
                  backgroundColor: emerald,
                  foregroundColor: Colors.white,
                  minimumSize: const Size.fromHeight(48),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ),
          ],
        ),
      ],
    );
  }
}
