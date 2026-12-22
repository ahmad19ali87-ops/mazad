import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'dart:ui' show PlatformDispatcher;
import 'package:app_links/app_links.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:google_sign_in/google_sign_in.dart';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart' as intl;
import 'package:url_launcher/url_launcher.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:share_plus/share_plus.dart';
import 'services/resilient_api.dart';
import 'widgets/shimmer_cards.dart';
import 'widgets/listing_card.dart';
import 'widgets/create_listing_wizard.dart';
import 'widgets/privacy_and_notifications.dart';
import 'widgets/support_tickets.dart';
import 'widgets/moderation.dart';

void main() {
  runZonedGuarded(() async {
    WidgetsFlutterBinding.ensureInitialized();

    // Prevent UI render exceptions from crashing the entire app
    FlutterError.onError = (FlutterErrorDetails details) {
      FlutterError.presentError(details);
      debugPrint('FlutterError caught safely: ${details.exception}');
    };
    PlatformDispatcher.instance.onError = (error, stack) {
      debugPrint('Async Platform error caught safely: $error');
      return true;
    };
    ErrorWidget.builder = (FlutterErrorDetails details) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(Icons.sync_problem_rounded, size: 42, color: Color(0xFF8B1D30)),
              SizedBox(height: 8),
              Text(
                'حدث عارض بسيط في العرض، يرجى السحب للتحديث',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold),
              ),
            ],
          ),
        ),
      );
    };

    await AppState.init();
    runApp(const MazadApp());
  }, (error, stack) {
    debugPrint('Zone error caught safely: $error');
  });
}

// ---------------------------------------------------------
// Theme & Constants
// ---------------------------------------------------------
class AppColors {
  static const Color maroon = Color(0xFF8B1D30); // Primary brand color
  static const Color maroonDark = Color(0xFF5E0F1C);
  static const Color amber = Color(0xFFF59E0B);
  static const Color emerald = Color(0xFF059669);
  static const Color blue = Color(0xFF2563EB);
  static const Color purple = Color(0xFF7C3AED);
  static const Color background = Color(0xFFF8FAFC);
  static const Color slateBg = Color(0xFFF8FAFC);
  static const Color surface = Colors.white;
}

class AppConfig {
  static String siteName = 'صفقه Safqah';
  static String heroSubtitle = 'السوق السوري المفتوح لبيع وشراء كافة السلع والسيارات والعقارات والوظائف';
  static String developerName = 'أحمد محسن العلي';
  static String developerUrl = 'https://ahmadinsights.online';
  static const String localAppVersion = '1.2.0+3';
  static String appVersion = localAppVersion;
  static String termsOfUseText =
      'تعليمات وشروط استخدام منصة صفقه Safqah:\n\n'
      '1. يُمنع منعاً باتاً نشر أي إعلانات مخالفة للقوانين، أو سلع مسروقة أو وهمية، أو محتوى مسيء.\n'
      '2. يقر المعلن عند نشر أي إعلان (بيع، شراء، تأجير، استئجار، أو عمل) بأنه المسؤول الوحيد عن دقة وصحة البيانات والصور والأسعار المدرجة، وأن المنصة لا تتحمل أي مسؤولية قانونية أو مالية عن التعاملات.\n'
      '3. يجب وضع الإعلان في القسم المناسب وتحديد نوع الإعلان بدقة وتوضيح الحالة.\n'
      '4. المعاينة الفعلية قبل الدفع هي الضمان الأساسي لحماية المشتري والبائع.';
  static String privacyPolicyText =
      'مرحباً بكم في منصة صفقه Safqah. نحن نولي أهمية قصوى لحماية خصوصيتكم وأمن بياناتكم الشخصية والمالية:\n\n'
      '1. البيانات التي نقوم بجمعها:\n'
      '• معلومات الحساب الأساسية مثل الاسم الكامل، البريد الإلكتروني، رقم الهاتف، والمحافظة لتسهيل التواصل المباشر.\n'
      '• تفاصيل الإعلانات والصور والمواصفات التي تنشرها طوعاً في المنصة.\n'
      '• بيانات الأمان الأساسية لحماية حسابك وضمان استقرار الخدمة تحت الضغط العالي.\n\n'
      '2. كيفية استخدام وحماية البيانات:\n'
      '• لا نقوم ببيع أو تأجير أو مشاركة بياناتك الشخصية مع أي طرف ثالث نهائياً.\n'
      '• تُشفر كلمات المرور والاتصالات وفق أحدث بروتوكولات الأمان HTTPS.\n'
      '• يُستخدم البريد الرسمي (info@ahmadinsights.online) لإرسال رموز التفعيل السداسية واستعادة كلمات المرور والتنبيهات.\n\n'
      '3. الإشعارات والتواصل:\n'
      '• يتيح التطبيق وصول الإشعارات الفورية بالتحديثات والمتابعات حتى عند إغلاق التطبيق.\n\n'
      '4. إخلاء المسؤولية والملكية الفكرية:\n'
      '• منصة صفقه Safqah وسيط عرض إلكتروني فقط، ويتحمل المعلن أو البائع المسؤولية الكاملة عن المعروض.\n\n'
      '5. حقوقك والتواصل:\n'
      '• للاستفسار أو طلب حذف البيانات: info@ahmadinsights.online';

  // الخادم الحي المباشر لمنصة صفقه Safqah
  static const String liveHost = 'https://mazad.ahmadinsights.online';
  static const bool useLocalHost = false;
  static const String googleClientId =
      '467934742059-tume7aasai0pco63di846e3fcca054sg.apps.googleusercontent.com';

  static String get host {
    if (useLocalHost) {
      if (Platform.isAndroid) {
        return 'http://10.0.2.2:8000';
      }
      return 'http://127.0.0.1:8000';
    }
    return liveHost;
  }

  static String get baseUrl => '$host/api';

  static String resolveUrl(String? path) {
    if (path == null || path.isEmpty) {
      return 'https://images.unsplash.com/photo-1584438784894-089d6a62b8fa?auto=format&fit=crop&w=400&q=80';
    }
    if (path.startsWith('http')) return path;
    final cleanPath = path.startsWith('/') ? path.substring(1) : path;
    return '$host/storage/$cleanPath';
  }
}

// ---------------------------------------------------------
// Root App with RTL & Arabic Localizations
// ---------------------------------------------------------
class MazadApp extends StatefulWidget {
  const MazadApp({super.key});

  @override
  State<MazadApp> createState() => _MazadAppState();
}

class _MazadAppState extends State<MazadApp> {
  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: AppConfig.siteName,
      debugShowCheckedModeBanner: false,
      locale: const Locale('ar', 'SY'),
      supportedLocales: const [
        Locale('ar', 'SY'),
        Locale('en', 'US'),
      ],
      localizationsDelegates: const [
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      theme: ThemeData(
        fontFamily: 'Cairo',
        useMaterial3: true,
        scaffoldBackgroundColor: AppColors.background,
        colorScheme: ColorScheme.fromSeed(
          seedColor: AppColors.maroon,
          primary: AppColors.maroon,
          secondary: AppColors.amber,
        ),
        appBarTheme: AppBarTheme(
          backgroundColor: AppColors.maroon,
          foregroundColor: Colors.white,
          elevation: 0,
          centerTitle: false,
        ),
      ),
      home: const MainHomeScreen(),
    );
  }
}

// ---------------------------------------------------------
// Session & Auth State Manager (Persistent Session)
// ---------------------------------------------------------
class AppState {
  static String? token;
  static Map<String, dynamic>? user;
  static final Set<int> followedSellers = {};

  static bool get isLoggedIn => token != null;

  static Map<String, String> get authHeaders => {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
      };

  // Load persistent token and user data on app startup
  static Future<void> init() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      token = prefs.getString('auth_token');
      final userStr = prefs.getString('auth_user');
      if (userStr != null && userStr.isNotEmpty) {
        user = jsonDecode(userStr);
      }
    } catch (e) {
      debugPrint('Error loading persistent session: $e');
    }
  }

  // Persist session across app restarts
  static Future<void> saveSession(String newToken, Map<String, dynamic> newUser) async {
    token = newToken;
    user = newUser;
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString('auth_token', newToken);
      await prefs.setString('auth_user', jsonEncode(newUser));
    } catch (e) {
      debugPrint('Error saving persistent session: $e');
    }
  }

  static bool _googleInitialized = false;

  static Future<void> ensureGoogleInitialized() async {
    if (_googleInitialized) return;
    await GoogleSignIn.instance.initialize(
      serverClientId: AppConfig.googleClientId,
    );
    _googleInitialized = true;
  }

  // Real Google Sign-in API call (verifies id_token / access_token on backend)
  static Future<bool> googleLogin({
    String? idToken,
    String? accessToken,
    String? email,
    String? name,
    String? googleId,
    String? avatarUrl,
  }) async {
    try {
      final res = await http.post(
        Uri.parse('${AppConfig.baseUrl}/auth/google'),
        headers: {'Accept': 'application/json', 'Content-Type': 'application/json'},
        body: jsonEncode({
          'id_token': ?idToken,
          'access_token': ?accessToken,
          'email': ?email,
          'name': ?name,
          'google_id': ?googleId,
          'avatar_url': ?avatarUrl,
        }),
      );
      //اضافة جديدة لتجربة تسجيل الدخول عبر جوجل
       debugPrint('Google Login Status: ${res.statusCode}');
debugPrint('Google Login Body: ${res.body}');
//انتهت التجربة
      if (res.statusCode == 200 || res.statusCode == 201) {
        final data = jsonDecode(res.body);
        await saveSession(data['token'], data['user']);
        return true;
      }
    } catch (e) {
      debugPrint('Google login error: $e');
    }
    return false;
  }

  static Future<bool> loginWithToken(String sanctumToken) async {
    try {
      final res = await http.get(
        Uri.parse('${AppConfig.baseUrl}/user'),
        headers: {
          'Accept': 'application/json',
          'Authorization': 'Bearer $sanctumToken',
        },
      );
      if (res.statusCode == 200) {
        final data = jsonDecode(res.body);
        if (data['user'] != null) {
          await saveSession(sanctumToken, data['user']);
          return true;
        }
      }
    } catch (e) {
      debugPrint('Token login error: $e');
    }
    return false;
  }

  static Future<void> logout() async {
    try {
      if (token != null) {
        await http.post(
          Uri.parse('${AppConfig.baseUrl}/logout'),
          headers: authHeaders,
        );
      }
    } catch (_) {}
    try {
      if (_googleInitialized) {
        await GoogleSignIn.instance.signOut();
      }
    } catch (_) {}
    token = null;
    user = null;
    followedSellers.clear();
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.remove('auth_token');
      await prefs.remove('auth_user');
    } catch (_) {}
  }
}

// ---------------------------------------------------------
// Banner Item Model & 5-Second Auto-Slide Carousel
// ---------------------------------------------------------
class BannerItem {
  final int id;
  final String title;
  final String? subtitle;
  final String? badgeText;
  final String imageUrl;
  final String linkType; // 'listing', 'external', 'none'
  final int? listingId;
  final String? externalUrl;

  BannerItem({
    required this.id,
    required this.title,
    this.subtitle,
    this.badgeText,
    required this.imageUrl,
    required this.linkType,
    this.listingId,
    this.externalUrl,
  });

  factory BannerItem.fromJson(Map<String, dynamic> json) {
    return BannerItem(
      id: json['id'] ?? 0,
      title: json['title'] ?? '',
      subtitle: json['subtitle'],
      badgeText: json['badge_text'] ?? 'إعلان ممول ⭐',
      imageUrl: AppConfig.resolveUrl(json['image_path']),
      linkType: json['link_type'] ?? 'none',
      listingId: json['listing_id'] is int ? json['listing_id'] : int.tryParse(json['listing_id']?.toString() ?? ''),
      externalUrl: json['external_url'],
    );
  }
}

class BannerCarousel extends StatefulWidget {
  final List<BannerItem> banners;
  final void Function(int listingId)? onListingTap;

  const BannerCarousel({
    super.key,
    required this.banners,
    this.onListingTap,
  });

  @override
  State<BannerCarousel> createState() => _BannerCarouselState();
}

class _BannerCarouselState extends State<BannerCarousel> {
  late final PageController _pageController;
  int _currentIndex = 0;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _pageController = PageController();
    _startTimer();
  }

  void _startTimer() {
    _timer?.cancel();
    if (widget.banners.length > 1) {
      _timer = Timer.periodic(const Duration(seconds: 5), (_) {
        if (!mounted || widget.banners.length <= 1) return;
        final next = (_currentIndex + 1) % widget.banners.length;
        if (_pageController.hasClients) {
          _pageController.animateToPage(
            next,
            duration: const Duration(milliseconds: 650),
            curve: Curves.easeInOutCubic,
          );
        }
      });
    }
  }

  @override
  void didUpdateWidget(covariant BannerCarousel oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.banners.length != widget.banners.length) {
      _startTimer();
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    _pageController.dispose();
    super.dispose();
  }

  Future<void> _onBannerTap(BannerItem banner) async {
    if (banner.linkType == 'listing' && banner.listingId != null) {
      if (widget.onListingTap != null) {
        widget.onListingTap!(banner.listingId!);
      } else {
        Navigator.push(
          context,
          MaterialPageRoute(
            builder: (_) => ListingDetailScreen(listingId: banner.listingId!),
          ),
        );
      }
    } else if (banner.linkType == 'external' && banner.externalUrl != null && banner.externalUrl!.isNotEmpty) {
      final urlStr = banner.externalUrl!.trim();
      final uri = Uri.tryParse(urlStr);
      if (uri != null) {
        try {
          final launched = await launchUrl(uri, mode: LaunchMode.externalApplication);
          if (!launched) {
            await launchUrl(uri, mode: LaunchMode.platformDefault);
          }
        } catch (e) {
          debugPrint('Error launching banner URL ($urlStr): $e');
        }
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    if (widget.banners.isEmpty) return const SizedBox.shrink();

    return Padding(
      padding: const EdgeInsets.fromLTRB(12, 8, 12, 4),
      child: SizedBox(
        height: 128,
        child: ClipRRect(
          borderRadius: BorderRadius.circular(18),
          child: Stack(
            children: [
              PageView.builder(
                controller: _pageController,
                itemCount: widget.banners.length,
                onPageChanged: (i) => setState(() => _currentIndex = i),
                itemBuilder: (context, index) {
                  final b = widget.banners[index];
                  return GestureDetector(
                    onTap: () => _onBannerTap(b),
                    child: Stack(
                      fit: StackFit.expand,
                      children: [
                        MazadCachedImage(
                          imageUrl: b.imageUrl,
                          fit: BoxFit.cover,
                          errorWidget: Container(
                            color: AppColors.maroonDark,
                            child: const Icon(Icons.campaign_rounded, color: Colors.white, size: 42),
                          ),
                        ),
                        Container(
                          decoration: BoxDecoration(
                            gradient: LinearGradient(
                              begin: Alignment.topCenter,
                              end: Alignment.bottomCenter,
                              colors: [
                                Colors.transparent,
                                Colors.black.withValues(alpha: 0.85),
                              ],
                            ),
                          ),
                        ),
                        Positioned(
                          bottom: 12,
                          right: 14,
                          left: 14,
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              if (b.badgeText != null && b.badgeText!.isNotEmpty)
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                  margin: const EdgeInsets.only(bottom: 4),
                                  decoration: BoxDecoration(
                                    color: AppColors.amber,
                                    borderRadius: BorderRadius.circular(8),
                                  ),
                                  child: Text(
                                    b.badgeText!,
                                    style: const TextStyle(
                                      color: Colors.black87,
                                      fontSize: 10,
                                      fontWeight: FontWeight.bold,
                                    ),
                                  ),
                                ),
                              Text(
                                b.title,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.w900,
                                  fontSize: 15,
                                ),
                              ),
                              if (b.subtitle != null && b.subtitle!.isNotEmpty)
                                Text(
                                  b.subtitle!,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    color: Colors.white70,
                                    fontSize: 11,
                                  ),
                                ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  );
                },
              ),
              if (widget.banners.length > 1)
                Positioned(
                  bottom: 8,
                  left: 0,
                  right: 0,
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: List.generate(
                      widget.banners.length,
                      (i) => AnimatedContainer(
                        duration: const Duration(milliseconds: 300),
                        margin: const EdgeInsets.symmetric(horizontal: 2.5),
                        width: _currentIndex == i ? 18 : 6,
                        height: 6,
                        decoration: BoxDecoration(
                          color: _currentIndex == i ? AppColors.amber : Colors.white.withValues(alpha: 0.5),
                          borderRadius: BorderRadius.circular(3),
                        ),
                      ),
                    ),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

// ---------------------------------------------------------
// Reusable Inline Sub-Header (keeps outer Persistent AppBar, Banner & BottomBar fixed!)
// ---------------------------------------------------------
class ShellSubHeader extends StatelessWidget {
  final String title;
  final String? subtitle;
  final VoidCallback? onBack;
  final List<Widget> actions;

  const ShellSubHeader({
    super.key,
    required this.title,
    this.subtitle,
    this.onBack,
    this.actions = const [],
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: Colors.white,
        border: Border(bottom: BorderSide(color: Colors.grey.shade200)),
      ),
      child: Row(
        children: [
          InkWell(
            onTap: onBack ?? () => Navigator.of(context).maybePop(),
            borderRadius: BorderRadius.circular(10),
            child: Container(
              padding: const EdgeInsets.all(6),
              decoration: BoxDecoration(
                color: Colors.grey.shade100,
                borderRadius: BorderRadius.circular(10),
              ),
              child: const Icon(Icons.arrow_forward_rounded, size: 18, color: AppColors.maroon),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 13.5),
                ),
                if (subtitle != null && subtitle!.isNotEmpty)
                  Text(
                    subtitle!,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 10, color: Colors.grey),
                  ),
              ],
            ),
          ),
          ...actions,
        ],
      ),
    );
  }
}

// ---------------------------------------------------------
// Persistent Root Shell & Home (3-Column Category Cards Only + Shimmer + Nested Navigator)
// ---------------------------------------------------------
class MainHomeScreen extends StatefulWidget {
  const MainHomeScreen({super.key});

  @override
  State<MainHomeScreen> createState() => _MainHomeScreenState();
}

class _MainHomeScreenState extends State<MainHomeScreen> with WidgetsBindingObserver {
  // استقبال روابط الإعلانات من واتساب والمتصفح
  StreamSubscription<Uri>? _listingDeepLinkSub;

  int _currentBottomNavIndex = 0;
  List<dynamic> _categories = [];
  List<dynamic> _governorates = [];
  List<dynamic> _featuredListings = [];
  List<BannerItem> _banners = [];
  bool _isLoading = true;
  bool _hasConnectionWarning = false;

  final GlobalKey<ScaffoldState> _scaffoldKey = GlobalKey<ScaffoldState>();
  final GlobalKey<NavigatorState> _innerNavKey = GlobalKey<NavigatorState>();
  final FocusNode _searchFocusNode = FocusNode();
  final TextEditingController _searchController = TextEditingController();

  @override
void initState() {
  super.initState();

  WidgetsBinding.instance.addObserver(this);

  // تشغيل الإشعارات وجلب بيانات التطبيق
  _initNotificationsAndData();

  // استقبال روابط الإعلانات
  _listingDeepLinkSub = AppLinks().uriLinkStream.listen(
    (Uri uri) {
      debugPrint('Received deep link: $uri');

     if (
  // روابط التطبيق الداخلية
  (uri.scheme == 'mazad' && uri.host == 'listing') ||

  // روابط الإعلانات من الموقع وواتساب
  (uri.scheme == 'https' &&
   uri.host == 'mazad.ahmadinsights.online' &&
   uri.pathSegments.length == 2 &&
   uri.pathSegments.first == 'listings')
) {
  WidgetsBinding.instance.addPostFrameCallback((_) {
    if (!mounted) return;

    _handleListingDeepLink(uri);
  });
}
    },
    onError: (Object error) {
      debugPrint('Listing deep link error: $error');
    },
  );
}

  Future<void> _initNotificationsAndData() async {
    await AppNotificationService.init(onNotificationTap: _openNotifications);
    AppNotificationService.startPolling(
      baseUrl: AppConfig.baseUrl,
      tokenGetter: () => AppState.token,
    );
    await _fetchInitialData();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      AppNotificationService.checkFeedNow(
        baseUrl: AppConfig.baseUrl,
        token: AppState.token,
      );
    }
  }

 @override
void dispose() {
  // إلغاء استقبال روابط الإعلانات عند إغلاق الشاشة
  _listingDeepLinkSub?.cancel();

  // إزالة مراقبة حالة التطبيق
  WidgetsBinding.instance.removeObserver(this);

  // إيقاف تحديث الإشعارات
  AppNotificationService.stopPolling();

  // تحرير موارد البحث
  _searchFocusNode.dispose();
  _searchController.dispose();

  super.dispose();
}

  void _applySettingsMap(Map<String, dynamic> sData) {
    if (sData['site_name'] != null && sData['site_name'].toString().trim().isNotEmpty) {
      AppConfig.siteName = sData['site_name'].toString();
    }
    if (sData['hero_subtitle'] != null && sData['hero_subtitle'].toString().trim().isNotEmpty) {
      AppConfig.heroSubtitle = sData['hero_subtitle'].toString();
    }
    if (sData['privacy_policy_text'] != null && sData['privacy_policy_text'].toString().trim().isNotEmpty) {
      AppConfig.privacyPolicyText = sData['privacy_policy_text'].toString();
    }
    if (sData['terms_of_use_text'] != null && sData['terms_of_use_text'].toString().trim().isNotEmpty) {
      AppConfig.termsOfUseText = sData['terms_of_use_text'].toString();
    }
    if (sData['developer_name'] != null && sData['developer_name'].toString().trim().isNotEmpty) {
      AppConfig.developerName = sData['developer_name'].toString();
    }
    if (sData['developer_url'] != null && sData['developer_url'].toString().trim().isNotEmpty) {
      AppConfig.developerUrl = sData['developer_url'].toString();
    }
    if (sData['mobile_app_version'] != null && sData['mobile_app_version'].toString().trim().isNotEmpty) {
      AppConfig.appVersion = sData['mobile_app_version'].toString().trim();
    }
  }

  Future<void> _fetchInitialData() async {
    // 1. Hydrate from local cache first so UI never hangs or goes blank under hosting load
    final cachedCats = await ResilientApi.readCache('categories');
    final cachedBanners = await ResilientApi.readCache('banners');
    final cachedLocs = await ResilientApi.readCache('locations');
    final cachedSettings = await ResilientApi.readCache('settings');
    final cachedFeatured = await ResilientApi.readCache('featured_listings');

    if (mounted) {
      setState(() {
        if (cachedSettings is Map<String, dynamic>) {
          _applySettingsMap(cachedSettings);
        }
        if (cachedCats is List && cachedCats.isNotEmpty) {
          _categories = cachedCats;
        }
        if (cachedBanners is List && cachedBanners.isNotEmpty) {
          _banners = cachedBanners.map((e) => BannerItem.fromJson(Map<String, dynamic>.from(e))).toList();
        }
        if (cachedLocs is List && cachedLocs.isNotEmpty) {
          _governorates = cachedLocs;
        }
        if (cachedFeatured is List && cachedFeatured.isNotEmpty) {
          _featuredListings = cachedFeatured;
        }
        // Keep shimmer visible only when there are no cached categories yet
        _isLoading = _categories.isEmpty;
        _hasConnectionWarning = false;
      });
    }

    // 2. Refresh all endpoints concurrently with timeouts & automatic retries
    bool anyFailure = false;
    try {
      final results = await Future.wait([
        ResilientApi.getWithRetry(Uri.parse('${AppConfig.baseUrl}/settings')),
        ResilientApi.getWithRetry(Uri.parse('${AppConfig.baseUrl}/banners')),
        ResilientApi.getWithRetry(Uri.parse('${AppConfig.baseUrl}/categories')),
        ResilientApi.getWithRetry(Uri.parse('${AppConfig.baseUrl}/locations')),
        ResilientApi.getWithRetry(Uri.parse('${AppConfig.baseUrl}/listings?featured=1&per_page=10'), headers: AppState.authHeaders),
      ]);

      final setRes = results[0];
      if (setRes != null && setRes.statusCode == 200) {
        final decodedSet = jsonDecode(setRes.body);
        final rawSet = decodedSet is Map ? decodedSet['data'] : null;
        if (rawSet is Map) {
          final sData = Map<String, dynamic>.from(rawSet);
          _applySettingsMap(sData);
          await ResilientApi.saveCache('settings', sData);
        }
      }

      final banRes = results[1];
      if (banRes != null && banRes.statusCode == 200) {
        final bData = jsonDecode(banRes.body)['data'] as List<dynamic>? ?? [];
        _banners = bData.map((e) => BannerItem.fromJson(Map<String, dynamic>.from(e))).toList();
        await ResilientApi.saveCache('banners', bData);
      }

      final catRes = results[2];
      if (catRes != null && catRes.statusCode == 200) {
        final cData = jsonDecode(catRes.body)['data'] as List<dynamic>? ?? [];
        _categories = cData;
        await ResilientApi.saveCache('categories', cData);
      } else {
        anyFailure = true;
      }

      final locRes = results[3];
      if (locRes != null && locRes.statusCode == 200) {
        final lData = jsonDecode(locRes.body)['data'] as List<dynamic>? ?? [];
        _governorates = lData;
        await ResilientApi.saveCache('locations', lData);
      }

      final featRes = results[4];
      if (featRes != null && featRes.statusCode == 200) {
        final fData = jsonDecode(featRes.body)['data'] as List<dynamic>? ?? [];
        _featuredListings = fData;
        await ResilientApi.saveCache('featured_listings', fData);
      }
    } catch (e) {
      debugPrint('Resilient initial fetch error: $e');
      anyFailure = true;
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _hasConnectionWarning = anyFailure && _categories.isEmpty;
        });
      }
    }
  }

  void _pushInner(Widget page) {
    _innerNavKey.currentState?.push(
      MaterialPageRoute(builder: (_) => page),
    );
  }

  void _popToHome() {
    setState(() => _currentBottomNavIndex = 0);
    _innerNavKey.currentState?.popUntil((route) => route.isFirst);
  }

  void _openCategory(Map<String, dynamic> cat, {int? initialSubId}) {
    _pushInner(
      CategoryDetailScreen(
        category: cat,
        allCategories: _categories,
        initialSubcategoryId: initialSubId,
      ),
    );
  }

// فتح تفاصيل الإعلان
void _openListingDetail(int listingId) {
  _pushInner(ListingDetailScreen(listingId: listingId));
}

// فتح شاشة البحث
void _openSearchScreen([String initialQuery = '']) {
  _pushInner(
    SearchResultsScreen(
      initialQuery: initialQuery,
      governorates: _governorates,
    ),
  );
}

// فتح الإعلان من رابط المشاركة
Future<void> _handleListingDeepLink(Uri uri) async {
  if (!mounted) return;

  String? listingReference;

  // استقبال روابط التطبيق الداخلية
  if (uri.scheme == 'mazad' && uri.host == 'listing') {
    if (uri.pathSegments.length == 1) {
      listingReference = uri.pathSegments.first;
    }
  }

  // استقبال روابط الإعلانات من الموقع
  if (uri.scheme == 'https' &&
      uri.host == 'mazad.ahmadinsights.online' &&
      uri.pathSegments.length == 2 &&
      uri.pathSegments.first == 'listings') {
    listingReference = uri.pathSegments.last;
  }

  if (listingReference == null || listingReference.isEmpty) {
    return;
  }

  // إذا كان الرابط يحتوي على رقم الإعلان
  final numericId = int.tryParse(listingReference);

  if (numericId != null && numericId > 0) {
    if (mounted) _openListingDetail(numericId);
    return;
  }

  // تحويل slug إلى رقم الإعلان باستخدام API
  try {
    final apiUri = Uri.parse(
      '${AppConfig.baseUrl}/listings/resolve/'
      '${Uri.encodeComponent(listingReference)}',
    );

    final response = await http.get(
      apiUri,
      headers: {'Accept': 'application/json'},
    );

    if (response.statusCode != 200) {
      debugPrint('Listing resolve failed: ${response.statusCode}');
      return;
    }

    final decoded = jsonDecode(response.body);

    if (decoded is! Map || decoded['success'] != true) return;

    final data = decoded['data'];

    if (data is! Map) return;

    final id = int.tryParse(data['id'].toString());

    if (id == null || id <= 0) return;

    if (!mounted) return;

    debugPrint('Resolved listing slug to ID: $id');

    _openListingDetail(id);
  } catch (e) {
    debugPrint('Listing deep link error: $e');
  }
}
  void _openCreateWizard() {
    _pushInner(
      CreateListingScreen(
        categories: _categories,
        governorates: _governorates,
        onCreated: _popToHome,
        onRequireAuth: _showAuthDialog,
      ),
    );
  }

  void _openNotifications() {
    _pushInner(
      NotificationsView(
        baseUrl: AppConfig.baseUrl,
        authToken: AppState.token,
        onBack: () => _innerNavKey.currentState?.maybePop(),
        onOpenTicket: (ticketId) => _pushInner(
          SupportTicketScreen(api: _supportApi(), ticketId: ticketId),
        ),
      ),
    );
  }

  SupportApi _supportApi() => SupportApi(baseUrl: AppConfig.baseUrl, headers: AppState.authHeaders);

  void _openSupport() {
    if (!AppState.isLoggedIn) {
      _showAuthDialog();
      return;
    }
    _pushInner(SupportTicketsScreen(api: _supportApi()));
  }

  void _openPrivacyPolicy() {
    _pushInner(
      PrivacyPolicyView(
        privacyText: AppConfig.privacyPolicyText,
        termsText: AppConfig.termsOfUseText,
        developerName: AppConfig.developerName,
        developerUrl: AppConfig.developerUrl,
        appVersion: AppConfig.appVersion,
        onBack: () => _innerNavKey.currentState?.maybePop(),
      ),
    );
  }

  void _openUserAccount() {
    if (AppState.isLoggedIn) {
      _pushInner(const UserDashboardScreen());
    } else {
      _showAuthDialog();
    }
  }

  void _showMoreMenu() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => MoreMenuSheet(
        onStateChange: () {
          setState(() {});
          _fetchInitialData();
        },
        onOpenPage: _pushInner,
        onOpenCreate: _openCreateWizard,
        onOpenPrivacy: _openPrivacyPolicy,
        onOpenNotifications: _openNotifications,
        onOpenSupport: _openSupport,
        onRequireAuth: _showAuthDialog,
      ),
    );
  }

  String _resolveCategoryImage(dynamic cat) {
    final imgUrl = cat['image_url']?.toString();
    if (imgUrl != null && imgUrl.isNotEmpty) return imgUrl;
    final img = cat['image']?.toString();
    if (img != null && img.isNotEmpty) return AppConfig.resolveUrl(img);
    return 'https://images.unsplash.com/photo-1472851294608-062f824d29cc?auto=format&fit=crop&w=600&q=80';
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) return;
        final nav = _innerNavKey.currentState;
        if (nav != null && nav.canPop()) {
          nav.pop();
        } else {
          await SystemNavigator.pop();
        }
      },
      child: Scaffold(
        key: _scaffoldKey,
        drawer: CategoriesDrawer(
          categories: _categories,
          onSelectCategory: (cat, subId) => _openCategory(cat, initialSubId: subId),
        ),
        appBar: AppBar(
          leading: Builder(
            builder: (ctx) => IconButton(
              icon: const Icon(Icons.menu_rounded, size: 28),
              tooltip: 'الأقسام والفروع',
              onPressed: () => Scaffold.of(ctx).openDrawer(),
            ),
          ),
          title: GestureDetector(
            onTap: _popToHome,
            child: Row(
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.circular(8),
                  child: Image.asset(
                    'assets/safqahicon.png',
                    width: 30,
                    height: 30,
                    fit: BoxFit.cover,
                    errorBuilder: (context, error, stackTrace) => Container(
                      padding: const EdgeInsets.all(5),
                      decoration: BoxDecoration(
                        color: Colors.white24,
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: const Icon(Icons.storefront_rounded, color: AppColors.amber, size: 18),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Flexible(
                  child: Text(
                    AppConfig.siteName,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 16),
                  ),
                ),
              ],
            ),
          ),
          actions: [
            IconButton(
              icon: const Icon(Icons.person_outline_rounded),
              tooltip: 'حسابي',
              onPressed: _openUserAccount,
            ),
            IconButton(
              icon: const Icon(Icons.search_rounded),
              tooltip: 'بحث في السلع',
              onPressed: () => _openSearchScreen(_searchController.text.trim()),
            ),
            ValueListenableBuilder<int>(
              valueListenable: AppNotificationService.unreadCount,
              builder: (context, count, _) {
                return Stack(
                  alignment: Alignment.center,
                  children: [
                    IconButton(
                      icon: const Icon(Icons.notifications_none_rounded),
                      tooltip: 'الإشعارات',
                      onPressed: _openNotifications,
                    ),
                    if (count > 0)
                      Positioned(
                        top: 8,
                        right: 8,
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                          decoration: BoxDecoration(
                            color: AppColors.amber,
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Text(
                            count > 9 ? '+9' : '$count',
                            style: const TextStyle(
                              color: Colors.black,
                              fontSize: 9,
                              fontWeight: FontWeight.w900,
                            ),
                          ),
                        ),
                      ),
                  ],
                );
              },
            ),
          ],
        ),
        body: Column(
          children: [
            // Non-crashing connection warning banner if hosting is temporarily unreachable
            if (_hasConnectionWarning)
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                color: Colors.amber.shade100,
                child: Row(
                  children: [
                    const Icon(Icons.wifi_off_rounded, size: 18, color: Colors.brown),
                    const SizedBox(width: 8),
                    const Expanded(
                      child: Text(
                        'الاتصال بالخادم بطيء أو مزدحم حالياً، يتم استعراض البيانات بأمان.',
                        style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.brown),
                      ),
                    ),
                    TextButton(
                      onPressed: _fetchInitialData,
                      style: TextButton.styleFrom(padding: EdgeInsets.zero),
                      child: const Text('تحديث', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w900)),
                    ),
                  ],
                ),
              ),

            // Persistent Sponsored Ad Banner (stays fixed across all pages!)
            if (_banners.isNotEmpty)
              BannerCarousel(
                banners: _banners,
                onListingTap: _openListingDetail,
              ),

            // Persistent Featured VIP Section right below Sponsored Banners across ALL pages!
            if (_featuredListings.isNotEmpty)
              _buildPersistentVipStrip(),

            // Inner Nested Navigator keeping TopBar, Drawer, Banner, VIP Strip & BottomBar 100% FIXED!
            Expanded(
              child: Navigator(
                key: _innerNavKey,
                onGenerateRoute: (_) => MaterialPageRoute(
                  builder: (_) => _buildHomeCategoriesView(),
                ),
              ),
            ),
          ],
        ),
        bottomNavigationBar: BottomNavigationBar(
          currentIndex: _currentBottomNavIndex,
          selectedItemColor: AppColors.maroon,
          unselectedItemColor: Colors.grey,
          type: BottomNavigationBarType.fixed,
          onTap: (index) {
            if (index == 0) {
              _popToHome();
            } else if (index == 1) {
              _scaffoldKey.currentState?.openDrawer();
            } else if (index == 2) {
              _openCreateWizard();
            } else if (index == 3) {
              if (AppState.isLoggedIn) {
                setState(() => _currentBottomNavIndex = 3);
                _pushInner(const MyListingsScreen());
              } else {
                _showAuthDialog();
              }
            } else if (index == 4) {
              _showMoreMenu();
            }
          },
          items: [
            const BottomNavigationBarItem(icon: Icon(Icons.home_filled), label: 'الرئيسية'),
            const BottomNavigationBarItem(icon: Icon(Icons.grid_view_rounded), label: 'الأقسام'),
            BottomNavigationBarItem(
              icon: Container(
                padding: const EdgeInsets.all(5),
                decoration: BoxDecoration(
                  color: AppColors.maroon,
                  shape: BoxShape.circle,
                  boxShadow: [
                    BoxShadow(
                      color: AppColors.maroon.withValues(alpha: 0.35),
                      blurRadius: 6,
                      offset: const Offset(0, 2),
                    ),
                  ],
                ),
                child: const Icon(Icons.add, color: Colors.white, size: 20),
              ),
              label: 'أضف إعلان',
            ),
            const BottomNavigationBarItem(icon: Icon(Icons.inventory_2_outlined), label: 'إعلاناتي'),
            const BottomNavigationBarItem(icon: Icon(Icons.more_horiz_rounded), label: 'المزيد'),
          ],
        ),
      ),
    );
  }

  /// Home Screen View: Search Bar + 3-Column Category Cards ONLY (No Listings on Home Page)
  Widget _buildPersistentVipStrip() {
    final formatter = intl.NumberFormat('#,###');
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.only(top: 6, bottom: 8),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFFFFFBEB), Color(0xFFFFFFFF)],
          begin: Alignment.topRight,
          end: Alignment.bottomLeft,
        ),
        border: Border(
          bottom: BorderSide(color: AppColors.amber.withValues(alpha: 0.45)),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 12),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                      decoration: BoxDecoration(
                        color: AppColors.amber,
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: const Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(Icons.workspace_premium_rounded, size: 12, color: Colors.black87),
                          SizedBox(width: 3),
                          Text('VIP', style: TextStyle(fontSize: 9.5, fontWeight: FontWeight.w900, color: Colors.black87)),
                        ],
                      ),
                    ),
                    const SizedBox(width: 6),
                    const Text(
                      'الإعلانات المميزة',
                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.w900, color: Colors.black87),
                    ),
                  ],
                ),
                InkWell(
                  onTap: () => _pushInner(const FeaturedListingsScreen()),
                  borderRadius: BorderRadius.circular(8),
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
                    child: Text(
                      'عرض الكل ←',
                      style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.bold, color: AppColors.maroon),
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 6),
          SizedBox(
            height: 62,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 12),
              itemCount: _featuredListings.length,
              separatorBuilder: (_, _) => const SizedBox(width: 8),
              itemBuilder: (context, index) {
                final vip = _featuredListings[index];
                final images = vip['images'] as List<dynamic>? ?? [];
                String imgUrl = 'https://images.unsplash.com/photo-1584438784894-089d6a62b8fa?auto=format&fit=crop&w=300&q=80';
                if (images.isNotEmpty && images[0]['image_path'] != null) {
                  imgUrl = AppConfig.resolveUrl(images[0]['image_path'].toString());
                }
                final double price = double.tryParse(vip['price']?.toString() ?? '0') ?? 0;
                final String currency = vip['currency'] == 'USD' ? '\$' : 'ل.س';

                return InkWell(
                  onTap: () {
                    final id = (vip['id'] as num?)?.toInt();
                    if (id != null) _openListingDetail(id);
                  },
                  borderRadius: BorderRadius.circular(12),
                  child: Container(
                    width: 190,
                    padding: const EdgeInsets.all(6),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: AppColors.amber.withValues(alpha: 0.65)),
                      boxShadow: [
                        BoxShadow(
                          color: AppColors.amber.withValues(alpha: 0.08),
                          blurRadius: 4,
                          offset: const Offset(0, 1),
                        ),
                      ],
                    ),
                    child: Row(
                      children: [
                        MazadCachedImage(
                          imageUrl: imgUrl,
                          width: 48,
                          height: 48,
                          borderRadius: BorderRadius.circular(9),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                vip['title']?.toString() ?? '',
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 11),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                '${formatter.format(price)} $currency',
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(color: AppColors.maroon, fontWeight: FontWeight.w900, fontSize: 11),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildHomeCategoriesView() {
    return RefreshIndicator(
      onRefresh: _fetchInitialData,
      color: AppColors.maroon,
      child: ListView(
        padding: const EdgeInsets.symmetric(vertical: 10),
        children: [
          // Search Bar (submits to SearchResultsScreen inside the persistent shell)
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14),
            child: Container(
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: Colors.grey.shade200),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.03),
                    blurRadius: 8,
                    offset: const Offset(0, 3),
                  ),
                ],
              ),
              child: TextField(
                controller: _searchController,
                focusNode: _searchFocusNode,
                textInputAction: TextInputAction.search,
                onSubmitted: (val) => _openSearchScreen(val.trim()),
                decoration: InputDecoration(
                  hintText: 'ابحث في صفقه Safqah (سيارات، عقارات، وظائف...)',
                  hintStyle: const TextStyle(fontSize: 11.5, color: Colors.grey),
                  prefixIcon: const Icon(Icons.search_rounded, color: AppColors.maroon),
                  suffixIcon: IconButton(
                    icon: const Icon(Icons.arrow_circle_left_rounded, color: AppColors.maroon),
                    onPressed: () => _openSearchScreen(_searchController.text.trim()),
                  ),
                  border: InputBorder.none,
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                ),
              ),
            ),
          ),

          const SizedBox(height: 14),

          // Section Header
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Row(
                  children: [
                    Icon(Icons.category_rounded, size: 18, color: AppColors.maroon),
                    SizedBox(width: 6),
                    Text(
                      'تصفح الأقسام',
                      style: TextStyle(fontSize: 15, fontWeight: FontWeight.w900),
                    ),
                  ],
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: AppColors.maroon.withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(
                    '${_categories.length} قسم',
                    style: const TextStyle(fontSize: 11, color: AppColors.maroon, fontWeight: FontWeight.bold),
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(height: 12),

          // 3-Column Category Cards Grid with Shimmer Skeletons during load
          if (_isLoading && _categories.isEmpty)
            const CategoryGridShimmer(itemCount: 9)
          else if (_categories.isEmpty)
            Padding(
              padding: const EdgeInsets.all(24),
              child: Column(
                children: [
                  const Icon(Icons.cloud_off_rounded, size: 48, color: Colors.grey),
                  const SizedBox(height: 10),
                  const Text('تعذر تحميل الأقسام حالياً', style: TextStyle(fontWeight: FontWeight.bold)),
                  const SizedBox(height: 8),
                  ElevatedButton.icon(
                    onPressed: _fetchInitialData,
                    icon: const Icon(Icons.refresh_rounded, size: 16),
                    label: const Text('إعادة المحاولة'),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.maroon,
                      foregroundColor: Colors.white,
                    ),
                  ),
                ],
              ),
            )
          else
            GridView.builder(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              padding: const EdgeInsets.symmetric(horizontal: 14),
              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                crossAxisCount: 3,
                mainAxisSpacing: 12,
                crossAxisSpacing: 10,
                childAspectRatio: 0.78,
              ),
              itemCount: _categories.length,
              itemBuilder: (context, index) {
                final cat = Map<String, dynamic>.from(_categories[index]);
                final imageUrl = _resolveCategoryImage(cat);
                final adsCount = cat['listings_count'] ?? 0;

                return InkWell(
                  onTap: () => _openCategory(cat),
                  borderRadius: BorderRadius.circular(18),
                  child: Container(
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(18),
                      border: Border.all(color: Colors.grey.shade200),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.04),
                          blurRadius: 8,
                          offset: const Offset(0, 3),
                        ),
                      ],
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Expanded(
                          flex: 65,
                          child: Stack(
                            fit: StackFit.expand,
                            children: [
                              MazadCachedImage(
                                imageUrl: imageUrl,
                                fit: BoxFit.cover,
                                borderRadius: const BorderRadius.vertical(top: Radius.circular(17)),
                              ),
                              Positioned(
                                bottom: 0,
                                left: 0,
                                right: 0,
                                child: Container(
                                  height: 24,
                                  decoration: BoxDecoration(
                                    gradient: LinearGradient(
                                      begin: Alignment.topCenter,
                                      end: Alignment.bottomCenter,
                                      colors: [
                                        Colors.transparent,
                                        Colors.black.withValues(alpha: 0.35),
                                      ],
                                    ),
                                  ),
                                ),
                              ),
                              if (adsCount is int && adsCount > 0)
                                Positioned(
                                  top: 6,
                                  left: 6,
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                    decoration: BoxDecoration(
                                      color: Colors.black.withValues(alpha: 0.65),
                                      borderRadius: BorderRadius.circular(8),
                                    ),
                                    child: Text(
                                      '$adsCount',
                                      style: const TextStyle(
                                        color: Colors.white,
                                        fontSize: 9,
                                        fontWeight: FontWeight.bold,
                                      ),
                                    ),
                                  ),
                                ),
                            ],
                          ),
                        ),
                        Expanded(
                          flex: 35,
                          child: Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 4),
                            child: Center(
                              child: Text(
                                cat['name_ar']?.toString() ?? '',
                                textAlign: TextAlign.center,
                                maxLines: 2,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  fontSize: 11.5,
                                  fontWeight: FontWeight.w800,
                                  color: Colors.black87,
                                  height: 1.2,
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          const SizedBox(height: 16),
        ],
      ),
    );
  }

  void _showAuthDialog() {
    showDialog(
      context: context,
      builder: (_) => const AuthDialog(),
    ).then((_) => setState(() {}));
  }
}

// ---------------------------------------------------------------------------------
// Search Results View inside Persistent Shell
// ---------------------------------------------------------------------------------
class SearchResultsScreen extends StatefulWidget {
  final String initialQuery;
  final List<dynamic> governorates;

  const SearchResultsScreen({
    super.key,
    required this.initialQuery,
    required this.governorates,
  });

  @override
  State<SearchResultsScreen> createState() => _SearchResultsScreenState();
}

class _SearchResultsScreenState extends State<SearchResultsScreen> {
  late TextEditingController _ctrl;
  List<dynamic> _results = [];
  bool _loading = true;
  int? _govId;

  @override
  void initState() {
    super.initState();
    _ctrl = TextEditingController(text: widget.initialQuery);
    _search();
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  Future<void> _search() async {
    setState(() => _loading = true);
    try {
      final params = <String, String>{};
      if (_ctrl.text.trim().isNotEmpty) params['q'] = _ctrl.text.trim();
      if (_govId != null) params['governorate_id'] = _govId.toString();

      final uri = Uri.parse('${AppConfig.baseUrl}/listings').replace(queryParameters: params);
      final res = await ResilientApi.getWithRetry(uri, headers: AppState.authHeaders);
      if (res != null && res.statusCode == 200) {
        final data = jsonDecode(res.body);
        if (mounted) {
          setState(() => _results = data['data'] ?? []);
        }
      }
    } catch (_) {} finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        ShellSubHeader(
          title: 'نتائج البحث',
          subtitle: _ctrl.text.trim().isEmpty ? 'تصفح أحدث الإعلانات' : 'البحث عن: "${_ctrl.text.trim()}"',
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(14, 10, 14, 6),
          child: Row(
            children: [
              Expanded(
                child: TextField(
                  controller: _ctrl,
                  textInputAction: TextInputAction.search,
                  onSubmitted: (_) => _search(),
                  decoration: InputDecoration(
                    hintText: 'ابحث عن أي سلعة أو وظيفة...',
                    filled: true,
                    fillColor: Colors.white,
                    contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    suffixIcon: IconButton(
                      icon: const Icon(Icons.search_rounded, color: AppColors.maroon),
                      onPressed: _search,
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              PopupMenuButton<int?>(
                icon: Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: _govId != null ? AppColors.maroon : Colors.white,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: Colors.grey.shade300),
                  ),
                  child: Icon(Icons.location_on_outlined, color: _govId != null ? Colors.white : AppColors.maroon, size: 20),
                ),
                onSelected: (val) {
                  setState(() => _govId = val);
                  _search();
                },
                itemBuilder: (_) => [
                  const PopupMenuItem<int?>(value: null, child: Text('كل المحافظات')),
                  ...widget.governorates.map((g) => PopupMenuItem<int?>(
                        value: g['id'],
                        child: Text(g['name_ar'] ?? ''),
                      )),
                ],
              ),
            ],
          ),
        ),
        Expanded(
          child: _loading
              ? const ListingsFeedShimmer(itemCount: 5)
              : _results.isEmpty
                  ? const Center(child: Text('لا توجد إعلانات مطابقة لبحثك', style: TextStyle(color: Colors.grey)))
                  : RefreshIndicator(
                      onRefresh: _search,
                      color: AppColors.maroon,
                      child: ListView.builder(
                        padding: const EdgeInsets.all(14),
                        itemCount: _results.length,
                        itemBuilder: (context, idx) {
                          final item = _results[idx];
                          return MazadListingCard(
                            item: item,
                            resolveUrl: AppConfig.resolveUrl,
                            onTap: () => Navigator.push(
                              context,
                              MaterialPageRoute(builder: (_) => ListingDetailScreen(listingId: item['id'])),
                            ),
                          );
                        },
                      ),
                    ),
        ),
      ],
    );
  }
}

// ---------------------------------------------------------------------------------
// Category Detail View inside Persistent Shell
// ---------------------------------------------------------------------------------
class CategoryDetailScreen extends StatefulWidget {
  final Map<String, dynamic> category;
  final List<dynamic> allCategories;
  final int? initialSubcategoryId;

  const CategoryDetailScreen({
    super.key,
    required this.category,
    required this.allCategories,
    this.initialSubcategoryId,
  });

  @override
  State<CategoryDetailScreen> createState() => _CategoryDetailScreenState();
}

class _CategoryDetailScreenState extends State<CategoryDetailScreen> {
  late Map<String, dynamic> _currentCategory;
  int? _selectedSubcategoryId;
  String _selectedCondition = '';
  String _selectedListingType = '';
  List<dynamic> _listings = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _currentCategory = widget.category;
    _selectedSubcategoryId = widget.initialSubcategoryId;
    _fetchCategoryListings();
  }

  Future<void> _fetchCategoryListings() async {
    final cacheKey = 'cat_${_currentCategory['id']}_sub_${_selectedSubcategoryId ?? 0}_t_${_selectedListingType}_c_$_selectedCondition';
    final cached = await ResilientApi.readCache(cacheKey);
    if (cached is List && cached.isNotEmpty && mounted) {
      setState(() {
        _listings = cached;
        _isLoading = false;
      });
    } else if (mounted) {
      setState(() => _isLoading = true);
    }

    try {
      final queryParams = <String, String>{
        'category_id': _currentCategory['id'].toString(),
      };
      if (_selectedSubcategoryId != null) {
        queryParams['subcategory_id'] = _selectedSubcategoryId.toString();
      }
      if (_selectedCondition.isNotEmpty) {
        queryParams['condition'] = _selectedCondition;
      }
      if (_selectedListingType.isNotEmpty) {
        queryParams['listing_type'] = _selectedListingType;
      }

      final uri = Uri.parse('${AppConfig.baseUrl}/listings').replace(queryParameters: queryParams);
      final res = await ResilientApi.getWithRetry(uri, headers: AppState.authHeaders);
      if (res != null && res.statusCode == 200) {
        final data = jsonDecode(res.body);
        final list = data['data'] as List<dynamic>? ?? [];
        await ResilientApi.saveCache(cacheKey, list);
        if (mounted) {
          setState(() => _listings = list);
        }
      }
    } catch (e) {
      debugPrint('Category listings fetch error: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final subcategories = _currentCategory['subcategories'] as List<dynamic>? ?? [];

    return Column(
      children: [
        ShellSubHeader(
          title: _currentCategory['name_ar'] ?? 'القسم',
          subtitle: '${_listings.length} إعلان متاح',
          actions: [
            IconButton(
              icon: const Icon(Icons.refresh_rounded, size: 20, color: AppColors.maroon),
              onPressed: _fetchCategoryListings,
            ),
          ],
        ),

        // Subcategories Horizontal Chips Bar
        if (subcategories.isNotEmpty)
          Container(
            height: 50,
            color: Colors.white,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
              children: [
                Padding(
                  padding: const EdgeInsets.only(left: 8),
                  child: ChoiceChip(
                    label: const Text('الكل', style: TextStyle(fontSize: 11)),
                    selected: _selectedSubcategoryId == null,
                    selectedColor: AppColors.maroon,
                    labelStyle: TextStyle(
                      color: _selectedSubcategoryId == null ? Colors.white : Colors.black87,
                      fontWeight: FontWeight.bold,
                    ),
                    onSelected: (_) {
                      setState(() => _selectedSubcategoryId = null);
                      _fetchCategoryListings();
                    },
                  ),
                ),
                ...subcategories.map((sub) {
                  final isSel = _selectedSubcategoryId == sub['id'];
                  return Padding(
                    padding: const EdgeInsets.only(left: 8),
                    child: ChoiceChip(
                      label: Text(sub['name_ar'] ?? '', style: const TextStyle(fontSize: 11)),
                      selected: isSel,
                      selectedColor: AppColors.maroon,
                      labelStyle: TextStyle(
                        color: isSel ? Colors.white : Colors.black87,
                        fontWeight: FontWeight.bold,
                      ),
                      onSelected: (_) {
                        setState(() => _selectedSubcategoryId = sub['id']);
                        _fetchCategoryListings();
                      },
                    ),
                  );
                }),
              ],
            ),
          ),

        // Filters (بيع | شراء | تأجير | استئجار | بحث عن وظيفة | عرض عمل | جديد | مستعمل)
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
          color: Colors.grey.shade100,
          child: SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                _buildTypePill('الكل', ''),
                const SizedBox(width: 6),
                _buildTypePill('🏷️ بيع', 'sale'),
                const SizedBox(width: 6),
                _buildTypePill('🔍 شراء', 'wanted', color: AppColors.purple),
                const SizedBox(width: 6),
                _buildTypePill('🔑 تأجير', 'rent', color: Colors.teal),
                const SizedBox(width: 6),
                _buildTypePill('🏠 استئجار', 'rent_wanted', color: Colors.indigo),
                const SizedBox(width: 6),
                _buildTypePill('👔 بحث عن وظيفة', 'job_seek', color: const Color(0xFF4F46E5)),
                const SizedBox(width: 6),
                _buildTypePill('💼 عرض عمل', 'job_offer', color: Colors.deepOrange),
                const SizedBox(width: 10),
                _buildConditionPill('جديد', 'new', color: AppColors.emerald),
                const SizedBox(width: 6),
                _buildConditionPill('مستعمل', 'used', color: AppColors.blue),
              ],
            ),
          ),
        ),

        // Listings Feed with Shimmer Loading
        Expanded(
          child: _isLoading
              ? const ListingsFeedShimmer(itemCount: 5)
              : RefreshIndicator(
                  onRefresh: _fetchCategoryListings,
                  color: AppColors.maroon,
                  child: _listings.isEmpty
                      ? ListView(
                          children: const [
                            SizedBox(height: 80),
                            Icon(Icons.inventory_2_outlined, size: 52, color: Colors.grey),
                            SizedBox(height: 10),
                            Text(
                              'لا توجد إعلانات في هذا الفرع حالياً',
                              textAlign: TextAlign.center,
                              style: TextStyle(fontSize: 13, color: Colors.grey, fontWeight: FontWeight.bold),
                            ),
                          ],
                        )
                      : ListView.builder(
                          padding: const EdgeInsets.all(14),
                          itemCount: _listings.length,
                          itemBuilder: (context, index) {
                            final item = _listings[index];
                            return MazadListingCard(
                              item: item,
                              resolveUrl: AppConfig.resolveUrl,
                              onTap: () {
                                Navigator.push(
                                  context,
                                  MaterialPageRoute(
                                    builder: (_) => ListingDetailScreen(listingId: item['id']),
                                  ),
                                ).then((_) => _fetchCategoryListings());
                              },
                            );
                          },
                        ),
                ),
        ),
      ],
    );
  }

  Widget _buildTypePill(String label, String val, {Color? color}) {
    final isSel = _selectedListingType == val;
    return GestureDetector(
      onTap: () {
        setState(() => _selectedListingType = val);
        _fetchCategoryListings();
      },
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        decoration: BoxDecoration(
          color: isSel ? (color ?? AppColors.maroon) : Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: isSel ? Colors.transparent : Colors.grey.shade300),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 11,
            fontWeight: isSel ? FontWeight.bold : FontWeight.normal,
            color: isSel ? Colors.white : Colors.black87,
          ),
        ),
      ),
    );
  }

  Widget _buildConditionPill(String label, String val, {Color? color}) {
    final isSel = _selectedCondition == val;
    return GestureDetector(
      onTap: () {
        setState(() => _selectedCondition = isSel ? '' : val);
        _fetchCategoryListings();
      },
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        decoration: BoxDecoration(
          color: isSel ? (color ?? AppColors.maroon) : Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: isSel ? Colors.transparent : Colors.grey.shade300),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 11,
            fontWeight: isSel ? FontWeight.bold : FontWeight.normal,
            color: isSel ? Colors.white : Colors.black87,
          ),
        ),
      ),
    );
  }
}

// ---------------------------------------------------------------------------------
// Listing Detail Screen with Full Info, Toggle Sold, Follow, & Comments
// ---------------------------------------------------------------------------------
class ListingDetailScreen extends StatefulWidget {
  final int listingId;

  const ListingDetailScreen({super.key, required this.listingId});

  @override
  State<ListingDetailScreen> createState() => _ListingDetailScreenState();
}

class _ListingDetailScreenState extends State<ListingDetailScreen> {
  Map<String, dynamic>? _listing;
  bool _isLoading = true;
  bool _isFollowingSeller = false;
  bool _isFavorited = false;
  final TextEditingController _commentController = TextEditingController();

  @override
  void initState() {
    super.initState();
    _fetchListingDetails();
  }

  Future<void> _fetchListingDetails() async {
    setState(() => _isLoading = true);
    try {
      final res = await ResilientApi.getWithRetry(
        Uri.parse('${AppConfig.baseUrl}/listings/${widget.listingId}'),
        headers: AppState.authHeaders,
      );
      if (res != null && res.statusCode == 200) {
        final data = jsonDecode(res.body);
        if (mounted) {
          setState(() {
            _listing = data['data'];
            _isFollowingSeller = data['is_following_seller'] ?? false;
            _isFavorited = data['is_favorited'] ?? false;
          });
        }
      }
    } catch (e) {
      debugPrint('Listing detail error: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _toggleFavorite() async {
    if (!AppState.isLoggedIn) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('يرجى تسجيل الدخول أولاً لحفظ السلعة في المفضلة')),
      );
      return;
    }

    try {
      final res = await http.post(
        Uri.parse('${AppConfig.baseUrl}/listings/${widget.listingId}/favorite'),
        headers: AppState.authHeaders,
      );
      if (res.statusCode == 200) {
        final data = jsonDecode(res.body);
        setState(() {
          _isFavorited = data['is_favorited'] ?? !_isFavorited;
        });
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(data['message'] ?? 'تم تحديث المفضلة')),
          );
        }
      }
    } catch (e) {
      debugPrint('Favorite error: $e');
    }
  }

  Future<void> _deleteListing() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('تأكيد حذف الإعلان', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
        content: const Text('هل أنت متأكد من حذف هذا الإعلان نهائياً؟ لا يمكن التراجع عن هذه الخطوة.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('إلغاء')),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red, foregroundColor: Colors.white),
            child: const Text('حذف نهائي'),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      try {
        final res = await http.delete(
          Uri.parse('${AppConfig.baseUrl}/listings/${widget.listingId}'),
          headers: AppState.authHeaders,
        );
        if (res.statusCode == 200) {
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(content: Text('تم حذف الإعلان بنجاح')),
            );
            Navigator.pop(context, true);
          }
        }
      } catch (e) {
        debugPrint('Delete error: $e');
      }
    }
  }

  Future<void> _toggleFollowSeller() async {
    if (!AppState.isLoggedIn) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('يرجى تسجيل الدخول أولاً لمتابعة البائع')),
      );
      return;
    }

    final sellerId = _listing?['user']?['id'];
    if (sellerId == null) return;

    try {
      final res = await http.post(
        Uri.parse('${AppConfig.baseUrl}/sellers/$sellerId/toggle-follow'),
        headers: AppState.authHeaders,
      );
      if (res.statusCode == 200) {
        final data = jsonDecode(res.body);
        setState(() {
          _isFollowingSeller = data['is_following'];
        });
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(data['message'] ?? 'تم تحديث المتابعة')),
          );
        }
      }
    } catch (e) {
      debugPrint('Follow error: $e');
    }
  }

  Future<void> _toggleSoldStatus() async {
    try {
      final res = await http.post(
        Uri.parse('${AppConfig.baseUrl}/listings/${widget.listingId}/sold'),
        headers: AppState.authHeaders,
      );
      if (res.statusCode == 200) {
        final data = jsonDecode(res.body);
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(data['message'] ?? 'تم تحديث حالة السلعة')),
          );
        }
        _fetchListingDetails();
      }
    } catch (e) {
      debugPrint('Sold toggle error: $e');
    }
  }

  Future<void> _addComment() async {
    final text = _commentController.text.trim();
    if (text.isEmpty) return;

    if (!AppState.isLoggedIn) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('يرجى تسجيل الدخول لكتابة تعليق')),
      );
      return;
    }

    try {
      final res = await http.post(
        Uri.parse('${AppConfig.baseUrl}/listings/${widget.listingId}/comments'),
        headers: AppState.authHeaders,
        body: jsonEncode({'comment': text}),
      );
      if (res.statusCode == 201) {
        _commentController.clear();
        _fetchListingDetails();
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('تمت إضافة تعليقك بنجاح')),
          );
        }
      }
    } catch (e) {
      debugPrint('Comment error: $e');
    }
  }

  SupportApi get _api => SupportApi(baseUrl: AppConfig.baseUrl, headers: AppState.authHeaders);

  bool _requireLogin() {
    if (AppState.isLoggedIn) return true;
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('يرجى تسجيل الدخول أولاً')),
    );
    return false;
  }

  Future<void> _onModerationAction(String action, {int? commentId, int? userId}) async {
    if (!_requireLogin()) return;
    final listingId = (_listing!['id'] as num).toInt();
    if (action == 'report') {
      await showReportDialog(context, _api, listingId: listingId, commentId: commentId);
      return;
    }

    final ownerId = (_listing!['user_id'] as num).toInt();
    final targetId = userId ?? ownerId;
    if (!await confirmAndBlock(context, _api, targetId) || !mounted) return;
    if (targetId == ownerId) {
      Navigator.of(context).maybePop();
    } else {
      _fetchListingDetails();
    }
  }

  void _shareListing() {
    final title = _listing?['title'] ?? 'سلعة على صفقه Safqah';
    final id = widget.listingId;
    final slug = _listing?['slug'] ?? id.toString();
    final shareUrl = '${AppConfig.host}/listings/$slug';
    SharePlus.instance.share(
      ShareParams(
        text: 'شاهد هذا الإعلان على منصة صفقه Safqah:\n$title\n$shareUrl',
        subject: title,
      ),
    );
  }

  String _formatWhatsAppDigits(String raw) {
    var digits = raw.replaceAll(RegExp(r'[^0-9]'), '');
    if (digits.startsWith('00')) {
      digits = digits.substring(2);
    }
    if (digits.startsWith('09') && digits.length == 10) {
      digits = '963${digits.substring(1)}';
    }
    return digits;
  }

  Future<void> _launchWhatsAppWithListingLink(String rawPhone) async {
    final digits = _formatWhatsAppDigits(rawPhone);
    if (digits.isEmpty) return;

    final title = _listing?['title']?.toString() ?? 'إعلان على صفقه Safqah';
    final slug = _listing?['slug']?.toString() ?? widget.listingId.toString();
    final listingUrl = '${AppConfig.host}/listings/$slug';

    await Clipboard.setData(ClipboardData(text: listingUrl));
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('تم نسخ رابط الإعلان والانتقال إلى واتساب لمراسلة البائع'),
          duration: Duration(seconds: 2),
        ),
      );
    }

    final message = 'مرحباً، أستفسر بخصوص إعلانكم على صفقه Safqah:\n$title\nرابط الإعلان: $listingUrl';
    final waUri = Uri.parse('https://wa.me/$digits?text=${Uri.encodeComponent(message)}');
    try {
      final launched = await launchUrl(waUri, mode: LaunchMode.externalApplication);
      if (!launched) {
        await launchUrl(waUri, mode: LaunchMode.platformDefault);
      }
    } catch (e) {
      debugPrint('WhatsApp launch error: $e');
    }
  }

  Future<void> _launchPhoneCall(String rawPhone) async {
    final cleaned = rawPhone.replaceAll(RegExp(r'[^0-9+]'), '');
    if (cleaned.isEmpty) return;
    final uri = Uri.parse('tel:$cleaned');
    try {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    } catch (e) {
      debugPrint('Dial error: $e');
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return Column(
        children: const [
          ShellSubHeader(title: 'تفاصيل الإعلان'),
          Expanded(child: ListingsFeedShimmer(itemCount: 3)),
        ],
      );
    }

    if (_listing == null) {
      return Column(
        children: [
          const ShellSubHeader(title: 'تفاصيل الإعلان'),
          Expanded(
            child: Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(Icons.cloud_off_rounded, size: 44, color: Colors.grey),
                  const SizedBox(height: 8),
                  const Text('تعذر تحميل تفاصيل الإعلان حالياً'),
                  const SizedBox(height: 8),
                  ElevatedButton(
                    onPressed: _fetchListingDetails,
                    style: ElevatedButton.styleFrom(backgroundColor: AppColors.maroon, foregroundColor: Colors.white),
                    child: const Text('إعادة المحاولة'),
                  ),
                ],
              ),
            ),
          ),
        ],
      );
    }

    final isNew = _listing!['condition'] == 'new';
    final listingType = _listing!['listing_type']?.toString() ?? 'sale';
    final isWanted = listingType == 'wanted';
    final isRentWanted = listingType == 'rent_wanted';
    final isJobType = listingType == 'job_seek' || listingType == 'job_offer';
    final isSold = _listing!['is_sold'] == true;
    final isPending = _listing!['status'] == 'pending';
    final jobType = _listing!['job_type'];

    final String priceCaption = switch (listingType) {
      'wanted' => 'الميزانية المتوقعة للشراء',
      'rent' => 'قيمة الإيجار المطلوب',
      'rent_wanted' => 'ميزانية الإيجار المتوقعة',
      'job_seek' => 'الراتب المتوقع',
      'job_offer' => 'الراتب المعروض',
      _ => 'السعر المطلوب',
    };

    final String typeLabel = switch (listingType) {
      'wanted' => '🔍 مطلوب للشراء',
      'rent' => '🔑 معروض للإيجار',
      'rent_wanted' => '🏠 مطلوب للاستئجار',
      'job_seek' => '👔 باحث عن وظيفة',
      'job_offer' => '💼 عرض عمل',
      _ => '🏷️ معروض للبيع',
    };

    final Color typeColor = switch (listingType) {
      'wanted' => AppColors.purple,
      'rent' => Colors.teal,
      'rent_wanted' => Colors.indigo,
      'job_seek' => const Color(0xFF4F46E5),
      'job_offer' => Colors.deepOrange,
      _ => AppColors.maroon,
    };

    final price = double.tryParse(_listing!['price']?.toString() ?? '0') ?? 0;
    final currency = _listing!['currency'] == 'USD' ? '\$' : 'ل.س';
    final formatter = intl.NumberFormat('#,###');
    final images = _listing!['images'] as List<dynamic>? ?? [];
    final seller = _listing!['user'];
    final comments = _listing!['comments'] as List<dynamic>? ?? [];
    final specs = _listing!['specs'] is Map ? Map<String, dynamic>.from(_listing!['specs']) : <String, dynamic>{};

    final bool isOwner = AppState.isLoggedIn && AppState.user?['id'] == _listing!['user_id'];

    return Column(
      children: [
        ShellSubHeader(
          title: _listing!['title'] ?? 'تفاصيل الإعلان',
          actions: [
            IconButton(
              icon: const Icon(Icons.share_rounded, color: AppColors.maroon, size: 20),
              tooltip: 'مشاركة الإعلان',
              onPressed: _shareListing,
            ),
            if (!isOwner)
              PopupMenuButton<String>(
                icon: const Icon(Icons.more_vert_rounded, color: AppColors.maroon, size: 20),
                onSelected: _onModerationAction,
                itemBuilder: (_) => const [
                  PopupMenuItem(value: 'report', child: Text('إبلاغ عن الإعلان')),
                  PopupMenuItem(value: 'block', child: Text('حظر المعلن')),
                ],
              ),
            IconButton(
              icon: Icon(
                _isFavorited ? Icons.favorite_rounded : Icons.favorite_border_rounded,
                color: _isFavorited ? Colors.redAccent : Colors.grey.shade700,
                size: 20,
              ),
              tooltip: _isFavorited ? 'إزالة من المفضلة' : 'حفظ في المفضلة',
              onPressed: _toggleFavorite,
            ),
            if (isOwner)
              IconButton(
                icon: const Icon(Icons.edit_rounded, color: AppColors.blue, size: 20),
                tooltip: 'تعديل الإعلان',
                onPressed: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => EditListingScreen(listing: _listing!)),
                  ).then((_) => _fetchListingDetails());
                },
              ),
          ],
        ),
        Expanded(
          child: ListView(
            children: [
              if (isPending)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                  color: Colors.amber.shade800,
                  child: const Row(
                    children: [
                      Icon(Icons.hourglass_top_rounded, color: Colors.white, size: 20),
                      SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'هذا الإعلان قيد المراجعة الإدارية والتدقيق، وسيتم نشره للجميع فور اعتماده.',
                          style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 12),
                        ),
                      ),
                    ],
                  ),
                ),

              if (isSold)
                Container(
                  padding: const EdgeInsets.all(10),
                  color: Colors.red.shade900,
                  child: const Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Icon(Icons.check_circle_rounded, color: Colors.white, size: 18),
                      SizedBox(width: 8),
                      Text(
                        'تم البيع وإتمام الصفقة بنجاح - الإعلان غير متاح حالياً',
                        style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 12),
                      ),
                    ],
                  ),
                ),

              // Photos Gallery Carousel with Shimmer Cached Images
              if (images.isNotEmpty)
                SizedBox(
                  height: 240,
                  child: PageView.builder(
                    itemCount: images.length,
                    itemBuilder: (context, i) {
                      final url = AppConfig.resolveUrl(images[i]['image_path']?.toString());
                      return MazadCachedImage(imageUrl: url, fit: BoxFit.cover);
                    },
                  ),
                )
              else
                Container(
                  height: 150,
                  color: Colors.grey.shade200,
                  child: const Icon(Icons.image_outlined, size: 54, color: Colors.grey),
                ),

              Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // Tags Row
                    Wrap(
                      spacing: 6,
                      runSpacing: 6,
                      children: [
                        if (_listing!['is_featured'] == true)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: AppColors.amber,
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: const Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(Icons.workspace_premium, size: 13, color: Colors.black87),
                                SizedBox(width: 3),
                                Text('مميز VIP', style: TextStyle(color: Colors.black87, fontSize: 11, fontWeight: FontWeight.bold)),
                              ],
                            ),
                          ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: typeColor,
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            typeLabel,
                            style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.bold),
                          ),
                        ),
                        if (!isJobType && !isRentWanted)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: isNew ? AppColors.emerald : AppColors.blue,
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Text(
                              isNew ? 'جديد بالكرتونة (زيرو)' : 'مستعمل',
                              style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.bold),
                            ),
                          ),
                        if (jobType != null && !isJobType)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: Colors.orange.shade700,
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Text(
                              jobType == 'vacancy' ? 'فرصة عمل 🏢' : 'باحث عن عمل 👨‍💼',
                              style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.bold),
                            ),
                          ),
                      ],
                    ),

                    const SizedBox(height: 10),

                    // Title
                    Text(
                      _listing!['title'] ?? '',
                      style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900),
                    ),

                    const SizedBox(height: 10),

                    // Contextual Financial Box
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: typeColor.withValues(alpha: 0.06),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: typeColor.withValues(alpha: 0.18)),
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(priceCaption, style: const TextStyle(fontSize: 10, color: Colors.grey)),
                              Text(
                                '${formatter.format(price)} $currency',
                                style: TextStyle(
                                  fontSize: 20,
                                  fontWeight: FontWeight.w900,
                                  color: (isWanted || isRentWanted) ? AppColors.purple : AppColors.maroon,
                                ),
                              ),
                            ],
                          ),
                          if (_listing!['is_negotiable'] == true)
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                              decoration: BoxDecoration(
                                color: AppColors.emerald.withValues(alpha: 0.12),
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: const Text('قابل للتفاوض', style: TextStyle(color: AppColors.emerald, fontWeight: FontWeight.bold, fontSize: 11)),
                            ),
                        ],
                      ),
                    ),

                // Owner Controls: Full Action Box (Toggle Sold, Edit, Delete)
                if (isOwner) ...[
                  const SizedBox(height: 14),
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: Colors.amber.shade50,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: Colors.amber.shade300),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Row(
                          children: [
                            Icon(Icons.admin_panel_settings_rounded, color: AppColors.maroon, size: 18),
                            SizedBox(width: 6),
                            Text(
                              'لوحة تحكم صاحب الإعلان (إجراءات الإعلان)',
                              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13, color: AppColors.maroon),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Expanded(
                              flex: 2,
                              child: ElevatedButton.icon(
                                onPressed: _toggleSoldStatus,
                                icon: Icon(isSold ? Icons.replay_rounded : Icons.check_circle_outline_rounded, size: 15),
                                label: Text(isSold ? 'إعادة العرض' : 'تمييز كـ تم البيع', style: const TextStyle(fontSize: 11)),
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: isSold ? AppColors.emerald : Colors.brown,
                                  foregroundColor: Colors.white,
                                  padding: const EdgeInsets.symmetric(vertical: 8),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                                ),
                              ),
                            ),
                            const SizedBox(width: 6),
                            Expanded(
                              flex: 2,
                              child: ElevatedButton.icon(
                                onPressed: () {
                                  Navigator.push(
                                    context,
                                    MaterialPageRoute(builder: (_) => EditListingScreen(listing: _listing!)),
                                  ).then((_) => _fetchListingDetails());
                                },
                                icon: const Icon(Icons.edit_rounded, size: 15),
                                label: const Text('تعديل الإعلان', style: TextStyle(fontSize: 11)),
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: AppColors.blue,
                                  foregroundColor: Colors.white,
                                  padding: const EdgeInsets.symmetric(vertical: 8),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                                ),
                              ),
                            ),
                            const SizedBox(width: 6),
                            IconButton(
                              onPressed: _deleteListing,
                              icon: const Icon(Icons.delete_forever_rounded, color: Colors.red),
                              tooltip: 'حذف الإعلان نهائياً',
                              style: IconButton.styleFrom(
                                backgroundColor: Colors.red.shade100,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],

                const SizedBox(height: 16),

                // Detailed Syrian Address Box
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: Colors.amber.shade50,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: Colors.amber.shade200),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Icon(Icons.location_on, color: AppColors.maroon, size: 16),
                          const SizedBox(width: 4),
                          const Text('الموقع والعنوان في سوريا:', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
                        ],
                      ),
                      const SizedBox(height: 6),
                      Text(
                        'المحافظة: ${_listing!['governorate']?['name_ar'] ?? ''} - المنطقة: ${_listing!['region']?['name_ar'] ?? ''} - الحي: ${_listing!['district_name'] ?? _listing!['district']?['name_ar'] ?? ''}',
                        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
                      ),
                      if (_listing!['street_address'] != null && _listing!['street_address'].toString().isNotEmpty) ...[
                        const SizedBox(height: 4),
                        Text(
                          'العنوان ومعلم قريب: ${_listing!['street_address']}',
                          style: TextStyle(fontSize: 11, color: Colors.grey.shade800),
                        ),
                      ],
                    ],
                  ),
                ),

                const SizedBox(height: 16),

                // Specs Table
                if (specs.isNotEmpty) ...[
                  const Text('المواصفات الفنية', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                  const SizedBox(height: 6),
                  Container(
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: Colors.grey.shade200),
                    ),
                    child: Column(
                      children: specs.entries.map((e) {
                        return Container(
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                          decoration: BoxDecoration(
                            border: Border(bottom: BorderSide(color: Colors.grey.shade100)),
                          ),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(e.key, style: const TextStyle(fontSize: 12, color: Colors.grey)),
                              Text(e.value.toString(), style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                            ],
                          ),
                        );
                      }).toList(),
                    ),
                  ),
                  const SizedBox(height: 16),
                ],

                // Description
                const Text('الوصف والتفاصيل', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                const SizedBox(height: 6),
                Text(
                  _listing!['description'] ?? '',
                  style: const TextStyle(fontSize: 12, height: 1.6),
                ),

                const SizedBox(height: 20),

                // Seller Card with Direct Contact (WhatsApp + Phone), Storefront & Follow
                if (seller != null) ...[
                  Builder(
                    builder: (ctx) {
                      final String rawPhone = (_listing!['phone']?.toString().trim().isNotEmpty == true
                              ? _listing!['phone'].toString().trim()
                              : (seller['phone']?.toString().trim() ?? ''));
                      final String rawWhatsapp = (_listing!['whatsapp']?.toString().trim().isNotEmpty == true
                              ? _listing!['whatsapp'].toString().trim()
                              : (seller['whatsapp']?.toString().trim().isNotEmpty == true
                                  ? seller['whatsapp'].toString().trim()
                                  : rawPhone));
                      final int? sellerId = (seller['id'] as num?)?.toInt();

                      return Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: Colors.grey.shade200),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            InkWell(
                              onTap: sellerId == null
                                  ? null
                                  : () {
                                      Navigator.push(
                                        context,
                                        MaterialPageRoute(
                                          builder: (_) => SellerProfileScreen(
                                            sellerId: sellerId,
                                            initialSellerName: seller['name']?.toString(),
                                          ),
                                        ),
                                      );
                                    },
                              borderRadius: BorderRadius.circular(10),
                              child: Row(
                                children: [
                                  CircleAvatar(
                                    radius: 22,
                                    backgroundColor: AppColors.maroon,
                                    foregroundColor: Colors.white,
                                    child: Text(
                                      (seller['name']?.toString().isNotEmpty == true) ? seller['name'][0] : 'S',
                                      style: const TextStyle(fontWeight: FontWeight.bold),
                                    ),
                                  ),
                                  const SizedBox(width: 10),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          children: [
                                            Flexible(
                                              child: Text(
                                                seller['name'] ?? '',
                                                maxLines: 1,
                                                overflow: TextOverflow.ellipsis,
                                                style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 13.5),
                                              ),
                                            ),
                                            if (seller['is_verified'] == true) ...[
                                              const SizedBox(width: 4),
                                              const Icon(Icons.verified, color: Colors.blue, size: 15),
                                            ],
                                          ],
                                        ),
                                        const SizedBox(height: 2),
                                        Text(
                                          '${seller['followers_count'] ?? 0} متابع${seller['governorate'] != null && seller['governorate'].toString().isNotEmpty ? ' • ${seller['governorate']}' : ''}',
                                          style: const TextStyle(fontSize: 11, color: Colors.grey),
                                        ),
                                      ],
                                    ),
                                  ),
                                  Icon(Icons.arrow_back_ios_new_rounded, size: 14, color: Colors.grey.shade500),
                                ],
                              ),
                            ),
                            const SizedBox(height: 12),

                            // Direct Contact Actions (same experience as Website)
                            if (rawWhatsapp.isNotEmpty) ...[
                              ElevatedButton.icon(
                                onPressed: () => _launchWhatsAppWithListingLink(rawWhatsapp),
                                icon: const Icon(Icons.chat_rounded, size: 18),
                                label: const Text(
                                  'مراسلة البائع عبر واتساب (نسخ رابط الإعلان)',
                                  style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12),
                                ),
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: const Color(0xFF059669),
                                  foregroundColor: Colors.white,
                                  minimumSize: const Size.fromHeight(42),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                ),
                              ),
                              const SizedBox(height: 8),
                            ],

                            Row(
                              children: [
                                if (rawPhone.isNotEmpty) ...[
                                  Expanded(
                                    child: ElevatedButton.icon(
                                      onPressed: () => _launchPhoneCall(rawPhone),
                                      icon: const Icon(Icons.phone_rounded, size: 16, color: AppColors.amber),
                                      label: Text(
                                        rawPhone,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold),
                                      ),
                                      style: ElevatedButton.styleFrom(
                                        backgroundColor: const Color(0xFF0F172A),
                                        foregroundColor: Colors.white,
                                        minimumSize: const Size.fromHeight(40),
                                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                      ),
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                ],
                                Expanded(
                                  child: OutlinedButton.icon(
                                    onPressed: sellerId == null
                                        ? null
                                        : () {
                                            Navigator.push(
                                              context,
                                              MaterialPageRoute(
                                                builder: (_) => SellerProfileScreen(
                                                  sellerId: sellerId,
                                                  initialSellerName: seller['name']?.toString(),
                                                ),
                                              ),
                                            );
                                          },
                                    icon: Icon(Icons.storefront_rounded, size: 16, color: AppColors.maroon),
                                    label: const Text(
                                      'الانتقال إلى متجر البائع',
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold),
                                    ),
                                    style: OutlinedButton.styleFrom(
                                      foregroundColor: AppColors.maroon,
                                      side: BorderSide(color: AppColors.maroon.withValues(alpha: 0.4)),
                                      minimumSize: const Size.fromHeight(40),
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                    ),
                                  ),
                                ),
                              ],
                            ),

                            const SizedBox(height: 8),

                            ElevatedButton.icon(
                              onPressed: _toggleFollowSeller,
                              icon: Icon(_isFollowingSeller ? Icons.check : Icons.notification_add, size: 16),
                              label: Text(
                                _isFollowingSeller ? 'أنت تتابع هذا الحساب (إلغاء)' : 'متابعة صاحب الإعلان (إشعار بالجديد)',
                                style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.bold),
                              ),
                              style: ElevatedButton.styleFrom(
                                backgroundColor: _isFollowingSeller ? Colors.grey.shade200 : AppColors.maroon,
                                foregroundColor: _isFollowingSeller ? Colors.black87 : Colors.white,
                                minimumSize: const Size.fromHeight(38),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              ),
                            ),
                          ],
                        ),
                      );
                    },
                  ),
                ],

                const SizedBox(height: 24),

                // Comments Section
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text('التعليقات والاستفسارات', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                    Text('${comments.length} تعليق', style: const TextStyle(fontSize: 12, color: Colors.grey)),
                  ],
                ),
                const SizedBox(height: 8),

                // Add comment input
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _commentController,
                        decoration: InputDecoration(
                          hintText: 'اكتب استفسارك هنا لصاحب الإعلان...',
                          hintStyle: const TextStyle(fontSize: 12),
                          contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    IconButton(
                      icon: Icon(Icons.send_rounded, color: AppColors.maroon),
                      onPressed: _addComment,
                    ),
                  ],
                ),

                const SizedBox(height: 12),

                // Comments list
                ...comments.map((c) {
                  return Container(
                    margin: const EdgeInsets.only(bottom: 8),
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: Colors.grey.shade100),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(c['user']?['name'] ?? 'مستخدم', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
                            const Text('منذ قليل', style: TextStyle(fontSize: 10, color: Colors.grey)),
                            if (c['user_id'] != AppState.user?['id'])
                              PopupMenuButton<String>(
                                padding: EdgeInsets.zero,
                                icon: const Icon(Icons.more_horiz_rounded, size: 18, color: Colors.grey),
                                onSelected: (action) => _onModerationAction(
                                  action,
                                  commentId: (c['id'] as num).toInt(),
                                  userId: (c['user_id'] as num).toInt(),
                                ),
                                itemBuilder: (_) => const [
                                  PopupMenuItem(value: 'report', child: Text('إبلاغ عن التعليق')),
                                  PopupMenuItem(value: 'block', child: Text('حظر صاحب التعليق')),
                                ],
                              ),
                          ],
                        ),
                        const SizedBox(height: 4),
                        Text(c['comment'] ?? '', style: const TextStyle(fontSize: 12)),
                      ],
                    ),
                  );
                }),
              ],
            ),
          ),
        ],
      ),
        ),
      ],
    );
  }
}

// ---------------------------------------------------------------------------------
// 3-Step Dynamic Create Listing Screen inside Persistent Shell
// ---------------------------------------------------------------------------------
class CreateListingScreen extends StatelessWidget {
  final List<dynamic> categories;
  final List<dynamic> governorates;
  final VoidCallback? onCreated;
  final VoidCallback? onRequireAuth;

  const CreateListingScreen({
    super.key,
    this.categories = const [],
    this.governorates = const [],
    this.onCreated,
    this.onRequireAuth,
  });

  @override
  Widget build(BuildContext context) {
    return CreateListingWizardView(
      baseUrl: AppConfig.baseUrl,
      authToken: AppState.token,
      isLoggedIn: AppState.isLoggedIn,
      currentUser: AppState.user,
      initialCategories: categories,
      initialGovernorates: governorates,
      onSuccess: () {
        if (onCreated != null) {
          onCreated!();
        } else {
          Navigator.of(context).maybePop(true);
        }
      },
      onCancel: () => Navigator.of(context).maybePop(),
      onRequireAuth: () {
        if (onRequireAuth != null) {
          onRequireAuth!();
        } else {
          showDialog(context: context, builder: (_) => const AuthDialog());
        }
      },
    );
  }
}

// ---------------------------------------------------------------------------------
// Seller Storefront Screen (صفحة متجر البائع وعرض كافة إعلاناته)
// ---------------------------------------------------------------------------------
class SellerProfileScreen extends StatefulWidget {
  final int sellerId;
  final String? initialSellerName;

  const SellerProfileScreen({
    super.key,
    required this.sellerId,
    this.initialSellerName,
  });

  @override
  State<SellerProfileScreen> createState() => _SellerProfileScreenState();
}

class _SellerProfileScreenState extends State<SellerProfileScreen> {
  Map<String, dynamic>? _seller;
  List<dynamic> _listings = [];
  bool _isFollowing = false;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _fetchSellerStore();
  }

  Future<void> _fetchSellerStore() async {
    setState(() => _isLoading = true);
    try {
      final res = await ResilientApi.getWithRetry(
        Uri.parse('${AppConfig.baseUrl}/sellers/${widget.sellerId}'),
        headers: AppState.authHeaders,
      );
      if (res != null && res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (mounted) {
          setState(() {
            _seller = decoded['seller'] is Map ? Map<String, dynamic>.from(decoded['seller']) : null;
            _listings = decoded['data'] as List<dynamic>? ?? [];
            _isFollowing = decoded['is_following'] == true;
          });
        }
      }
    } catch (e) {
      debugPrint('Seller store error: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _toggleFollow() async {
    if (!AppState.isLoggedIn) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('يرجى تسجيل الدخول أولاً لمتابعة هذا المتجر')),
      );
      return;
    }

    try {
      final res = await http.post(
        Uri.parse('${AppConfig.baseUrl}/sellers/${widget.sellerId}/toggle-follow'),
        headers: AppState.authHeaders,
      );
      if (res.statusCode == 200) {
        final data = jsonDecode(res.body);
        setState(() => _isFollowing = data['is_following'] == true);
        _fetchSellerStore();
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(data['message'] ?? 'تم تحديث حالة المتابعة')),
          );
        }
      }
    } catch (e) {
      debugPrint('Seller follow error: $e');
    }
  }

  String _formatWhatsApp(String raw) {
    var d = raw.replaceAll(RegExp(r'[^0-9]'), '');
    if (d.startsWith('00')) d = d.substring(2);
    if (d.startsWith('09') && d.length == 10) d = '963${d.substring(1)}';
    return d;
  }

  @override
  Widget build(BuildContext context) {
    final sellerName = _seller?['name']?.toString() ?? widget.initialSellerName ?? 'متجر البائع';
    final rawPhone = _seller?['phone']?.toString().trim() ?? '';
    final rawWhatsapp = (_seller?['whatsapp']?.toString().trim().isNotEmpty == true)
        ? _seller!['whatsapp'].toString().trim()
        : rawPhone;

    return Container(
      color: AppColors.slateBg,
      child: Column(
        children: [
          ShellSubHeader(
            title: 'متجر $sellerName',
            actions: [
              if (AppState.isLoggedIn && AppState.user?['id'] != widget.sellerId)
                IconButton(
                  icon: const Icon(Icons.block_rounded, color: AppColors.maroon, size: 20),
                  tooltip: 'حظر هذا البائع',
                  onPressed: () async {
                    final api = SupportApi(baseUrl: AppConfig.baseUrl, headers: AppState.authHeaders);
                    if (await confirmAndBlock(context, api, widget.sellerId) && context.mounted) {
                      Navigator.of(context).maybePop();
                    }
                  },
                ),
            ],
          ),
          Expanded(
            child: _isLoading
                ? const ListingsFeedShimmer(itemCount: 4)
                : ListView(
                    padding: const EdgeInsets.all(14),
                    children: [
                      if (_seller != null)
                        Container(
                          padding: const EdgeInsets.all(16),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(18),
                            border: Border.all(color: Colors.grey.shade200),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              Row(
                                children: [
                                  CircleAvatar(
                                    radius: 28,
                                    backgroundColor: AppColors.maroon,
                                    foregroundColor: Colors.white,
                                    child: Text(
                                      sellerName.isNotEmpty ? sellerName[0] : 'S',
                                      style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          children: [
                                            Flexible(
                                              child: Text(
                                                sellerName,
                                                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w900),
                                              ),
                                            ),
                                            if (_seller!['is_verified'] == true) ...[
                                              const SizedBox(width: 5),
                                              const Icon(Icons.verified, color: Colors.blue, size: 16),
                                            ],
                                          ],
                                        ),
                                        const SizedBox(height: 4),
                                        Text(
                                          '${_seller!['listings_count'] ?? _listings.length} إعلان نشط • ${_seller!['followers_count'] ?? 0} متابع',
                                          style: const TextStyle(fontSize: 11, color: Colors.grey, fontWeight: FontWeight.w600),
                                        ),
                                        if (_seller!['governorate'] != null && _seller!['governorate'].toString().isNotEmpty)
                                          Text(
                                            'المحافظة: ${_seller!['governorate']}',
                                            style: const TextStyle(fontSize: 11, color: Colors.black54),
                                          ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                              if (_seller!['bio'] != null && _seller!['bio'].toString().trim().isNotEmpty) ...[
                                const SizedBox(height: 10),
                                Container(
                                  padding: const EdgeInsets.all(10),
                                  decoration: BoxDecoration(
                                    color: AppColors.slateBg,
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                  child: Text(
                                    _seller!['bio'].toString(),
                                    style: const TextStyle(fontSize: 12, color: Colors.black87, height: 1.45),
                                  ),
                                ),
                              ],
                              const SizedBox(height: 12),
                              Row(
                                children: [
                                  if (rawWhatsapp.isNotEmpty) ...[
                                    Expanded(
                                      child: ElevatedButton.icon(
                                        onPressed: () async {
                                          final digits = _formatWhatsApp(rawWhatsapp);
                                          if (digits.isEmpty) return;
                                          final storeUrl = '${AppConfig.host}/sellers/${widget.sellerId}';
                                          await Clipboard.setData(ClipboardData(text: storeUrl));
                                          if (context.mounted) {
                                            ScaffoldMessenger.of(context).showSnackBar(
                                              const SnackBar(content: Text('تم نسخ رابط المتجر والانتقال إلى واتساب')),
                                            );
                                          }
                                          final msg = 'مرحباً، أتواصل معكم بخصوص متجركم على صفقه Safqah:\n$storeUrl';
                                          await launchUrl(
                                            Uri.parse('https://wa.me/$digits?text=${Uri.encodeComponent(msg)}'),
                                            mode: LaunchMode.externalApplication,
                                          );
                                        },
                                        icon: const Icon(Icons.chat_rounded, size: 16),
                                        label: const Text('واتساب', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                                        style: ElevatedButton.styleFrom(
                                          backgroundColor: const Color(0xFF059669),
                                          foregroundColor: Colors.white,
                                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                        ),
                                      ),
                                    ),
                                    const SizedBox(width: 8),
                                  ],
                                  if (rawPhone.isNotEmpty) ...[
                                    Expanded(
                                      child: ElevatedButton.icon(
                                        onPressed: () => launchUrl(
                                          Uri.parse('tel:${rawPhone.replaceAll(RegExp(r'[^0-9+]'), '')}'),
                                          mode: LaunchMode.externalApplication,
                                        ),
                                        icon: const Icon(Icons.phone_rounded, size: 16, color: AppColors.amber),
                                        label: const Text('اتصال', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                                        style: ElevatedButton.styleFrom(
                                          backgroundColor: const Color(0xFF0F172A),
                                          foregroundColor: Colors.white,
                                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                        ),
                                      ),
                                    ),
                                    const SizedBox(width: 8),
                                  ],
                                  Expanded(
                                    child: ElevatedButton.icon(
                                      onPressed: _toggleFollow,
                                      icon: Icon(_isFollowing ? Icons.check : Icons.notification_add, size: 16),
                                      label: Text(_isFollowing ? 'متابَع' : 'متابعة', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                                      style: ElevatedButton.styleFrom(
                                        backgroundColor: _isFollowing ? Colors.grey.shade200 : AppColors.maroon,
                                        foregroundColor: _isFollowing ? Colors.black87 : Colors.white,
                                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      const SizedBox(height: 16),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text('معروضات $sellerName', style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 14)),
                          Text('${_listings.length} إعلان', style: const TextStyle(fontSize: 11, color: Colors.grey, fontWeight: FontWeight.bold)),
                        ],
                      ),
                      const SizedBox(height: 10),
                      if (_listings.isEmpty)
                        Container(
                          padding: const EdgeInsets.all(24),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(14),
                          ),
                          child: const Text(
                            'لا توجد إعلانات نشطة لهذا البائع حالياً.',
                            textAlign: TextAlign.center,
                            style: TextStyle(color: Colors.grey, fontSize: 12),
                          ),
                        )
                      else
                        ..._listings.map(
                          (item) => MazadListingCard(
                            item: item,
                            resolveUrl: AppConfig.resolveUrl,
                            onTap: () => Navigator.push(
                              context,
                              MaterialPageRoute(builder: (_) => ListingDetailScreen(listingId: item['id'])),
                            ),
                          ),
                        ),
                    ],
                  ),
          ),
        ],
      ),
    );
  }
}

// ---------------------------------------------------------------------------------
// User Dashboard Screen (100% Full-Page Scrollable + Edit & Delete Account)
// ---------------------------------------------------------------------------------
class UserDashboardScreen extends StatefulWidget {
  const UserDashboardScreen({super.key});

  @override
  State<UserDashboardScreen> createState() => _UserDashboardScreenState();
}

class _UserDashboardScreenState extends State<UserDashboardScreen> {
  int _selectedSection = 0; // 0: Edit Account, 1: My Listings, 2: Following
  bool _isLoading = true;
  bool _savingProfile = false;
  bool _deletingAccount = false;
  Map<String, dynamic>? _dashboardData;
  List<dynamic> _myListings = [];

  final _nameCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _whatsappCtrl = TextEditingController();
  final _governorateCtrl = TextEditingController();
  final _bioCtrl = TextEditingController();
  final _newPasswordCtrl = TextEditingController();
  bool _rememberContactInfo = true;

  @override
  void initState() {
    super.initState();
    _loadDashboard();
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _phoneCtrl.dispose();
    _whatsappCtrl.dispose();
    _governorateCtrl.dispose();
    _bioCtrl.dispose();
    _newPasswordCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadDashboard() async {
    setState(() => _isLoading = true);
    try {
      final res = await ResilientApi.getWithRetry(
        Uri.parse('${AppConfig.baseUrl}/user/dashboard'),
        headers: AppState.authHeaders,
      );
      final listRes = await ResilientApi.getWithRetry(
        Uri.parse('${AppConfig.baseUrl}/my-listings'),
        headers: AppState.authHeaders,
      );

      if (res != null && res.statusCode == 200) {
        final data = jsonDecode(res.body)['data'];
        if (mounted) {
          setState(() {
            _dashboardData = data;
            final user = data['user'] ?? {};
            _nameCtrl.text = user['name'] ?? '';
            _phoneCtrl.text = user['phone'] ?? '';
            _whatsappCtrl.text = user['whatsapp'] ?? '';
            _governorateCtrl.text = user['governorate'] ?? '';
            _bioCtrl.text = user['bio'] ?? '';
            _rememberContactInfo = user['remember_contact_info'] == true || user['remember_contact_info'] == 1;
          });
        }
      }

      if (listRes != null && listRes.statusCode == 200) {
        final lData = jsonDecode(listRes.body);
        final dynamic rawList = lData['data'];
        if (mounted) {
          setState(() {
            if (rawList is List) {
              _myListings = rawList;
            } else if (rawList is Map && rawList['data'] is List) {
              _myListings = rawList['data'];
            } else {
              _myListings = [];
            }
          });
        }
      }
    } catch (e) {
      debugPrint('Dashboard error: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _updateProfile() async {
    if (_nameCtrl.text.trim().length < 3) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('يرجى إدخال الاسم الكامل (3 أحرف على الأقل)')),
      );
      return;
    }

    setState(() => _savingProfile = true);
    try {
      final payload = <String, dynamic>{
        'name': _nameCtrl.text.trim(),
        'phone': _phoneCtrl.text.trim(),
        'whatsapp': _whatsappCtrl.text.trim(),
        'governorate': _governorateCtrl.text.trim(),
        'bio': _bioCtrl.text.trim(),
        'remember_contact_info': _rememberContactInfo,
      };
      if (_newPasswordCtrl.text.trim().isNotEmpty) {
        payload['new_password'] = _newPasswordCtrl.text.trim();
      }

      final res = await http.put(
        Uri.parse('${AppConfig.baseUrl}/user/profile'),
        headers: AppState.authHeaders,
        body: jsonEncode(payload),
      );

      final data = jsonDecode(res.body);
      if (res.statusCode == 200 && data['success'] == true) {
        AppState.user = data['user'];
        if (AppState.token != null && data['user'] is Map<String, dynamic>) {
          await AppState.saveSession(AppState.token!, Map<String, dynamic>.from(data['user']));
        }
        _newPasswordCtrl.clear();
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('تم حفظ وتحديث بيانات الحساب بنجاح ✅')),
          );
          _loadDashboard();
        }
      } else {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(data['message']?.toString() ?? 'تعذر حفظ التعديلات، تحقق من البيانات')),
          );
        }
      }
    } catch (e) {
      debugPrint('Profile update error: $e');
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('حدث خطأ في الاتصال أثناء حفظ التعديلات')),
        );
      }
    } finally {
      if (mounted) setState(() => _savingProfile = false);
    }
  }

  Future<void> _deleteAccount() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Row(
          children: [
            Icon(Icons.warning_amber_rounded, color: Colors.red.shade700),
            const SizedBox(width: 8),
            const Expanded(
              child: Text('حذف الحساب نهائياً', style: TextStyle(fontWeight: FontWeight.w900, fontSize: 16)),
            ),
          ],
        ),
        content: const Text(
          'هل أنت متأكد تماماً من رغبتك في حذف حسابك نهائياً؟ سيتم حذف كافة إعلاناتك وبياناتك الشخصية ولا يمكن التراجع عن هذا الإجراء.',
          style: TextStyle(fontSize: 13, height: 1.5),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('تراجع')),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red.shade700, foregroundColor: Colors.white),
            child: const Text('نعم، احذف حسابي'),
          ),
        ],
      ),
    );

    if (confirmed != true) return;

    setState(() => _deletingAccount = true);
    try {
      final res = await http.delete(
        Uri.parse('${AppConfig.baseUrl}/user'),
        headers: AppState.authHeaders,
      );
      final data = jsonDecode(res.body);
      if (res.statusCode == 200 && data['success'] == true) {
        await AppState.logout();
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(data['message']?.toString() ?? 'تم حذف حسابك بنجاح')),
          );
          Navigator.of(context).popUntil((route) => route.isFirst);
        }
      } else {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(data['message']?.toString() ?? 'تعذر حذف الحساب حالياً')),
          );
        }
      }
    } catch (e) {
      debugPrint('Delete account error: $e');
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('تعذر الاتصال بالخادم لحذف الحساب')),
        );
      }
    } finally {
      if (mounted) setState(() => _deletingAccount = false);
    }
  }

  Future<void> _toggleSold(int id) async {
    try {
      final res = await http.post(
        Uri.parse('${AppConfig.baseUrl}/listings/$id/sold'),
        headers: AppState.authHeaders,
      );
      if (res.statusCode == 200) {
        _loadDashboard();
      }
    } catch (e) {
      debugPrint('Toggle error: $e');
    }
  }

  Future<void> _deleteListing(int id) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('تأكيد حذف الإعلان', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
        content: const Text('هل أنت متأكد من حذف هذا الإعلان نهائياً من حسابك؟'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('إلغاء')),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red, foregroundColor: Colors.white),
            child: const Text('حذف'),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      try {
        final res = await http.delete(
          Uri.parse('${AppConfig.baseUrl}/listings/$id'),
          headers: AppState.authHeaders,
        );
        if (res.statusCode == 200) {
          _loadDashboard();
        }
      } catch (e) {
        debugPrint('Delete error: $e');
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = _dashboardData?['user'] ?? AppState.user ?? {};
    final counts = _dashboardData?['counts'] ?? {};
    final followingSellers = _dashboardData?['following_sellers'] as List<dynamic>? ?? [];

    return Container(
      color: AppColors.slateBg,
      child: Column(
        children: [
          ShellSubHeader(
            title: 'حسابي وإعدادات المستخدم',
            actions: [
              IconButton(
                icon: Icon(Icons.logout, color: AppColors.maroon),
                tooltip: 'تسجيل الخروج',
                onPressed: () async {
                  await AppState.logout();
                  if (context.mounted) {
                    Navigator.of(context).popUntil((route) => route.isFirst);
                  }
                },
              ),
            ],
          ),
          Expanded(
            child: _isLoading
                ? const ListingsFeedShimmer(itemCount: 4)
                : RefreshIndicator(
                    onRefresh: _loadDashboard,
                    color: AppColors.maroon,
                    child: ListView(
                      keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
                      padding: const EdgeInsets.only(bottom: 28),
                      children: [
                        // Scrollable Profile Header Card (scrolls smoothly with entire page!)
                        Container(
                          padding: const EdgeInsets.all(16),
                          color: Colors.white,
                          child: Row(
                            children: [
                              CircleAvatar(
                                radius: 28,
                                backgroundColor: AppColors.maroon,
                                backgroundImage: user['avatar_url'] != null ? NetworkImage(user['avatar_url']) : null,
                                child: user['avatar_url'] == null
                                    ? Text(user['name']?[0] ?? 'U', style: const TextStyle(fontSize: 20, color: Colors.white))
                                    : null,
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Flexible(
                                          child: Text(
                                            user['name'] ?? '',
                                            style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w900),
                                          ),
                                        ),
                                        const SizedBox(width: 5),
                                        const Icon(Icons.verified, color: Colors.blue, size: 16),
                                      ],
                                    ),
                                    if (user['email'] != null)
                                      Text(user['email'], style: const TextStyle(fontSize: 11, color: Colors.grey)),
                                    if (user['phone'] != null && user['phone'].toString().isNotEmpty)
                                      Text(user['phone'], style: const TextStyle(fontSize: 11, color: Colors.black87)),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),

                        // Scrollable Stats Row
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                          color: Colors.grey.shade100,
                          child: Row(
                            children: [
                              _buildStatItem('إعلاناتي', '${counts['total_listings'] ?? 0}', Icons.inventory_2_outlined),
                              _buildStatItem('تم بيعها', '${counts['sold_listings'] ?? 0}', Icons.check_circle_outline, color: AppColors.emerald),
                              _buildStatItem('طلبات شراء', '${counts['wanted_listings'] ?? 0}', Icons.search_rounded, color: AppColors.purple),
                              _buildStatItem('أتابعهم', '${counts['following_count'] ?? 0}', Icons.people_outline, color: AppColors.blue),
                            ],
                          ),
                        ),

                        // Section Selector Pills (inside ListView so 100% of page scrolls smoothly!)
                        Padding(
                          padding: const EdgeInsets.fromLTRB(14, 12, 14, 6),
                          child: Row(
                            children: [
                              _buildSectionPill(0, 'تعديل الحساب', Icons.manage_accounts_rounded),
                              const SizedBox(width: 6),
                              _buildSectionPill(1, 'إعلاناتي (${_myListings.length})', Icons.inventory_2_outlined),
                              const SizedBox(width: 6),
                              _buildSectionPill(2, 'المتابَعون (${followingSellers.length})', Icons.people_outline),
                            ],
                          ),
                        ),

                        // Section 0: Edit Account & Delete Account
                        if (_selectedSection == 0)
                          Padding(
                            padding: const EdgeInsets.all(14),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                Container(
                                  padding: const EdgeInsets.all(12),
                                  decoration: BoxDecoration(
                                    color: Colors.blue.shade50,
                                    borderRadius: BorderRadius.circular(12),
                                    border: Border.all(color: Colors.blue.shade200),
                                  ),
                                  child: Row(
                                    children: [
                                      const Icon(Icons.bolt_rounded, color: Colors.blue, size: 26),
                                      const SizedBox(width: 10),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            const Text('خاصية "تذكر معلوماتي"', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                                            Text(
                                              'عند تفعيلها، يتم تعبئة هاتفك وواتسابك ومحافظتك تلقائياً عند إضافة أي إعلان جديد!',
                                              style: TextStyle(fontSize: 11, color: Colors.grey.shade800),
                                            ),
                                          ],
                                        ),
                                      ),
                                      Switch(
                                        value: _rememberContactInfo,
                                        activeThumbColor: AppColors.maroon,
                                        onChanged: (val) => setState(() => _rememberContactInfo = val),
                                      ),
                                    ],
                                  ),
                                ),
                                const SizedBox(height: 14),
                                TextField(
                                  controller: _nameCtrl,
                                  decoration: InputDecoration(
                                    filled: true,
                                    fillColor: Colors.white,
                                    labelText: 'الاسم الكامل *',
                                    prefixIcon: const Icon(Icons.person_outline_rounded),
                                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                                  ),
                                ),
                                const SizedBox(height: 12),
                                TextField(
                                  controller: _phoneCtrl,
                                  keyboardType: TextInputType.phone,
                                  decoration: InputDecoration(
                                    filled: true,
                                    fillColor: Colors.white,
                                    labelText: 'رقم الهاتف للتواصل المباشر',
                                    prefixIcon: const Icon(Icons.phone_outlined),
                                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                                  ),
                                ),
                                const SizedBox(height: 12),
                                TextField(
                                  controller: _whatsappCtrl,
                                  keyboardType: TextInputType.phone,
                                  decoration: InputDecoration(
                                    filled: true,
                                    fillColor: Colors.white,
                                    labelText: 'رقم الواتساب (مثال: 09xxxxxxxx)',
                                    prefixIcon: const Icon(Icons.chat_outlined),
                                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                                  ),
                                ),
                                const SizedBox(height: 12),
                                TextField(
                                  controller: _governorateCtrl,
                                  decoration: InputDecoration(
                                    filled: true,
                                    fillColor: Colors.white,
                                    labelText: 'المحافظة / المدينة',
                                    prefixIcon: const Icon(Icons.location_city_outlined),
                                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                                  ),
                                ),
                                const SizedBox(height: 12),
                                TextField(
                                  controller: _bioCtrl,
                                  maxLines: 3,
                                  decoration: InputDecoration(
                                    filled: true,
                                    fillColor: Colors.white,
                                    labelText: 'نبذة عنك / اسم متجرك أو معرضك',
                                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                                  ),
                                ),
                                const SizedBox(height: 12),
                                TextField(
                                  controller: _newPasswordCtrl,
                                  obscureText: true,
                                  decoration: InputDecoration(
                                    filled: true,
                                    fillColor: Colors.white,
                                    labelText: 'كلمة مرور جديدة (اختياري)',
                                    prefixIcon: const Icon(Icons.lock_outline_rounded),
                                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                                  ),
                                ),
                                const SizedBox(height: 18),
                                ElevatedButton.icon(
                                  onPressed: _savingProfile ? null : _updateProfile,
                                  icon: _savingProfile
                                      ? const SizedBox(
                                          width: 16,
                                          height: 16,
                                          child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                        )
                                      : const Icon(Icons.save_rounded),
                                  label: const Text('حفظ وتحديث بيانات الحساب', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13.5)),
                                  style: ElevatedButton.styleFrom(
                                    backgroundColor: AppColors.maroon,
                                    foregroundColor: Colors.white,
                                    padding: const EdgeInsets.symmetric(vertical: 14),
                                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                  ),
                                ),
                                const SizedBox(height: 22),

                                // Danger Zone: Delete Account
                                Container(
                                  padding: const EdgeInsets.all(14),
                                  decoration: BoxDecoration(
                                    color: const Color(0xFFFFF1F2),
                                    borderRadius: BorderRadius.circular(14),
                                    border: Border.all(color: const Color(0xFFFECDD3)),
                                  ),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.stretch,
                                    children: [
                                      Row(
                                        children: [
                                          Icon(Icons.delete_forever_rounded, color: Colors.red.shade700, size: 20),
                                          const SizedBox(width: 8),
                                          Text(
                                            'حذف الحساب نهائياً',
                                            style: TextStyle(fontWeight: FontWeight.w900, fontSize: 13, color: Colors.red.shade900),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 6),
                                      Text(
                                        'عند حذف الحساب سيتم إزالة بياناتك وجميع إعلاناتك بشكل نهائي ولا يمكن استرجاعها.',
                                        style: TextStyle(fontSize: 11, color: Colors.red.shade800, height: 1.45),
                                      ),
                                      const SizedBox(height: 10),
                                      OutlinedButton.icon(
                                        onPressed: _deletingAccount ? null : _deleteAccount,
                                        icon: _deletingAccount
                                            ? SizedBox(
                                                width: 15,
                                                height: 15,
                                                child: CircularProgressIndicator(strokeWidth: 2, color: Colors.red.shade700),
                                              )
                                            : Icon(Icons.person_remove_rounded, size: 17, color: Colors.red.shade700),
                                        label: Text(
                                          'حذف حسابي نهائياً',
                                          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12, color: Colors.red.shade700),
                                        ),
                                        style: OutlinedButton.styleFrom(
                                          side: BorderSide(color: Colors.red.shade300),
                                          backgroundColor: Colors.white,
                                          padding: const EdgeInsets.symmetric(vertical: 11),
                                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                          ),

                        // Section 1: My Listings
                        if (_selectedSection == 1)
                          Padding(
                            padding: const EdgeInsets.all(14),
                            child: _myListings.isEmpty
                                ? const Padding(
                                    padding: EdgeInsets.symmetric(vertical: 32),
                                    child: Center(child: Text('لا توجد إعلانات منشورة باسمك حتى الآن')),
                                  )
                                : Column(
                                    children: _myListings.map((item) {
                                      final isSold = item['is_sold'] == true;
                                      return Container(
                                        margin: const EdgeInsets.only(bottom: 12),
                                        padding: const EdgeInsets.all(12),
                                        decoration: BoxDecoration(
                                          color: Colors.white,
                                          borderRadius: BorderRadius.circular(12),
                                          border: Border.all(color: Colors.grey.shade200),
                                        ),
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text(item['title'] ?? '', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                                            const SizedBox(height: 3),
                                            Text(
                                              '${item['price']} ${item['currency'] == 'USD' ? '\$' : 'ل.س'}',
                                              style: TextStyle(color: AppColors.maroon, fontWeight: FontWeight.bold),
                                            ),
                                            const SizedBox(height: 4),
                                            Text(
                                              isSold ? 'الحالة: تم البيع وإغلاق العرض ✅' : 'الحالة: معروض نشط 🟢',
                                              style: TextStyle(fontSize: 11, color: isSold ? Colors.red : Colors.green),
                                            ),
                                            const Divider(height: 16),
                                            Row(
                                              children: [
                                                Expanded(
                                                  child: ElevatedButton(
                                                    onPressed: () => _toggleSold(item['id']),
                                                    style: ElevatedButton.styleFrom(
                                                      backgroundColor: isSold ? AppColors.emerald : Colors.brown,
                                                      foregroundColor: Colors.white,
                                                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 4),
                                                    ),
                                                    child: Text(isSold ? 'إعادة العرض' : 'تمييز تم البيع', style: const TextStyle(fontSize: 10)),
                                                  ),
                                                ),
                                                const SizedBox(width: 6),
                                                Expanded(
                                                  child: ElevatedButton(
                                                    onPressed: () {
                                                      Navigator.push(
                                                        context,
                                                        MaterialPageRoute(builder: (_) => EditListingScreen(listing: item)),
                                                      ).then((_) => _loadDashboard());
                                                    },
                                                    style: ElevatedButton.styleFrom(
                                                      backgroundColor: AppColors.blue,
                                                      foregroundColor: Colors.white,
                                                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 4),
                                                    ),
                                                    child: const Text('تعديل الإعلان', style: TextStyle(fontSize: 10)),
                                                  ),
                                                ),
                                                const SizedBox(width: 6),
                                                IconButton(
                                                  icon: const Icon(Icons.delete_outline_rounded, color: Colors.red, size: 18),
                                                  tooltip: 'حذف الإعلان',
                                                  onPressed: () => _deleteListing(item['id']),
                                                ),
                                              ],
                                            ),
                                          ],
                                        ),
                                      );
                                    }).toList(),
                                  ),
                          ),

                        // Section 2: Following Sellers
                        if (_selectedSection == 2)
                          Padding(
                            padding: const EdgeInsets.all(14),
                            child: followingSellers.isEmpty
                                ? const Padding(
                                    padding: EdgeInsets.symmetric(vertical: 32),
                                    child: Center(child: Text('أنت لا تتابع أي حسابات حالياً')),
                                  )
                                : Column(
                                    children: followingSellers.map((s) {
                                      return Container(
                                        margin: const EdgeInsets.only(bottom: 10),
                                        decoration: BoxDecoration(
                                          color: Colors.white,
                                          borderRadius: BorderRadius.circular(12),
                                          border: Border.all(color: Colors.grey.shade200),
                                        ),
                                        child: ListTile(
                                          onTap: () {
                                            final sid = (s['id'] as num?)?.toInt();
                                            if (sid != null) {
                                              Navigator.push(
                                                context,
                                                MaterialPageRoute(
                                                  builder: (_) => SellerProfileScreen(
                                                    sellerId: sid,
                                                    initialSellerName: s['name']?.toString(),
                                                  ),
                                                ),
                                              );
                                            }
                                          },
                                          leading: CircleAvatar(
                                            backgroundColor: AppColors.maroon,
                                            foregroundColor: Colors.white,
                                            child: Text(s['name']?[0] ?? 'S'),
                                          ),
                                          title: Text(s['name'] ?? '', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                                          subtitle: Text('${s['listings_count'] ?? 0} إعلان منشور', style: const TextStyle(fontSize: 11)),
                                          trailing: TextButton(
                                            onPressed: () async {
                                              await http.post(
                                                Uri.parse('${AppConfig.baseUrl}/sellers/${s['id']}/toggle-follow'),
                                                headers: AppState.authHeaders,
                                              );
                                              _loadDashboard();
                                            },
                                            child: const Text('إلغاء المتابعة', style: TextStyle(color: Colors.red, fontSize: 11)),
                                          ),
                                        ),
                                      );
                                    }).toList(),
                                  ),
                          ),
                      ],
                    ),
                  ),
          ),
        ],
      ),
    );
  }

  Widget _buildSectionPill(int index, String label, IconData icon) {
    final active = _selectedSection == index;
    return Expanded(
      child: InkWell(
        onTap: () => setState(() => _selectedSection = index),
        borderRadius: BorderRadius.circular(10),
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 9, horizontal: 6),
          decoration: BoxDecoration(
            color: active ? AppColors.maroon : Colors.white,
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: active ? AppColors.maroon : Colors.grey.shade300),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, size: 14, color: active ? Colors.white : Colors.black87),
              const SizedBox(width: 4),
              Flexible(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.bold,
                    color: active ? Colors.white : Colors.black87,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildStatItem(String label, String count, IconData icon, {Color? color}) {
    return Expanded(
      child: Container(
        margin: const EdgeInsets.symmetric(horizontal: 4),
        padding: const EdgeInsets.symmetric(vertical: 8),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: Colors.grey.shade200),
        ),
        child: Column(
          children: [
            Icon(icon, size: 16, color: color ?? AppColors.maroon),
            const SizedBox(height: 2),
            Text(count, style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 14)),
            Text(label, style: const TextStyle(fontSize: 10, color: Colors.grey)),
          ],
        ),
      ),
    );
  }
}

// ---------------------------------------------------------------------------------
// Auth Dialog with In-App Google Sign-In, 6-Digit Verification & Password Reset
// ---------------------------------------------------------------------------------
enum AuthViewMode {
  login,
  register,
  verifyEmail,
  forgotPassword,
  resetPassword,
}

class AuthDialog extends StatefulWidget {
  const AuthDialog({super.key});

  @override
  State<AuthDialog> createState() => _AuthDialogState();
}

class _AuthDialogState extends State<AuthDialog> {
  AuthViewMode _mode = AuthViewMode.login;
  bool _loading = false;
  bool _obscurePass = true;
  bool _obscureConfirmPass = true;

  // Controllers
  final _nameCtrl = TextEditingController();
  final _emailCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _passCtrl = TextEditingController();
  final _confirmPassCtrl = TextEditingController();

  // Verification & Reset
  final _verificationCodeCtrl = TextEditingController();
  final _forgotEmailCtrl = TextEditingController();
  final _resetCodeCtrl = TextEditingController();
  final _newPassCtrl = TextEditingController();
  final _confirmNewPassCtrl = TextEditingController();

  String _pendingEmail = '';
  String _selectedGov = 'دمشق';

  static const List<String> _governorates = [
    'دمشق',
    'ريف دمشق',
    'حلب',
    'حمص',
    'حماة',
    'اللاذقية',
    'طرطوس',
    'درعا',
    'السويداء',
    'القنيطرة',
    'دير الزور',
    'الحسكة',
    'الرقة',
    'إدلب',
  ];

  final AppLinks _appLinks = AppLinks();
  StreamSubscription<Uri>? _googleDeepLinkSub;

  @override
  void dispose() {
    _googleDeepLinkSub?.cancel();
    _nameCtrl.dispose();
    _emailCtrl.dispose();
    _phoneCtrl.dispose();
    _passCtrl.dispose();
    _confirmPassCtrl.dispose();
    _verificationCodeCtrl.dispose();
    _forgotEmailCtrl.dispose();
    _resetCodeCtrl.dispose();
    _newPassCtrl.dispose();
    _confirmNewPassCtrl.dispose();
    super.dispose();
  }

  void _showMessage(String msg, {bool isError = false}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        backgroundColor: isError ? Colors.red.shade700 : const Color(0xFF10B981),
      ),
    );
  }

  // 1. Submit Login
  Future<void> _submitLogin() async {
    final email = _emailCtrl.text.trim();
    final pass = _passCtrl.text.trim();

    if (email.isEmpty || pass.isEmpty) {
      _showMessage('يرجى إدخال البريد الإلكتروني وكلمة المرور', isError: true);
      return;
    }

    setState(() => _loading = true);
    try {
      final res = await http.post(
        Uri.parse('${AppConfig.baseUrl}/login'),
        headers: {'Accept': 'application/json', 'Content-Type': 'application/json'},
        body: jsonEncode({'email': email, 'password': pass}),
      );

      final data = jsonDecode(res.body);

      if (res.statusCode == 200) {
        await AppState.saveSession(data['token'], data['user']);
        if (mounted) {
          Navigator.pop(context);
          _showMessage('تم تسجيل الدخول بنجاح! أهلاً بك');
        }
      } else if (res.statusCode == 403 && (data['requires_verification'] == true)) {
        setState(() {
          _pendingEmail = data['email'] ?? email;
          _mode = AuthViewMode.verifyEmail;
        });
        _showMessage(data['message'] ?? 'حسابك بحاجة إلى تفعيل. أدخل الرمز السداسي المرسل لبريدك', isError: true);
      } else {
        _showMessage(data['message'] ?? 'فشل تسجيل الدخول. تأكد من البيانات', isError: true);
      }
    } catch (e) {
      _showMessage('تعذر الاتصال بالخادم. يرجى التحقق من الإنترنت', isError: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  // 2. Submit Register
  Future<void> _submitRegister() async {
    final name = _nameCtrl.text.trim();
    final email = _emailCtrl.text.trim();
    final phone = _phoneCtrl.text.trim();
    final pass = _passCtrl.text.trim();
    final confirm = _confirmPassCtrl.text.trim();

    if (name.isEmpty || email.isEmpty || phone.isEmpty || pass.isEmpty) {
      _showMessage('يرجى ملء جميع الحقول المطلوبة', isError: true);
      return;
    }

    if (pass.length < 6) {
      _showMessage('كلمة المرور يجب ألا تقل عن 6 خانات', isError: true);
      return;
    }

    if (pass != confirm) {
      _showMessage('كلمة المرور وتأكيدها غير متطابقين', isError: true);
      return;
    }

    setState(() => _loading = true);
    try {
      final res = await http.post(
        Uri.parse('${AppConfig.baseUrl}/register'),
        headers: {'Accept': 'application/json', 'Content-Type': 'application/json'},
        body: jsonEncode({
          'name': name,
          'email': email,
          'phone': phone,
          'governorate': _selectedGov,
          'password': pass,
          'password_confirmation': confirm,
        }),
      );

      final data = jsonDecode(res.body);

      if (res.statusCode == 201 || (data['success'] == true && data['requires_verification'] == true)) {
        setState(() {
          _pendingEmail = email;
          _verificationCodeCtrl.clear();
          _mode = AuthViewMode.verifyEmail;
        });
        _showMessage('تم إرسال كود التفعيل السداسي إلى بريدك من info@ahmadinsights.online');
      } else {
        _showMessage(data['message'] ?? 'تعذر إنشاء الحساب، يرجى التأكد من البيانات', isError: true);
      }
    } catch (e) {
      _showMessage('حدث خطأ أثناء التسجيل. تحقق من اتصالك', isError: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  // 3. Verify Email Code
  Future<void> _submitVerificationCode() async {
    final code = _verificationCodeCtrl.text.trim();
    if (code.length != 6) {
      _showMessage('يرجى إدخال رمز التحقق السداسي (6 أرقام)', isError: true);
      return;
    }

    setState(() => _loading = true);
    try {
      final res = await http.post(
        Uri.parse('${AppConfig.baseUrl}/verify-email'),
        headers: {'Accept': 'application/json', 'Content-Type': 'application/json'},
        body: jsonEncode({'email': _pendingEmail, 'code': code}),
      );

      final data = jsonDecode(res.body);

      if (res.statusCode == 200 && data['success'] == true) {
        await AppState.saveSession(data['token'], data['user']);
        if (mounted) {
          Navigator.pop(context);
          _showMessage('تهانينا! تم تفعيل حسابك وتسجيل الدخول بنجاح');
        }
      } else {
        _showMessage(data['message'] ?? 'رمز التحقق غير صحيح أو انتهت صلاحيته', isError: true);
      }
    } catch (e) {
      _showMessage('تعذر تأكيد الرمز، يرجى المحاولة لاحقاً', isError: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  // 4. Resend Code
  Future<void> _resendVerificationCode() async {
    setState(() => _loading = true);
    try {
      final res = await http.post(
        Uri.parse('${AppConfig.baseUrl}/resend-verification'),
        headers: {'Accept': 'application/json', 'Content-Type': 'application/json'},
        body: jsonEncode({'email': _pendingEmail}),
      );

      final data = jsonDecode(res.body);
      if (res.statusCode == 200) {
        _showMessage('تم إرسال رمز تحقق سداسي جديد إلى بريدك بنجاح');
      } else {
        _showMessage(data['message'] ?? 'تعذر إرسال الرمز مجدداً', isError: true);
      }
    } catch (e) {
      _showMessage('خطأ في الاتصال بالخادم', isError: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  // 5. Forgot Password Request
  Future<void> _submitForgotPassword() async {
    final email = _forgotEmailCtrl.text.trim();
    if (email.isEmpty) {
      _showMessage('يرجى إدخال البريد الإلكتروني', isError: true);
      return;
    }

    setState(() => _loading = true);
    try {
      final res = await http.post(
        Uri.parse('${AppConfig.baseUrl}/forgot-password'),
        headers: {'Accept': 'application/json', 'Content-Type': 'application/json'},
        body: jsonEncode({'email': email}),
      );

      final data = jsonDecode(res.body);
      if (res.statusCode == 200 && data['success'] == true) {
        setState(() {
          _pendingEmail = email;
          _resetCodeCtrl.clear();
          _newPassCtrl.clear();
          _confirmNewPassCtrl.clear();
          _mode = AuthViewMode.resetPassword;
        });
        _showMessage('تم إرسال كود الاستعادة السداسي ورابط التعيين إلى بريدك بنجاح');
      } else {
        _showMessage(data['message'] ?? 'لم يتم العثور على حساب بهذا البريد', isError: true);
      }
    } catch (e) {
      _showMessage('خطأ في إرسال طلب الاستعادة', isError: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  // 6. Reset Password Action
  Future<void> _submitResetPassword() async {
    final code = _resetCodeCtrl.text.trim();
    final newPass = _newPassCtrl.text.trim();
    final confirm = _confirmNewPassCtrl.text.trim();

    if (code.length != 6) {
      _showMessage('يرجى إدخال كود الاستعادة السداسي', isError: true);
      return;
    }

    if (newPass.length < 6) {
      _showMessage('كلمة المرور يجب ألا تقل عن 6 خانات', isError: true);
      return;
    }

    if (newPass != confirm) {
      _showMessage('تأكيد كلمة المرور غير متطابق', isError: true);
      return;
    }

    setState(() => _loading = true);
    try {
      final res = await http.post(
        Uri.parse('${AppConfig.baseUrl}/reset-password'),
        headers: {'Accept': 'application/json', 'Content-Type': 'application/json'},
        body: jsonEncode({
          'email': _pendingEmail,
          'code': code,
          'password': newPass,
          'password_confirmation': confirm,
        }),
      );

      final data = jsonDecode(res.body);
      if (res.statusCode == 200 && data['success'] == true) {
        await AppState.saveSession(data['token'], data['user']);
        if (mounted) {
          Navigator.pop(context);
          _showMessage('تمت إعادة تعيين كلمة المرور بنجاح وتم تسجيل دخولك!');
        }
      } else {
        _showMessage(data['message'] ?? 'كود الاستعادة غير صحيح أو انتهت صلاحيته', isError: true);
      }
    } catch (e) {
      _showMessage('خطأ في تعيين كلمة المرور', isError: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  // 7. Real In-App Google Sign-In (Native In-App Picker + In-App Browser Sheet fallback)
  Future<void> _openInAppGoogleAuth() async {
    if (_loading) return;
    setState(() => _loading = true);

    // No iOS OAuth client yet: the native SDK would fail, so use the web flow
    if (Platform.isIOS) {
      await _launchInAppGoogleOAuth();
      return;
    }

    try {
      await AppState.ensureGoogleInitialized();
      final account = await GoogleSignIn.instance.authenticate(
        scopeHint: const ['email', 'profile'],
      );

      final String? idToken = account.authentication.idToken;
      String? accessToken;
      if (idToken == null) {
        final authz = await account.authorizationClient.authorizationForScopes(
          const ['email', 'profile'],
        );
        accessToken = authz?.accessToken;
      }

      final success = await AppState.googleLogin(
        idToken: idToken,
        accessToken: accessToken,
        email: account.email,
        name: account.displayName ?? 'مستخدم Google',
        googleId: account.id,
        avatarUrl: account.photoUrl,
      );

      if (!mounted) return;
      if (success) {
        Navigator.of(context).pop();
        _showMessage('تم تسجيل الدخول بنجاح عبر حساب Google');
      } else {
        _showMessage('تعذر إكمال التحقق من حساب Google على الخادم', isError: true);
      }
    } on GoogleSignInException catch (e) {

 debugPrint('================================');
  debugPrint('GoogleSignInException Code: ${e.code}');
  debugPrint('GoogleSignInException Desc: ${e.description}');
  debugPrint('================================');


      //if (e.code == GoogleSignInExceptionCode.canceled) {
        // User dismissed the in-app Google account picker
        //if (mounted) setState(() => _loading = false);
        //return;
  // }
if (e.code == GoogleSignInExceptionCode.canceled &&
    (e.description?.contains('reauth failed') != true)) {

  if (mounted) setState(() => _loading = false);
  return;
}

      debugPrint('Native GoogleSignIn fallback (${e.code}): ${e.description}');
      await _launchInAppGoogleOAuth();
      return;
    } catch (e) {
      debugPrint('Native GoogleSignIn error, falling back to in-app OAuth: $e');
      await _launchInAppGoogleOAuth();
      return;
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _launchInAppGoogleOAuth() async {
    await _googleDeepLinkSub?.cancel();

    _googleDeepLinkSub = _appLinks.uriLinkStream.listen((Uri uri) async {
      if (uri.scheme == 'mazad' && uri.host == 'auth') {
        await _googleDeepLinkSub?.cancel();
        _googleDeepLinkSub = null;
        try {
          await closeInAppWebView();
        } catch (_) {}

        final token = uri.queryParameters['token'];
        final err = uri.queryParameters['error'];

        if (token != null && token.isNotEmpty) {
          final ok = await AppState.loginWithToken(token);
          if (!mounted) return;
          setState(() => _loading = false);
          if (ok) {
            Navigator.of(context).pop();
            _showMessage('تم تسجيل الدخول بنجاح عبر حساب Google');
          } else {
            _showMessage('تعذر تحميل بيانات الحساب بعد الدخول', isError: true);
          }
        } else {
          if (!mounted) return;
          setState(() => _loading = false);
          _showMessage(err ?? 'تعذر إتمام الدخول عبر Google', isError: true);
        }
      }
    });

    try {
      final authUri = Uri.parse('${AppConfig.host}/auth/google/redirect?mobile=1');
      final launched = await launchUrl(
        authUri,
        mode: LaunchMode.inAppBrowserView,
      );
      if (!launched && mounted) {
        setState(() => _loading = false);
        _showMessage('تعذر فتح نافذة تسجيل الدخول بحساب Google داخل التطبيق', isError: true);
      }
    } catch (e) {
      if (mounted) {
        setState(() => _loading = false);
        _showMessage('تعذر بدء تسجيل الدخول عبر Google: $e', isError: true);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Dialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 20),
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              // Dynamic Content by Mode
              if (_mode == AuthViewMode.login) _buildLoginView(),
              if (_mode == AuthViewMode.register) _buildRegisterView(),
              if (_mode == AuthViewMode.verifyEmail) _buildVerifyEmailView(),
              if (_mode == AuthViewMode.forgotPassword) _buildForgotPasswordView(),
              if (_mode == AuthViewMode.resetPassword) _buildResetPasswordView(),
            ],
          ),
        ),
      ),
    );
  }

  // --- View: Login ---
  Widget _buildLoginView() {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        const Text(
          'تسجيل الدخول',
          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18),
        ),
        const SizedBox(height: 4),
        const Text(
          'أهلاً بك مجدداً في صفقه Safqah',
          style: TextStyle(fontSize: 11, color: Colors.grey),
        ),
        const SizedBox(height: 16),

        // Google In-App Button
        OutlinedButton.icon(
          onPressed: _loading ? null : _openInAppGoogleAuth,
          icon: Image.network(
            'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c1/Google_%22G%22_logo.svg/480px-Google_%22G%22_logo.svg.png',
            height: 18,
            errorBuilder: (_, error, stack) => const Icon(Icons.g_mobiledata, color: Colors.blue),
          ),
          label: const Text(
            'المتابعة باستخدام Google (ضمن التطبيق)',
            style: TextStyle(fontWeight: FontWeight.bold, color: Colors.black87, fontSize: 12),
          ),
          style: OutlinedButton.styleFrom(
            minimumSize: const Size.fromHeight(42),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            side: BorderSide(color: Colors.grey.shade300),
          ),
        ),

        const SizedBox(height: 14),

        Row(
          children: [
            Expanded(child: Divider(color: Colors.grey.shade300)),
            const Padding(
              padding: EdgeInsets.symmetric(horizontal: 8),
              child: Text('أو عبر البريد الإلكتروني', style: TextStyle(fontSize: 11, color: Colors.grey)),
            ),
            Expanded(child: Divider(color: Colors.grey.shade300)),
          ],
        ),

        const SizedBox(height: 14),

        TextField(
          controller: _emailCtrl,
          keyboardType: TextInputType.emailAddress,
          decoration: InputDecoration(
            labelText: 'البريد الإلكتروني',
            prefixIcon: const Icon(Icons.email_outlined, size: 20),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),
        const SizedBox(height: 10),

        TextField(
          controller: _passCtrl,
          obscureText: _obscurePass,
          decoration: InputDecoration(
            labelText: 'كلمة المرور',
            prefixIcon: const Icon(Icons.lock_outline, size: 20),
            suffixIcon: IconButton(
              icon: Icon(_obscurePass ? Icons.visibility_off : Icons.visibility, size: 20),
              onPressed: () => setState(() => _obscurePass = !_obscurePass),
            ),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),

        Align(
          alignment: Alignment.centerLeft,
          child: TextButton(
            onPressed: () => setState(() => _mode = AuthViewMode.forgotPassword),
            style: TextButton.styleFrom(padding: EdgeInsets.zero),
            child: const Text('نسيت كلمة المرور؟', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.maroon)),
          ),
        ),

        const SizedBox(height: 6),

        ElevatedButton(
          onPressed: _loading ? null : _submitLogin,
          style: ElevatedButton.styleFrom(
            backgroundColor: AppColors.maroon,
            foregroundColor: Colors.white,
            minimumSize: const Size.fromHeight(44),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          ),
          child: _loading
              ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2))
              : const Text('تسجيل الدخول', style: TextStyle(fontWeight: FontWeight.bold)),
        ),

        const SizedBox(height: 8),

        TextButton(
          onPressed: () => setState(() => _mode = AuthViewMode.register),
          child: const Text('ليس لديك حساب؟ إنشاء حساب جديد مجاناً', style: TextStyle(fontSize: 12)),
        ),
      ],
    );
  }

  // --- View: Register ---
  Widget _buildRegisterView() {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        const Text(
          'إنشاء حساب جديد',
          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18),
        ),
        const SizedBox(height: 4),
        const Text(
          'انضم إلى آلاف البائعين والمشترين في صفقه Safqah',
          style: TextStyle(fontSize: 11, color: Colors.grey),
        ),
        const SizedBox(height: 14),

        // Google In-App Button
        OutlinedButton.icon(
          onPressed: _loading ? null : _openInAppGoogleAuth,
          icon: Image.network(
            'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c1/Google_%22G%22_logo.svg/480px-Google_%22G%22_logo.svg.png',
            height: 18,
            errorBuilder: (_, error, stack) => const Icon(Icons.g_mobiledata, color: Colors.blue),
          ),
          label: const Text(
            'التسجيل المباشر عبر Google (ضمن التطبيق)',
            style: TextStyle(fontWeight: FontWeight.bold, color: Colors.black87, fontSize: 11),
          ),
          style: OutlinedButton.styleFrom(
            minimumSize: const Size.fromHeight(40),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            side: BorderSide(color: Colors.grey.shade300),
          ),
        ),

        const SizedBox(height: 10),

        Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
          decoration: BoxDecoration(
            color: Colors.amber.shade50,
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: Colors.amber.shade200),
          ),
          child: const Row(
            children: [
              Icon(Icons.info_outline, color: Colors.amber, size: 16),
              SizedBox(width: 8),
              Expanded(
                child: Text(
                  'سيصلك كود تفعيل سداسي من info@ahmadinsights.online لإكمال التفعيل',
                  style: TextStyle(fontSize: 10, color: Colors.brown, fontWeight: FontWeight.bold),
                ),
              ),
            ],
          ),
        ),

        const SizedBox(height: 12),

        TextField(
          controller: _nameCtrl,
          decoration: InputDecoration(
            labelText: 'الاسم الكامل أو اسم المتجر *',
            prefixIcon: const Icon(Icons.person_outline, size: 20),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
            contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
          ),
        ),
        const SizedBox(height: 10),

        TextField(
          controller: _emailCtrl,
          keyboardType: TextInputType.emailAddress,
          decoration: InputDecoration(
            labelText: 'البريد الإلكتروني *',
            prefixIcon: const Icon(Icons.email_outlined, size: 20),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
            contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
          ),
        ),
        const SizedBox(height: 10),

        TextField(
          controller: _phoneCtrl,
          keyboardType: TextInputType.phone,
          decoration: InputDecoration(
            labelText: 'رقم الهاتف للتواصل *',
            prefixIcon: const Icon(Icons.phone_outlined, size: 20),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
            contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
          ),
        ),
        const SizedBox(height: 10),

        // Syrian Governorate Dropdown
        DropdownButtonFormField<String>(
          initialValue: _selectedGov,
          decoration: InputDecoration(
            labelText: 'المحافظة السورية',
            prefixIcon: const Icon(Icons.location_on_outlined, size: 20),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
            contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
          ),
          items: _governorates.map((gov) {
            return DropdownMenuItem<String>(
              value: gov,
              child: Text(gov, style: const TextStyle(fontSize: 13)),
            );
          }).toList(),
          onChanged: (val) {
            if (val != null) setState(() => _selectedGov = val);
          },
        ),
        const SizedBox(height: 10),

        TextField(
          controller: _passCtrl,
          obscureText: _obscurePass,
          decoration: InputDecoration(
            labelText: 'كلمة المرور *',
            prefixIcon: const Icon(Icons.lock_outline, size: 20),
            suffixIcon: IconButton(
              icon: Icon(_obscurePass ? Icons.visibility_off : Icons.visibility, size: 20),
              onPressed: () => setState(() => _obscurePass = !_obscurePass),
            ),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
            contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
          ),
        ),
        const SizedBox(height: 10),

        TextField(
          controller: _confirmPassCtrl,
          obscureText: _obscureConfirmPass,
          decoration: InputDecoration(
            labelText: 'تأكيد كلمة المرور *',
            prefixIcon: const Icon(Icons.lock_reset_outlined, size: 20),
            suffixIcon: IconButton(
              icon: Icon(_obscureConfirmPass ? Icons.visibility_off : Icons.visibility, size: 20),
              onPressed: () => setState(() => _obscureConfirmPass = !_obscureConfirmPass),
            ),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
            contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
          ),
        ),
        const SizedBox(height: 16),

        ElevatedButton(
          onPressed: _loading ? null : _submitRegister,
          style: ElevatedButton.styleFrom(
            backgroundColor: AppColors.maroon,
            foregroundColor: Colors.white,
            minimumSize: const Size.fromHeight(44),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          ),
          child: _loading
              ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2))
              : const Text('إنشاء الحساب وبدء التفعيل', style: TextStyle(fontWeight: FontWeight.bold)),
        ),

        const SizedBox(height: 8),

        TextButton(
          onPressed: () => setState(() => _mode = AuthViewMode.login),
          child: const Text('لديك حساب بالفعل؟ سجل دخولك', style: TextStyle(fontSize: 12)),
        ),
      ],
    );
  }

  // --- View: Verify 6-Digit Email Code ---
  Widget _buildVerifyEmailView() {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        const CircleAvatar(
          backgroundColor: Color(0xFFFFF1F2),
          radius: 28,
          child: Icon(Icons.mark_email_read_outlined, color: AppColors.maroon, size: 30),
        ),
        const SizedBox(height: 12),
        const Text(
          'تفعيل الحساب برمز التحقق',
          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18),
        ),
        const SizedBox(height: 6),
        Text(
          'أرسلنا رمز التحقق السداسي من: info@ahmadinsights.online إلى:\n$_pendingEmail',
          textAlign: TextAlign.center,
          style: const TextStyle(fontSize: 11, color: Colors.grey, height: 1.5),
        ),
        const SizedBox(height: 20),

        // 6-digit PIN Box
        TextField(
          controller: _verificationCodeCtrl,
          keyboardType: TextInputType.number,
          textAlign: TextAlign.center,
          maxLength: 6,
          style: const TextStyle(
            fontSize: 28,
            fontWeight: FontWeight.bold,
            letterSpacing: 14,
            color: AppColors.maroon,
          ),
          decoration: InputDecoration(
            hintText: '••••••',
            counterText: '',
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(14)),
            filled: true,
            fillColor: const Color(0xFFFFF1F2),
          ),
        ),
        const SizedBox(height: 16),

        ElevatedButton(
          onPressed: _loading ? null : _submitVerificationCode,
          style: ElevatedButton.styleFrom(
            backgroundColor: AppColors.maroon,
            foregroundColor: Colors.white,
            minimumSize: const Size.fromHeight(44),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          ),
          child: _loading
              ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2))
              : const Text('تأكيد الرمز وتفعيل الحساب', style: TextStyle(fontWeight: FontWeight.bold)),
        ),

        const SizedBox(height: 10),

        Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Text('لم يصلك الرمز؟', style: TextStyle(fontSize: 11, color: Colors.grey)),
            TextButton(
              onPressed: _loading ? null : _resendVerificationCode,
              child: const Text('إعادة إرسال كود جديد', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.maroon)),
            ),
          ],
        ),

        TextButton(
          onPressed: () => setState(() => _mode = AuthViewMode.login),
          child: const Text('العودة لتسجيل الدخول', style: TextStyle(fontSize: 11, color: Colors.grey)),
        ),
      ],
    );
  }

  // --- View: Forgot Password (Email Step) ---
  Widget _buildForgotPasswordView() {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        const CircleAvatar(
          backgroundColor: Color(0xFFFEF3C7),
          radius: 28,
          child: Icon(Icons.lock_reset, color: Colors.amber, size: 30),
        ),
        const SizedBox(height: 12),
        const Text(
          'استعادة كلمة المرور',
          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18),
        ),
        const SizedBox(height: 6),
        const Text(
          'أدخل بريدك الإلكتروني المسجل لنرسل لك كود الاستعادة السداسي ورابط التعيين',
          textAlign: TextAlign.center,
          style: TextStyle(fontSize: 11, color: Colors.grey),
        ),
        const SizedBox(height: 16),

        TextField(
          controller: _forgotEmailCtrl,
          keyboardType: TextInputType.emailAddress,
          decoration: InputDecoration(
            labelText: 'البريد الإلكتروني المسجل',
            prefixIcon: const Icon(Icons.email_outlined, size: 20),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),
        const SizedBox(height: 16),

        ElevatedButton(
          onPressed: _loading ? null : _submitForgotPassword,
          style: ElevatedButton.styleFrom(
            backgroundColor: AppColors.maroon,
            foregroundColor: Colors.white,
            minimumSize: const Size.fromHeight(44),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          ),
          child: _loading
              ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2))
              : const Text('إرسال كود ورابط الاستعادة', style: TextStyle(fontWeight: FontWeight.bold)),
        ),

        const SizedBox(height: 10),

        TextButton(
          onPressed: () => setState(() => _mode = AuthViewMode.login),
          child: const Text('العودة لتسجيل الدخول', style: TextStyle(fontSize: 12)),
        ),
      ],
    );
  }

  // --- View: Reset Password (Code + New Password Step) ---
  Widget _buildResetPasswordView() {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        const CircleAvatar(
          backgroundColor: Color(0xFFECFDF5),
          radius: 28,
          child: Icon(Icons.shield_outlined, color: Color(0xFF10B981), size: 30),
        ),
        const SizedBox(height: 12),
        const Text(
          'تعيين كلمة المرور الجديدة',
          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18),
        ),
        const SizedBox(height: 6),
        Text(
          'أدخل الكود السداسي المرسل من info@ahmadinsights.online وكلمة المرور الجديدة لـ:\n$_pendingEmail',
          textAlign: TextAlign.center,
          style: const TextStyle(fontSize: 11, color: Colors.grey, height: 1.4),
        ),
        const SizedBox(height: 16),

        TextField(
          controller: _resetCodeCtrl,
          keyboardType: TextInputType.number,
          textAlign: TextAlign.center,
          maxLength: 6,
          style: const TextStyle(fontSize: 22, fontWeight: FontWeight.bold, letterSpacing: 8, color: AppColors.maroon),
          decoration: InputDecoration(
            hintText: 'الكود السداسي',
            counterText: '',
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),
        const SizedBox(height: 10),

        TextField(
          controller: _newPassCtrl,
          obscureText: _obscurePass,
          decoration: InputDecoration(
            labelText: 'كلمة المرور الجديدة',
            prefixIcon: const Icon(Icons.lock_outline, size: 20),
            suffixIcon: IconButton(
              icon: Icon(_obscurePass ? Icons.visibility_off : Icons.visibility, size: 20),
              onPressed: () => setState(() => _obscurePass = !_obscurePass),
            ),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),
        const SizedBox(height: 10),

        TextField(
          controller: _confirmNewPassCtrl,
          obscureText: _obscureConfirmPass,
          decoration: InputDecoration(
            labelText: 'تأكيد كلمة المرور الجديدة',
            prefixIcon: const Icon(Icons.lock_reset_outlined, size: 20),
            suffixIcon: IconButton(
              icon: Icon(_obscureConfirmPass ? Icons.visibility_off : Icons.visibility, size: 20),
              onPressed: () => setState(() => _obscureConfirmPass = !_obscureConfirmPass),
            ),
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),
        const SizedBox(height: 16),

        ElevatedButton(
          onPressed: _loading ? null : _submitResetPassword,
          style: ElevatedButton.styleFrom(
            backgroundColor: AppColors.maroon,
            foregroundColor: Colors.white,
            minimumSize: const Size.fromHeight(44),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          ),
          child: _loading
              ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2))
              : const Text('حفظ كلمة المرور والدخول', style: TextStyle(fontWeight: FontWeight.bold)),
        ),

        const SizedBox(height: 8),

        TextButton(
          onPressed: () => setState(() => _mode = AuthViewMode.login),
          child: const Text('إلغاء والعودة لتسجيل الدخول', style: TextStyle(fontSize: 12)),
        ),
      ],
    );
  }
}


// ---------------------------------------------------------------------------------
// Categories Drawer with Real-Time Search & Subcategory Accordion
// ---------------------------------------------------------------------------------
class CategoriesDrawer extends StatefulWidget {
  final List<dynamic> categories;
  final Function(Map<String, dynamic> category, int? subId) onSelectCategory;

  const CategoriesDrawer({
    super.key,
    required this.categories,
    required this.onSelectCategory,
  });

  @override
  State<CategoriesDrawer> createState() => _CategoriesDrawerState();
}

class _CategoriesDrawerState extends State<CategoriesDrawer> {
  final TextEditingController _searchCtrl = TextEditingController();
  String _filter = '';

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final filteredCategories = widget.categories.where((cat) {
      if (_filter.isEmpty) return true;
      final name = (cat['name_ar'] ?? '').toString().toLowerCase();
      if (name.contains(_filter)) return true;
      final subs = cat['subcategories'] as List<dynamic>? ?? [];
      return subs.any((s) => (s['name_ar'] ?? '').toString().toLowerCase().contains(_filter));
    }).toList();

    return Drawer(
      child: Column(
        children: [
          Container(
            padding: const EdgeInsets.fromLTRB(16, 45, 16, 16),
            color: AppColors.maroon,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(6),
                          decoration: BoxDecoration(
                            color: Colors.white24,
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: const Icon(Icons.grid_view_rounded, color: AppColors.amber, size: 22),
                        ),
                        const SizedBox(width: 10),
                        const Text(
                          'أقسام وفروع صفقه Safqah',
                          style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 16),
                        ),
                      ],
                    ),
                    IconButton(
                      icon: const Icon(Icons.close_rounded, color: Colors.white),
                      onPressed: () => Navigator.pop(context),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Container(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: TextField(
                    controller: _searchCtrl,
                    onChanged: (val) => setState(() => _filter = val.trim().toLowerCase()),
                    decoration: const InputDecoration(
                      hintText: 'ابحث عن قسم أو فرع محدد...',
                      hintStyle: TextStyle(fontSize: 12, color: Colors.grey),
                      prefixIcon: Icon(Icons.search_rounded, color: Colors.grey, size: 18),
                      border: InputBorder.none,
                      contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    ),
                  ),
                ),
              ],
            ),
          ),
          Expanded(
            child: ListView.builder(
              padding: const EdgeInsets.symmetric(vertical: 6),
              itemCount: filteredCategories.length,
              itemBuilder: (context, index) {
                final cat = filteredCategories[index];
                final subs = cat['subcategories'] as List<dynamic>? ?? [];
                return ExpansionTile(
                  leading: Container(
                    padding: const EdgeInsets.all(6),
                    decoration: BoxDecoration(
                      color: AppColors.maroon.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Icon(Icons.folder_outlined, color: AppColors.maroon, size: 20),
                  ),
                  title: Text(
                    cat['name_ar'] ?? '',
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                  ),
                  children: [
                    ListTile(
                      contentPadding: const EdgeInsets.only(right: 36, left: 16),
                      title: const Text('كافة إعلانات هذا القسم', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppColors.maroon)),
                      trailing: const Icon(Icons.arrow_back_ios_new, size: 12, color: AppColors.maroon),
                      onTap: () {
                        Navigator.pop(context);
                        widget.onSelectCategory(cat, null);
                      },
                    ),
                    ...subs.map((s) {
                      return ListTile(
                        contentPadding: const EdgeInsets.only(right: 36, left: 16),
                        title: Text(s['name_ar'] ?? '', style: const TextStyle(fontSize: 12)),
                        trailing: const Icon(Icons.arrow_back_ios_new, size: 12, color: Colors.grey),
                        onTap: () {
                          Navigator.pop(context);
                          widget.onSelectCategory(cat, s['id']);
                        },
                      );
                    }),
                  ],
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}

// ---------------------------------------------------------------------------------
// More Menu Bottom Sheet (...)
// ---------------------------------------------------------------------------------
class MoreMenuSheet extends StatelessWidget {
  final VoidCallback onStateChange;
  final void Function(Widget page) onOpenPage;
  final VoidCallback onOpenCreate;
  final VoidCallback onOpenPrivacy;
  final VoidCallback onOpenNotifications;
  final VoidCallback onOpenSupport;
  final VoidCallback onRequireAuth;

  const MoreMenuSheet({
    super.key,
    required this.onStateChange,
    required this.onOpenPage,
    required this.onOpenCreate,
    required this.onOpenPrivacy,
    required this.onOpenNotifications,
    required this.onOpenSupport,
    required this.onRequireAuth,
  });

  void _showHelpDialog(BuildContext context) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Row(
          children: [
            Icon(Icons.help_center_rounded, color: AppColors.maroon),
            SizedBox(width: 8),
            Text('مركز المساعدة والدعم', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
          ],
        ),
        content: const Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('كيف أبيع أو أعرض سلعتي؟', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
            SizedBox(height: 4),
            Text('اضغط على زر (+) أضف إعلان من الشريط السفلي، املأ المواصفات والسعر والمحافظة السورية والصور، ثم انشر فوراً.', style: TextStyle(fontSize: 12, color: Colors.black87)),
            Divider(height: 20),
            Text('كيف أتابع البائعين المفضلين؟', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
            SizedBox(height: 4),
            Text('في صفحة أي سلعة، اضغط زر (متابعة صاحب الإعلان) لتصلك إشعارات وتنبيهات فور نشر أي جديد.', style: TextStyle(fontSize: 12, color: Colors.black87)),
            Divider(height: 20),
            Text('للتواصل مع فريق صفقه Safqah:', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
            SizedBox(height: 4),
            Text('واتساب: 97470106555+\nالبريد: info@ahmadinsights.online\nبريد بديل: ahmad19ali87@gmail.com', style: TextStyle(fontSize: 12, color: AppColors.maroon)),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('إغلاق')),
        ],
      ),
    );
  }

  void _showLanguageDialog(BuildContext context) {
    showDialog(
      context: context,
      builder: (ctx) => SimpleDialog(
        title: const Text('اختر لغة التطبيق / Choose Language', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
        children: [
          SimpleDialogOption(
            onPressed: () => Navigator.pop(ctx),
            child: const Row(
              children: [
                Icon(Icons.check_circle, color: AppColors.maroon, size: 18),
                SizedBox(width: 10),
                Text('العربية (سوريا)', style: TextStyle(fontWeight: FontWeight.bold)),
              ],
            ),
          ),
          SimpleDialogOption(
            onPressed: () {
              Navigator.pop(ctx);
              ScaffoldMessenger.of(context).showSnackBar(
                const SnackBar(content: Text('تم تفعيل اللغة الإنجليزية')),
              );
            },
            child: const Row(
              children: [
                Icon(Icons.radio_button_unchecked, color: Colors.grey, size: 18),
                SizedBox(width: 10),
                Text('English (US)'),
              ],
            ),
          ),
        ],
      ),
    );
  }

  void _showShareDialog(BuildContext context) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Row(
          children: [
            Icon(Icons.share_rounded, color: AppColors.maroon),
            SizedBox(width: 8),
            Text('مشاركة تطبيق صفقه Safqah', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('شارك رابط المنصة مع أصدقائك وتجار سوريا عبر واتساب أو تليغرام أو فيسبوك:', style: TextStyle(fontSize: 12)),
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(color: Colors.grey.shade100, borderRadius: BorderRadius.circular(8)),
              child: SelectableText(Platform.isIOS ? AppConfig.liveHost : '${AppConfig.liveHost}/download/android', style: const TextStyle(fontWeight: FontWeight.bold, color: Colors.blue, fontSize: 12)),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () {
              Navigator.pop(ctx);
              ScaffoldMessenger.of(context).showSnackBar(
                const SnackBar(content: Text('تم نسخ رابط التطبيق')),
              );
            },
            child: const Text('نسخ الرابط'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx),
            style: ElevatedButton.styleFrom(backgroundColor: AppColors.maroon, foregroundColor: Colors.white),
            child: const Text('تم'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: const BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 40,
              height: 4,
              decoration: BoxDecoration(color: Colors.grey.shade300, borderRadius: BorderRadius.circular(2)),
            ),
            const SizedBox(height: 16),

            // Profile banner or Login prompt
            InkWell(
              onTap: () {
                Navigator.pop(context);
                if (AppState.isLoggedIn) {
                  onOpenPage(const UserDashboardScreen());
                } else {
                  onRequireAuth();
                }
              },
              borderRadius: BorderRadius.circular(16),
              child: Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    colors: [AppColors.maroon, AppColors.maroonDark],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                  borderRadius: BorderRadius.circular(16),
                ),
                child: Row(
                  children: [
                    CircleAvatar(
                      radius: 24,
                      backgroundColor: Colors.white24,
                      child: Icon(
                        AppState.isLoggedIn ? Icons.person_rounded : Icons.lock_open_rounded,
                        color: Colors.white,
                        size: 26,
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            AppState.isLoggedIn ? (AppState.user?['name'] ?? 'حسابي الشخصي') : 'مرحباً بك في صفقه Safqah',
                            style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 14),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            AppState.isLoggedIn ? 'عرض لوحة التحكم وإعلاناتك ومبيعاتك' : 'سجل الدخول لعرض سلعك وحفظ إعلاناتك المفضلة',
                            style: const TextStyle(color: Colors.white70, fontSize: 11),
                          ),
                        ],
                      ),
                    ),
                    const Icon(Icons.arrow_back_ios_new, color: Colors.white70, size: 14),
                  ],
                ),
              ),
            ),

            const SizedBox(height: 16),

            // Quick Links Grid
            Row(
              children: [
                _buildQuickAction(
                  context,
                  icon: Icons.add_circle_outline_rounded,
                  color: AppColors.emerald,
                  title: 'أضف إعلان',
                  onTap: () {
                    Navigator.pop(context);
                    onOpenCreate();
                  },
                ),
                const SizedBox(width: 8),
                _buildQuickAction(
                  context,
                  icon: Icons.inventory_2_outlined,
                  color: AppColors.maroon,
                  title: 'إعلاناتي',
                  onTap: () {
                    Navigator.pop(context);
                    if (AppState.isLoggedIn) {
                      onOpenPage(const MyListingsScreen());
                    } else {
                      onRequireAuth();
                    }
                  },
                ),
                const SizedBox(width: 8),
                _buildQuickAction(
                  context,
                  icon: Icons.workspace_premium_outlined,
                  color: AppColors.amber,
                  title: 'إعلانات مميزة',
                  onTap: () {
                    Navigator.pop(context);
                    onOpenPage(const FeaturedListingsScreen());
                  },
                ),
                const SizedBox(width: 8),
                _buildQuickAction(
                  context,
                  icon: Icons.favorite_border_rounded,
                  color: Colors.redAccent,
                  title: 'المفضلة',
                  onTap: () {
                    Navigator.pop(context);
                    if (AppState.isLoggedIn) {
                      onOpenPage(const FavoritesScreen());
                    } else {
                      onRequireAuth();
                    }
                  },
                ),
              ],
            ),

            const Divider(height: 28),

            // Menu Items
            _buildMenuItem(
              icon: Icons.notifications_active_rounded,
              color: Colors.amber.shade800,
              title: 'التنبيهات وإشعارات الإدارة',
              subtitle: 'استعرض أحدث التعميمات وتنبيهات البائعين',
              onTap: () {
                Navigator.pop(context);
                onOpenNotifications();
              },
            ),
            _buildMenuItem(
              icon: Icons.support_agent_rounded,
              color: Colors.green.shade700,
              title: 'تذاكر الدعم الفني',
              subtitle: 'افتح تذكرة وتابع رد الإدارة',
              onTap: () {
                Navigator.pop(context);
                onOpenSupport();
              },
            ),
            if (AppState.isLoggedIn)
              _buildMenuItem(
                icon: Icons.block_rounded,
                color: Colors.blueGrey,
                title: 'المستخدمون المحظورون',
                subtitle: 'إدارة قائمة الحظر',
                onTap: () {
                  Navigator.pop(context);
                  onOpenPage(BlockedUsersScreen(
                    api: SupportApi(baseUrl: AppConfig.baseUrl, headers: AppState.authHeaders),
                  ));
                },
              ),
            _buildMenuItem(
              icon: Icons.help_outline_rounded,
              color: AppColors.blue,
              title: 'مركز المساعدة والأسئلة الشائعة',
              subtitle: 'دليل الاستخدام والأمان وطرق إتمام الصفقات',
              onTap: () => _showHelpDialog(context),
            ),
            _buildMenuItem(
              icon: Icons.translate_rounded,
              color: Colors.purple,
              title: 'تغيير اللغة (Language)',
              subtitle: 'العربية / English',
              onTap: () => _showLanguageDialog(context),
            ),
            _buildMenuItem(
              icon: Icons.share_rounded,
              color: Colors.teal,
              title: 'شارك البرنامج',
              subtitle: 'شارك التطبيق مع أصدقائك وزملائك',
              onTap: () => _showShareDialog(context),
            ),
            _buildMenuItem(
              icon: Icons.security_rounded,
              color: Colors.blueGrey,
              title: 'سياسة الخصوصية والشروط والمطور',
              subtitle: 'المطور: ${AppConfig.developerName} — ${AppConfig.developerUrl.replaceAll('https://', '')}',
              onTap: () {
                Navigator.pop(context);
                onOpenPrivacy();
              },
            ),

            const SizedBox(height: 10),

            // Developer Attribution Pill
            InkWell(
              onTap: () async {
                final uri = Uri.tryParse(AppConfig.developerUrl);
                if (uri != null) {
                  await launchUrl(uri, mode: LaunchMode.externalApplication);
                }
              },
              borderRadius: BorderRadius.circular(12),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                decoration: BoxDecoration(
                  color: AppColors.slateBg,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: Colors.grey.shade200),
                ),
                child: Row(
                  children: [
                    Icon(Icons.code_rounded, color: AppColors.maroon, size: 20),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'المطور: ${AppConfig.developerName}',
                            style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12),
                          ),
                          Text(
                            AppConfig.developerUrl,
                            style: TextStyle(color: AppColors.blue, fontSize: 11, fontWeight: FontWeight.w600),
                          ),
                        ],
                      ),
                    ),
                    Icon(Icons.open_in_new_rounded, size: 16, color: Colors.grey.shade600),
                  ],
                ),
              ),
            ),

            const SizedBox(height: 8),

            // App Version Pill inside Settings
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
              decoration: BoxDecoration(
                color: Colors.grey.shade100,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: Colors.grey.shade200),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Row(
                    children: [
                      Icon(Icons.verified_outlined, color: AppColors.emerald, size: 18),
                      const SizedBox(width: 8),
                      const Text(
                        'إصدار التطبيق',
                        style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12),
                      ),
                    ],
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: Colors.grey.shade300),
                    ),
                    child: Text(
                      'v${AppConfig.appVersion}',
                      style: TextStyle(
                        color: AppColors.maroon,
                        fontWeight: FontWeight.w900,
                        fontSize: 11,
                      ),
                      textDirection: TextDirection.ltr,
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 14),

            // Login / Logout Toggle Button
            ElevatedButton.icon(
              onPressed: () async {
                Navigator.pop(context);
                if (AppState.isLoggedIn) {
                  await AppState.logout();
                  onStateChange();
                } else {
                  onRequireAuth();
                }
              },
              icon: Icon(AppState.isLoggedIn ? Icons.logout_rounded : Icons.login_rounded),
              label: Text(AppState.isLoggedIn ? 'تسجيل الخروج من الحساب' : 'تسجيل الدخول / إنشاء حساب جديد'),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppState.isLoggedIn ? Colors.red.shade700 : AppColors.maroon,
                foregroundColor: Colors.white,
                minimumSize: const Size.fromHeight(46),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildQuickAction(
    BuildContext context, {
    required IconData icon,
    required Color color,
    required String title,
    required VoidCallback onTap,
  }) {
    return Expanded(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 4),
          decoration: BoxDecoration(
            color: color.withValues(alpha: 0.08),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: color.withValues(alpha: 0.2)),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(icon, color: color, size: 24),
              const SizedBox(height: 6),
              Text(
                title,
                textAlign: TextAlign.center,
                style: TextStyle(color: color, fontWeight: FontWeight.bold, fontSize: 11),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildMenuItem({
    required IconData icon,
    required Color color,
    required String title,
    required String subtitle,
    required VoidCallback onTap,
  }) {
    return ListTile(
      contentPadding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
      leading: Container(
        padding: const EdgeInsets.all(8),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.1),
          borderRadius: BorderRadius.circular(10),
        ),
        child: Icon(icon, color: color, size: 20),
      ),
      title: Text(title, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
      subtitle: Text(subtitle, style: const TextStyle(fontSize: 11, color: Colors.grey)),
      trailing: const Icon(Icons.arrow_back_ios_new, size: 14, color: Colors.grey),
      onTap: onTap,
    );
  }
}

// ---------------------------------------------------------------------------------
// Dedicated My Listings Screen
// ---------------------------------------------------------------------------------
class MyListingsScreen extends StatefulWidget {
  const MyListingsScreen({super.key});

  @override
  State<MyListingsScreen> createState() => _MyListingsScreenState();
}

class _MyListingsScreenState extends State<MyListingsScreen> {
  List<dynamic> _listings = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _fetchMyListings();
  }

  Future<void> _fetchMyListings() async {
    setState(() => _isLoading = true);
    try {
      final res = await http.get(
        Uri.parse('${AppConfig.baseUrl}/my-listings'),
        headers: AppState.authHeaders,
      );
      if (res.statusCode == 200) {
        final data = jsonDecode(res.body);
        final dynamic rawList = data['data'];
        setState(() {
          if (rawList is List) {
            _listings = rawList;
          } else if (rawList is Map && rawList['data'] is List) {
            _listings = rawList['data'];
          } else {
            _listings = [];
          }
        });
      }
    } catch (e) {
      debugPrint('Fetch error: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _toggleSold(int id) async {
    try {
      final res = await http.post(
        Uri.parse('${AppConfig.baseUrl}/listings/$id/sold'),
        headers: AppState.authHeaders,
      );
      if (res.statusCode == 200) {
        _fetchMyListings();
      }
    } catch (e) {
      debugPrint('Sold error: $e');
    }
  }

  Future<void> _deleteListing(int id) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('تأكيد حذف الإعلان', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
        content: const Text('هل أنت متأكد من حذف هذا الإعلان نهائياً من حسابك؟ لا يمكن التراجع عن هذه الخطوة.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('إلغاء')),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red, foregroundColor: Colors.white),
            child: const Text('حذف نهائي'),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      try {
        final res = await http.delete(
          Uri.parse('${AppConfig.baseUrl}/listings/$id'),
          headers: AppState.authHeaders,
        );
        if (res.statusCode == 200) {
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(content: Text('تم حذف الإعلان بنجاح')),
            );
          }
          _fetchMyListings();
        }
      } catch (e) {
        debugPrint('Delete error: $e');
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      color: AppColors.slateBg,
      child: Column(
        children: [
          ShellSubHeader(
            title: 'إعلاناتي وسلعي المعروضة',
            actions: [
              IconButton(
                icon: Icon(Icons.add_rounded, color: AppColors.maroon),
                tooltip: 'أضف إعلان جديد',
                onPressed: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => const CreateListingScreen()),
                  ).then((_) => _fetchMyListings());
                },
              ),
            ],
          ),
          Expanded(
            child: _isLoading
                ? const ListingsFeedShimmer(itemCount: 4)
                : _listings.isEmpty
                    ? Center(
                        child: Padding(
                          padding: const EdgeInsets.all(24),
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              const Icon(Icons.inventory_2_outlined, size: 64, color: Colors.grey),
                              const SizedBox(height: 12),
                              const Text('ليس لديك أي إعلانات منشورة حتى الآن', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
                              const SizedBox(height: 6),
                              const Text('ابدأ بعرض سيارتك، عقارك، هاتفك، أو طلبك مجاناً الآن في سوريا', textAlign: TextAlign.center, style: TextStyle(fontSize: 12, color: Colors.grey)),
                              const SizedBox(height: 16),
                              ElevatedButton.icon(
                                onPressed: () {
                                  Navigator.push(
                                    context,
                                    MaterialPageRoute(builder: (_) => const CreateListingScreen()),
                                  ).then((_) => _fetchMyListings());
                                },
                                icon: const Icon(Icons.add),
                                label: const Text('أضف إعلانك الأول الآن'),
                                style: ElevatedButton.styleFrom(backgroundColor: AppColors.maroon, foregroundColor: Colors.white),
                              ),
                            ],
                          ),
                        ),
                      )
                    : ListView.builder(
                        padding: const EdgeInsets.all(16),
                        itemCount: _listings.length,
                        itemBuilder: (context, index) {
                    final item = _listings[index];
                    final isSold = item['is_sold'] == true;
                    final images = item['images'] as List<dynamic>? ?? [];
                    String imgUrl = 'https://images.unsplash.com/photo-1584438784894-089d6a62b8fa?auto=format&fit=crop&w=400&q=80';
                    if (images.isNotEmpty && images[0]['image_path'] != null) {
                      imgUrl = AppConfig.resolveUrl(images[0]['image_path'].toString());
                    }

                    return Container(
                      margin: const EdgeInsets.only(bottom: 12),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: Colors.grey.shade200),
                        boxShadow: [
                          BoxShadow(color: Colors.black.withValues(alpha: 0.02), blurRadius: 6, offset: const Offset(0, 2)),
                        ],
                      ),
                      child: Column(
                        children: [
                          Padding(
                            padding: const EdgeInsets.all(12),
                            child: Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                ClipRRect(
                                  borderRadius: BorderRadius.circular(10),
                                  child: Image.network(
                                    imgUrl,
                                    width: 70,
                                    height: 70,
                                    fit: BoxFit.cover,
                                    errorBuilder: (context, error, stackTrace) => Container(
                                      width: 70,
                                      height: 70,
                                      color: Colors.grey.shade200,
                                      child: const Icon(Icons.image, color: Colors.grey),
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        item['title'] ?? '',
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        '${item['price']} ${item['currency'] == 'USD' ? '\$' : 'ل.س'}',
                                        style: TextStyle(color: AppColors.maroon, fontWeight: FontWeight.bold, fontSize: 14),
                                      ),
                                      const SizedBox(height: 4),
                                      Row(
                                        children: [
                                          if (item['status'] == 'pending')
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                              decoration: BoxDecoration(
                                                color: Colors.amber.shade100,
                                                borderRadius: BorderRadius.circular(4),
                                                border: Border.all(color: Colors.amber.shade400),
                                              ),
                                              child: Text(
                                                'قيد المراجعة ⏳',
                                                style: TextStyle(
                                                  fontSize: 10,
                                                  fontWeight: FontWeight.bold,
                                                  color: Colors.amber.shade900,
                                                ),
                                              ),
                                            )
                                          else if (item['status'] == 'rejected' || item['status'] == 'hidden')
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                              decoration: BoxDecoration(
                                                color: Colors.red.shade100,
                                                borderRadius: BorderRadius.circular(4),
                                                border: Border.all(color: Colors.red.shade400),
                                              ),
                                              child: Text(
                                                'مرفوض/مخفي ⚠️',
                                                style: TextStyle(
                                                  fontSize: 10,
                                                  fontWeight: FontWeight.bold,
                                                  color: Colors.red.shade900,
                                                ),
                                              ),
                                            )
                                          else
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                              decoration: BoxDecoration(
                                                color: isSold ? Colors.red.shade100 : Colors.green.shade100,
                                                borderRadius: BorderRadius.circular(4),
                                              ),
                                              child: Text(
                                                isSold ? 'تم البيع وإغلاق الطلب ✅' : 'معروض نشط 🟢',
                                                style: TextStyle(
                                                  fontSize: 10,
                                                  fontWeight: FontWeight.bold,
                                                  color: isSold ? Colors.red.shade900 : Colors.green.shade900,
                                                ),
                                              ),
                                            ),
                                          if (item['is_featured'] == true) ...[
                                            const SizedBox(width: 6),
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                              decoration: BoxDecoration(
                                                color: AppColors.amber.withValues(alpha: 0.2),
                                                borderRadius: BorderRadius.circular(4),
                                              ),
                                              child: const Text('مميز VIP ⭐', style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: Colors.brown)),
                                            ),
                                          ],
                                        ],
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const Divider(height: 1),
                          // Action Row
                          Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                            child: Row(
                              children: [
                                Expanded(
                                  child: OutlinedButton.icon(
                                    onPressed: () => _toggleSold(item['id']),
                                    icon: Icon(isSold ? Icons.replay : Icons.check_circle_outline, size: 14),
                                    label: Text(isSold ? 'إعادة العرض' : 'تمييز تم البيع', style: const TextStyle(fontSize: 11)),
                                    style: OutlinedButton.styleFrom(
                                      foregroundColor: isSold ? AppColors.emerald : Colors.brown,
                                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 4),
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 8),
                                Expanded(
                                  child: OutlinedButton.icon(
                                    onPressed: () {
                                      Navigator.push(
                                        context,
                                        MaterialPageRoute(builder: (_) => EditListingScreen(listing: item)),
                                      ).then((_) => _fetchMyListings());
                                    },
                                    icon: const Icon(Icons.edit_rounded, size: 14),
                                    label: const Text('تعديل', style: TextStyle(fontSize: 11)),
                                    style: OutlinedButton.styleFrom(
                                      foregroundColor: AppColors.blue,
                                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 4),
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 8),
                                IconButton(
                                  icon: const Icon(Icons.delete_outline_rounded, color: Colors.red, size: 18),
                                  tooltip: 'حذف الإعلان',
                                  onPressed: () => _deleteListing(item['id']),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    );
                  },
                ),
          ),
        ],
      ),
    );
  }
}

// ---------------------------------------------------------------------------------
// Edit Listing Screen with Image Removal & Update PUT API
// ---------------------------------------------------------------------------------
class EditListingScreen extends StatefulWidget {
  final Map<String, dynamic> listing;

  const EditListingScreen({super.key, required this.listing});

  @override
  State<EditListingScreen> createState() => _EditListingScreenState();
}

class _EditListingScreenState extends State<EditListingScreen> {
  final _titleController = TextEditingController();
  final _priceController = TextEditingController();
  final _descController = TextEditingController();
  final _districtController = TextEditingController();
  final _streetController = TextEditingController();
  final _phoneController = TextEditingController();

  late String _listingType;
  late String _condition;
  late String _currency;
  int? _selectedCategoryId;
  int? _selectedSubcategoryId;
  int? _selectedGovernorateId;
  int? _selectedRegionId;

  List<dynamic> _categories = [];
  List<dynamic> _governorates = [];
  List<dynamic> _regions = [];
  List<dynamic> _existingImages = [];
  final List<int> _deleteImageIds = [];
  final ImagePicker _imagePicker = ImagePicker();
  final List<XFile> _newImages = [];
  bool _isLoading = false;

  @override
  void initState() {
    super.initState();
    final l = widget.listing;
    _titleController.text = l['title'] ?? '';
    _priceController.text = l['price']?.toString() ?? '';
    _descController.text = l['description'] ?? '';
    _districtController.text = l['district_name'] ?? l['district']?['name_ar'] ?? '';
    _streetController.text = l['street_address'] ?? '';
    _phoneController.text = l['phone'] ?? '';

    _listingType = l['listing_type'] ?? 'sale';
    _condition = l['condition'] ?? 'used';
    _currency = l['currency'] ?? 'SYP';
    _selectedCategoryId = l['category_id'] is int ? l['category_id'] : int.tryParse(l['category_id']?.toString() ?? '');
    _selectedSubcategoryId = l['subcategory_id'] is int ? l['subcategory_id'] : int.tryParse(l['subcategory_id']?.toString() ?? '');
    _selectedGovernorateId = l['governorate_id'] is int ? l['governorate_id'] : int.tryParse(l['governorate_id']?.toString() ?? '');
    _selectedRegionId = l['region_id'] is int ? l['region_id'] : int.tryParse(l['region_id']?.toString() ?? '');

    _existingImages = List.from(l['images'] ?? []);
    _loadMetadata();
  }

  Future<void> _loadMetadata() async {
    try {
      final catRes = await http.get(Uri.parse('${AppConfig.baseUrl}/categories'));
      final locRes = await http.get(Uri.parse('${AppConfig.baseUrl}/locations'));
      if (catRes.statusCode == 200 && locRes.statusCode == 200) {
        setState(() {
          _categories = jsonDecode(catRes.body)['data'] ?? [];
          _governorates = jsonDecode(locRes.body)['data'] ?? [];
        });
        if (_selectedGovernorateId != null) {
          final gov = _governorates.firstWhere((g) => g['id'] == _selectedGovernorateId, orElse: () => null);
          if (gov != null && gov['regions'] != null) {
            setState(() {
              _regions = gov['regions'];
            });
          }
        }
      }
    } catch (e) {
      debugPrint('Metadata error: $e');
    }
  }

  void _onGovernorateChanged(int? govId) {
    setState(() {
      _selectedGovernorateId = govId;
      _selectedRegionId = null;
      _regions = [];
    });
    if (govId != null) {
      final gov = _governorates.firstWhere((g) => g['id'] == govId, orElse: () => null);
      if (gov != null && gov['regions'] != null) {
        setState(() {
          _regions = gov['regions'];
        });
      }
    }
  }

  Future<void> _saveChanges() async {
    if (_titleController.text.trim().isEmpty ||
        _priceController.text.trim().isEmpty ||
        _descController.text.trim().isEmpty ||
        _selectedCategoryId == null ||
        _selectedGovernorateId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('يرجى ملء كافة الحقول الأساسية')),
      );
      return;
    }

    setState(() => _isLoading = true);
    try {
      final request = http.MultipartRequest(
        'POST',
        Uri.parse('${AppConfig.baseUrl}/listings/${widget.listing['id']}'),
      );
      request.headers.addAll({
        'Accept': 'application/json',
        if (AppState.token != null) 'Authorization': 'Bearer ${AppState.token}',
      });

      request.fields['_method'] = 'PUT';
      request.fields['title'] = _titleController.text.trim();
      request.fields['category_id'] = _selectedCategoryId.toString();
      if (_selectedSubcategoryId != null) {
        request.fields['subcategory_id'] = _selectedSubcategoryId.toString();
      }
      request.fields['listing_type'] = _listingType;
      request.fields['condition'] = _condition;
      request.fields['price'] = _priceController.text.trim();
      request.fields['currency'] = _currency;
      request.fields['description'] = _descController.text.trim();
      request.fields['governorate_id'] = _selectedGovernorateId.toString();
      if (_selectedRegionId != null) {
        request.fields['region_id'] = _selectedRegionId.toString();
      }
      request.fields['district_name'] = _districtController.text.trim();
      request.fields['street_address'] = _streetController.text.trim();
      request.fields['phone'] = _phoneController.text.trim();

      for (int i = 0; i < _deleteImageIds.length; i++) {
        request.fields['delete_image_ids[$i]'] = _deleteImageIds[i].toString();
      }
      for (int i = 0; i < _newImages.length; i++) {
        request.files.add(await http.MultipartFile.fromPath(
          'images[$i]',
          _newImages[i].path,
        ));
      }

      final streamedRes = await request.send();
      final res = await http.Response.fromStream(streamedRes);

      if (res.statusCode == 200) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('تم حفظ التعديلات بنجاح')),
          );
          Navigator.pop(context, true);
        }
      } else {
        String errMsg = 'فشل حفظ التعديلات';
        try {
          final err = jsonDecode(res.body);
          if (err is Map) {
            if (err['errors'] is Map && (err['errors'] as Map).isNotEmpty) {
              final firstErr = (err['errors'] as Map).values.first;
              if (firstErr is List && firstErr.isNotEmpty) {
                errMsg = firstErr.first.toString();
              }
            } else if (err['message'] != null) {
              errMsg = err['message'].toString();
            }
          }
        } catch (_) {}
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(errMsg)),
          );
        }
      }
    } catch (e) {
      debugPrint('Save error: $e');
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('حدث خطأ أثناء الاتصال بالخادم')),
        );
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  int get _totalImagesCount => _existingImages.length + _newImages.length;

  Future<void> _pickImagesFromGallery() async {
    if (_totalImagesCount >= 10) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('الحد الأقصى هو 10 صور للإعلان الواحد')),
      );
      return;
    }
    try {
      final List<XFile> picked = await _imagePicker.pickMultiImage(
        imageQuality: 85,
        maxWidth: 1920,
        maxHeight: 1920,
      );
      if (picked.isEmpty) return;

      int skipped = 0;
      setState(() {
        for (final file in picked) {
          if (_totalImagesCount >= 10) {
            skipped++;
            continue;
          }
          if (!_newImages.any((e) => e.path == file.path)) {
            _newImages.add(file);
          }
        }
      });

      if (skipped > 0 && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('تم اختيار الحد الأقصى (10 صور) وتجاهل الباقي')),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('تعذر اختيار الصور من المعرض: $e')),
        );
      }
    }
  }

  Future<void> _pickImageFromCamera() async {
    if (_totalImagesCount >= 10) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('الحد الأقصى هو 10 صور للإعلان الواحد')),
      );
      return;
    }
    try {
      final XFile? photo = await _imagePicker.pickImage(
        source: ImageSource.camera,
        imageQuality: 85,
        maxWidth: 1920,
        maxHeight: 1920,
      );
      if (photo != null) {
        setState(() => _newImages.add(photo));
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('تعذر التقاط الصورة بالكاميرا: $e')),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final selectedCat = _categories.firstWhere((c) => c['id'] == _selectedCategoryId, orElse: () => {});
    final subcategories = selectedCat['subcategories'] as List<dynamic>? ?? [];

    return Container(
      color: AppColors.slateBg,
      child: Column(
        children: [
          const ShellSubHeader(title: 'تعديل بيانات الإعلان'),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
          // Title
          TextField(
            controller: _titleController,
            decoration: InputDecoration(
              labelText: 'عنوان الإعلان *',
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
            ),
          ),
          const SizedBox(height: 14),

          // Listing Type: sale, wanted, rent, rent_wanted
          const Text('نوع الإعلان والغرض *', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
          const SizedBox(height: 6),
          Row(
            children: [
              Expanded(
                child: ChoiceChip(
                  label: const Text('🏷️ معروض للبيع'),
                  selected: _listingType == 'sale',
                  selectedColor: AppColors.maroon,
                  labelStyle: TextStyle(color: _listingType == 'sale' ? Colors.white : Colors.black87, fontSize: 11),
                  onSelected: (_) => setState(() => _listingType = 'sale'),
                ),
              ),
              const SizedBox(width: 6),
              Expanded(
                child: ChoiceChip(
                  label: const Text('🔍 مطلوب للشراء'),
                  selected: _listingType == 'wanted',
                  selectedColor: AppColors.purple,
                  labelStyle: TextStyle(color: _listingType == 'wanted' ? Colors.white : Colors.black87, fontSize: 11),
                  onSelected: (_) => setState(() => _listingType = 'wanted'),
                ),
              ),
            ],
          ),
          Row(
            children: [
              Expanded(
                child: ChoiceChip(
                  label: const Text('🔑 معروض للإيجار'),
                  selected: _listingType == 'rent',
                  selectedColor: Colors.teal,
                  labelStyle: TextStyle(color: _listingType == 'rent' ? Colors.white : Colors.black87, fontSize: 11),
                  onSelected: (_) => setState(() => _listingType = 'rent'),
                ),
              ),
              const SizedBox(width: 6),
              Expanded(
                child: ChoiceChip(
                  label: const Text('🏠 مطلوب للاستئجار'),
                  selected: _listingType == 'rent_wanted',
                  selectedColor: Colors.indigo,
                  labelStyle: TextStyle(color: _listingType == 'rent_wanted' ? Colors.white : Colors.black87, fontSize: 11),
                  onSelected: (_) => setState(() => _listingType = 'rent_wanted'),
                ),
              ),
            ],
          ),
          Row(
            children: [
              Expanded(
                child: ChoiceChip(
                  label: const Text('💼 عرض عمل / توظيف'),
                  selected: _listingType == 'job_offer',
                  selectedColor: Colors.green.shade700,
                  labelStyle: TextStyle(color: _listingType == 'job_offer' ? Colors.white : Colors.black87, fontSize: 11),
                  onSelected: (_) => setState(() => _listingType = 'job_offer'),
                ),
              ),
              const SizedBox(width: 6),
              Expanded(
                child: ChoiceChip(
                  label: const Text('📄 بحث عن وظيفة'),
                  selected: _listingType == 'job_seek',
                  selectedColor: Colors.orange.shade800,
                  labelStyle: TextStyle(color: _listingType == 'job_seek' ? Colors.white : Colors.black87, fontSize: 11),
                  onSelected: (_) => setState(() => _listingType = 'job_seek'),
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),

          // Category
          DropdownButtonFormField<int>(
            initialValue: _selectedCategoryId,
            decoration: InputDecoration(
              labelText: 'القسم الرئيسي *',
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
            ),
            items: _categories.map<DropdownMenuItem<int>>((c) {
              return DropdownMenuItem<int>(
                value: c['id'],
                child: Text(c['name_ar'] ?? ''),
              );
            }).toList(),
            onChanged: (val) {
              setState(() {
                _selectedCategoryId = val;
                _selectedSubcategoryId = null;
              });
            },
          ),
          const SizedBox(height: 14),

          // Subcategory
          if (subcategories.isNotEmpty) ...[
            DropdownButtonFormField<int>(
              initialValue: _selectedSubcategoryId,
              decoration: InputDecoration(
                labelText: 'القسم الفرعي',
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
              ),
              items: subcategories.map<DropdownMenuItem<int>>((s) {
                return DropdownMenuItem<int>(
                  value: s['id'],
                  child: Text(s['name_ar'] ?? ''),
                );
              }).toList(),
              onChanged: (val) => setState(() => _selectedSubcategoryId = val),
            ),
            const SizedBox(height: 14),
          ],

          // Condition: new vs used
          Row(
            children: [
              Expanded(
                child: ChoiceChip(
                  label: const Text('جديد بالكرتونة'),
                  selected: _condition == 'new',
                  selectedColor: AppColors.emerald,
                  labelStyle: TextStyle(color: _condition == 'new' ? Colors.white : Colors.black87, fontSize: 11),
                  onSelected: (_) => setState(() => _condition = 'new'),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: ChoiceChip(
                  label: const Text('مستعمل بحالة جيدة'),
                  selected: _condition == 'used',
                  selectedColor: AppColors.blue,
                  labelStyle: TextStyle(color: _condition == 'used' ? Colors.white : Colors.black87, fontSize: 11),
                  onSelected: (_) => setState(() => _condition = 'used'),
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),

          // Price & Currency
          Row(
            children: [
              Expanded(
                flex: 2,
                child: TextField(
                  controller: _priceController,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(
                    labelText: 'السعر المطلوب *',
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                flex: 1,
                child: DropdownButtonFormField<String>(
                  initialValue: _currency,
                  decoration: InputDecoration(
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  items: const [
                    DropdownMenuItem(value: 'SYP', child: Text('ل.س')),
                    DropdownMenuItem(value: 'USD', child: Text('\$')),
                  ],
                  onChanged: (v) => setState(() => _currency = v!),
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),

          // Syrian Governorate
          DropdownButtonFormField<int>(
            initialValue: _selectedGovernorateId,
            decoration: InputDecoration(
              labelText: 'المحافظة السورية *',
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
            ),
            items: _governorates.map<DropdownMenuItem<int>>((g) {
              return DropdownMenuItem<int>(
                value: g['id'],
                child: Text(g['name_ar'] ?? ''),
              );
            }).toList(),
            onChanged: _onGovernorateChanged,
          ),
          const SizedBox(height: 14),

          // Region / City
          if (_regions.isNotEmpty) ...[
            DropdownButtonFormField<int>(
              initialValue: _selectedRegionId,
              decoration: InputDecoration(
                labelText: 'المنطقة / المدينة',
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
              ),
              items: _regions.map<DropdownMenuItem<int>>((r) {
                return DropdownMenuItem<int>(
                  value: r['id'],
                  child: Text(r['name_ar'] ?? ''),
                );
              }).toList(),
              onChanged: (v) => setState(() => _selectedRegionId = v),
            ),
            const SizedBox(height: 14),
          ],

          // District
          TextField(
            controller: _districtController,
            decoration: InputDecoration(
              labelText: 'الحي',
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
            ),
          ),
          const SizedBox(height: 14),

          // Street
          TextField(
            controller: _streetController,
            decoration: InputDecoration(
              labelText: 'العنوان ومعالم قريبة',
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
            ),
          ),
          const SizedBox(height: 14),

          // Phone
          TextField(
            controller: _phoneController,
            keyboardType: TextInputType.phone,
            decoration: InputDecoration(
              labelText: 'رقم الهاتف للتواصل',
              prefixIcon: const Icon(Icons.phone),
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
            ),
          ),
          const SizedBox(height: 14),

          // Description
          TextField(
            controller: _descController,
            maxLines: 4,
            decoration: InputDecoration(
              labelText: 'الوصف والمواصفات الكاملة *',
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
            ),
          ),
          const SizedBox(height: 16),

          // Existing & New Local Images Manager with 'X' Remove Buttons
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('إدارة صور الإعلان (اضغط X لحذف الصورة)', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
              Text('$_totalImagesCount/10', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Colors.grey.shade600)),
            ],
          ),
          const SizedBox(height: 8),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: Colors.grey.shade300),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (_existingImages.isNotEmpty || _newImages.isNotEmpty)
                  SizedBox(
                    height: 95,
                    child: ListView(
                      scrollDirection: Axis.horizontal,
                      children: [
                        ...List.generate(_existingImages.length, (idx) {
                          final img = _existingImages[idx];
                          final url = AppConfig.resolveUrl(img['image_path']?.toString());
                          return Container(
                            width: 85,
                            margin: const EdgeInsets.only(left: 10),
                            child: Stack(
                              children: [
                                ClipRRect(
                                  borderRadius: BorderRadius.circular(10),
                                  child: Image.network(
                                    url,
                                    width: 85,
                                    height: 85,
                                    fit: BoxFit.cover,
                                    errorBuilder: (context, error, stackTrace) => Container(
                                      width: 85,
                                      height: 85,
                                      color: Colors.grey.shade200,
                                      child: const Icon(Icons.image, color: Colors.grey),
                                    ),
                                  ),
                                ),
                                Positioned(
                                  top: 2,
                                  left: 2,
                                  child: InkWell(
                                    onTap: () {
                                      setState(() {
                                        if (img['id'] != null) {
                                          _deleteImageIds.add(img['id']);
                                        }
                                        _existingImages.removeAt(idx);
                                      });
                                    },
                                    child: Container(
                                      padding: const EdgeInsets.all(3),
                                      decoration: const BoxDecoration(color: Colors.red, shape: BoxShape.circle),
                                      child: const Icon(Icons.close_rounded, color: Colors.white, size: 14),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          );
                        }),
                        ...List.generate(_newImages.length, (idx) {
                          final imageFile = _newImages[idx];
                          return Container(
                            width: 85,
                            margin: const EdgeInsets.only(left: 10),
                            child: Stack(
                              children: [
                                ClipRRect(
                                  borderRadius: BorderRadius.circular(10),
                                  child: Image.file(
                                    File(imageFile.path),
                                    width: 85,
                                    height: 85,
                                    fit: BoxFit.cover,
                                    errorBuilder: (context, error, stackTrace) => Container(
                                      width: 85,
                                      height: 85,
                                      color: Colors.grey.shade200,
                                      child: const Icon(Icons.image, color: Colors.grey),
                                    ),
                                  ),
                                ),
                                Positioned(
                                  top: 2,
                                  left: 2,
                                  child: InkWell(
                                    onTap: () {
                                      setState(() => _newImages.removeAt(idx));
                                    },
                                    child: Container(
                                      padding: const EdgeInsets.all(3),
                                      decoration: const BoxDecoration(color: Colors.red, shape: BoxShape.circle),
                                      child: const Icon(Icons.close_rounded, color: Colors.white, size: 14),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          );
                        }),
                      ],
                    ),
                  )
                else
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 8),
                    child: Text('لا توجد صور متبقية للإعلان. يمكنك إضافة صور جديدة من جهازك.', style: TextStyle(fontSize: 11, color: Colors.grey)),
                  ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: _pickImagesFromGallery,
                        icon: const Icon(Icons.photo_library_rounded, size: 16),
                        label: const Text('إضافة من المعرض (متعدد)', style: TextStyle(fontSize: 11)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: AppColors.maroon,
                          side: BorderSide(color: AppColors.maroon),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: _pickImageFromCamera,
                        icon: const Icon(Icons.camera_alt_rounded, size: 16),
                        label: const Text('التقاط بالكاميرا', style: TextStyle(fontSize: 11)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: AppColors.emerald,
                          side: BorderSide(color: AppColors.emerald),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),

          // Submit Changes
          ElevatedButton(
            onPressed: _isLoading ? null : _saveChanges,
            style: ElevatedButton.styleFrom(
              backgroundColor: AppColors.maroon,
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 14),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
            child: _isLoading
                ? const CircularProgressIndicator(color: Colors.white)
                : const Text('حفظ التعديلات والتحديث', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
          ),
        ],
      ),
          ),
        ],
      ),
    );
  }
}

// ---------------------------------------------------------------------------------
// Favorites Screen
// ---------------------------------------------------------------------------------
class FavoritesScreen extends StatefulWidget {
  const FavoritesScreen({super.key});

  @override
  State<FavoritesScreen> createState() => _FavoritesScreenState();
}

class _FavoritesScreenState extends State<FavoritesScreen> {
  List<dynamic> _favorites = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _fetchFavorites();
  }

  Future<void> _fetchFavorites() async {
    setState(() => _isLoading = true);
    try {
      final res = await http.get(
        Uri.parse('${AppConfig.baseUrl}/favorites'),
        headers: AppState.authHeaders,
      );
      if (res.statusCode == 200) {
        final data = jsonDecode(res.body);
        setState(() {
          _favorites = data['data'] ?? [];
        });
      }
    } catch (e) {
      debugPrint('Favorites error: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _removeFavorite(int listingId) async {
    try {
      final res = await http.post(
        Uri.parse('${AppConfig.baseUrl}/listings/$listingId/favorite'),
        headers: AppState.authHeaders,
      );
      if (res.statusCode == 200) {
        _fetchFavorites();
      }
    } catch (e) {
      debugPrint('Remove favorite error: $e');
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      color: AppColors.slateBg,
      child: Column(
        children: [
          const ShellSubHeader(title: 'الإعلانات المفضلة'),
          Expanded(
            child: _isLoading
                ? const ListingsFeedShimmer(itemCount: 4)
                : _favorites.isEmpty
                    ? const Center(
                        child: Padding(
                          padding: EdgeInsets.all(24),
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(Icons.favorite_border_rounded, size: 64, color: Colors.grey),
                              SizedBox(height: 12),
                              Text('قائمة المفضلة فارغة حالياً', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
                              SizedBox(height: 6),
                              Text('يمكنك حفظ أي سلعة ترغب بمتابعتها بالضغط على أيقونة القلب في صفحة السلعة.', textAlign: TextAlign.center, style: TextStyle(fontSize: 12, color: Colors.grey)),
                            ],
                          ),
                        ),
                      )
                    : ListView.builder(
                        padding: const EdgeInsets.all(16),
                        itemCount: _favorites.length,
                        itemBuilder: (context, index) {
                          final item = _favorites[index];
                          final images = item['images'] as List<dynamic>? ?? [];
                          String imgUrl = 'https://images.unsplash.com/photo-1584438784894-089d6a62b8fa?auto=format&fit=crop&w=400&q=80';
                          if (images.isNotEmpty && images[0]['image_path'] != null) {
                            imgUrl = AppConfig.resolveUrl(images[0]['image_path'].toString());
                          }

                          return Container(
                            margin: const EdgeInsets.only(bottom: 12),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(16),
                              border: Border.all(color: Colors.grey.shade200),
                            ),
                            child: ListTile(
                              onTap: () {
                                Navigator.push(
                                  context,
                                  MaterialPageRoute(builder: (_) => ListingDetailScreen(listingId: item['id'])),
                                ).then((_) => _fetchFavorites());
                              },
                              leading: ClipRRect(
                                borderRadius: BorderRadius.circular(8),
                                child: MazadCachedImage(
                                  imageUrl: imgUrl,
                                  width: 55,
                                  height: 55,
                                  fit: BoxFit.cover,
                                  errorWidget: Container(
                                    width: 55,
                                    height: 55,
                                    color: Colors.grey.shade200,
                                    child: const Icon(Icons.image, color: Colors.grey),
                                  ),
                                ),
                              ),
                              title: Text(item['title'] ?? '', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                              subtitle: Text('${item['price']} ${item['currency'] == 'USD' ? '\$' : 'ل.س'}', style: TextStyle(color: AppColors.maroon, fontWeight: FontWeight.bold)),
                              trailing: IconButton(
                                icon: const Icon(Icons.favorite, color: Colors.redAccent),
                                tooltip: 'إزالة من المفضلة',
                                onPressed: () => _removeFavorite(item['id']),
                              ),
                            ),
                          );
                        },
                      ),
          ),
        ],
      ),
    );
  }
}

// ---------------------------------------------------------------------------------
// Featured Listings VIP Screen
// ---------------------------------------------------------------------------------
class FeaturedListingsScreen extends StatefulWidget {
  const FeaturedListingsScreen({super.key});

  @override
  State<FeaturedListingsScreen> createState() => _FeaturedListingsScreenState();
}

class _FeaturedListingsScreenState extends State<FeaturedListingsScreen> {
  List<dynamic> _listings = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _fetchFeaturedListings();
  }

  Future<void> _fetchFeaturedListings() async {
    setState(() => _isLoading = true);
    try {
      final res = await http.get(Uri.parse('${AppConfig.baseUrl}/listings?featured=1'), headers: AppState.authHeaders);
      if (res.statusCode == 200) {
        final data = jsonDecode(res.body);
        final dynamic rawList = data['data'];
        setState(() {
          if (rawList is List) {
            _listings = rawList;
          } else if (rawList is Map && rawList['data'] is List) {
            _listings = rawList['data'];
          } else {
            _listings = [];
          }
        });
      }
    } catch (e) {
      debugPrint('Featured fetch error: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      color: AppColors.slateBg,
      child: Column(
        children: [
          const ShellSubHeader(
            title: 'الإعلانات المميزة VIP',
            subtitle: 'عروض مختارة بعناية من إدارة صفقه Safqah',
          ),
          Expanded(
            child: _isLoading
                ? const ListingsFeedShimmer(itemCount: 4)
                : _listings.isEmpty
                    ? const Center(
                        child: Padding(
                          padding: EdgeInsets.all(24),
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(Icons.workspace_premium_outlined, size: 64, color: AppColors.amber),
                              SizedBox(height: 12),
                              Text('لا توجد إعلانات مميزة حالياً', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
                              SizedBox(height: 6),
                              Text('يقوم مدير الموقع بتمييز أفضل العروض لتظهر في صدارة الموقع والتطبيق.', textAlign: TextAlign.center, style: TextStyle(fontSize: 12, color: Colors.grey)),
                            ],
                          ),
                        ),
                      )
                    : ListView.builder(
                        padding: const EdgeInsets.all(16),
                        itemCount: _listings.length,
                        itemBuilder: (context, index) {
                          final item = _listings[index];
                          final images = item['images'] as List<dynamic>? ?? [];
                          String imgUrl = 'https://images.unsplash.com/photo-1584438784894-089d6a62b8fa?auto=format&fit=crop&w=400&q=80';
                          if (images.isNotEmpty && images[0]['image_path'] != null) {
                            imgUrl = AppConfig.resolveUrl(images[0]['image_path'].toString());
                          }

                          return Container(
                            margin: const EdgeInsets.only(bottom: 12),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(16),
                              border: Border.all(color: AppColors.amber.withValues(alpha: 0.5)),
                              boxShadow: [
                                BoxShadow(color: AppColors.amber.withValues(alpha: 0.08), blurRadius: 8, offset: const Offset(0, 2)),
                              ],
                            ),
                            child: InkWell(
                              onTap: () {
                                Navigator.push(
                                  context,
                                  MaterialPageRoute(builder: (_) => ListingDetailScreen(listingId: item['id'])),
                                );
                              },
                              borderRadius: BorderRadius.circular(16),
                              child: Padding(
                                padding: const EdgeInsets.all(12),
                                child: Row(
                                  children: [
                                    ClipRRect(
                                      borderRadius: BorderRadius.circular(10),
                                      child: MazadCachedImage(
                                        imageUrl: imgUrl,
                                        width: 80,
                                        height: 80,
                                        fit: BoxFit.cover,
                                        errorWidget: Container(
                                          width: 80,
                                          height: 80,
                                          color: Colors.grey.shade200,
                                          child: const Icon(Icons.image, color: Colors.grey),
                                        ),
                                      ),
                                    ),
                                    const SizedBox(width: 12),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Container(
                                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                            decoration: BoxDecoration(color: AppColors.amber, borderRadius: BorderRadius.circular(6)),
                                            child: const Text('إعلان ممول VIP ⭐', style: TextStyle(color: Colors.black87, fontSize: 9, fontWeight: FontWeight.bold)),
                                          ),
                                          const SizedBox(height: 4),
                                          Text(item['title'] ?? '', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                                          const SizedBox(height: 4),
                                          Text('${item['price']} ${item['currency'] == 'USD' ? '\$' : 'ل.س'}', style: TextStyle(color: AppColors.maroon, fontWeight: FontWeight.bold, fontSize: 14)),
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          );
                        },
                      ),
          ),
        ],
      ),
    );
  }
}
