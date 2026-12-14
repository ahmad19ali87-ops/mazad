# التقرير التقني الشامل لمنصة «صفقه Safqah»

**تاريخ آخر تحديث للفحص:** 2026-12-14  
**المستودع:** `ahmad19ali87-ops/mazad`  
**الفرع/المراجعة التي فُحصت:** `main` / `e9004cd`  
**مسار العمل وقت الفحص:** `C:\Users\ahmad\mazad`  
**الغرض:** تسليم سياق تقني يمكن لمهندس أو مساعد برمجي استخدامه لفهم المنتج، تتبع الأعطال، وتخطيط التطوير.

> هذه الوثيقة تصف حالة المستودع والبيئة كما ظهرت وقت التحديث. لم تُقرأ أو تُنسخ قيم ملف `.env` أو الأسرار. التحقق المنفذ يشمل اختبارات Laravel وبناء Vite، ولا يشمل تثبيت أو تشغيل APK على جهاز Android فعلي.

## الحالة الأخيرة للمشروع

- تم اعتماد الهوية الجديدة «صفقه Safqah» في واجهة الويب والتطبيق وإعدادات قاعدة البيانات الافتراضية.
- توجد migration مخصصة لإعادة تسمية إعدادات `SiteSetting` السابقة، مع قيمة افتراضية جديدة هي `صفقه Safqah`.
- أُضيفت قواعد R8/ProGuard لحفظ AndroidX WorkManager وRoom وApp Startup وعمليات الإشعارات، لمعالجة خلل تعطل التطبيق عند بدء التشغيل في release builds.
- أُضيفت خلفيات وأيقونات الهوية الجديدة في الويب والتطبيق.
- تم إنشاء `package-lock.json` وإثبات أن تثبيت الاعتمادات وناتج Vite يعملان بنجاح.
- اختبارات Laravel نفذت بنجاح: 45 اختبارًا و271 تأكيدًا.

## 1. الملخص التنفيذي

هذا المستودع ليس تطبيقًا واحدًا، بل منصة إعلانات مبوبة/سوق محلي باسم «صفقه Safqah»، تتكون من نظامين متصلين عبر HTTP API:

1. **خادم Laravel 12 / PHP** يقدّم موقعًا عربيًا من صفحات Blade، ولوحة إدارة، وREST API، والمصادقة، وإدارة الإعلانات والصور والمستخدمين والإشعارات.
2. **تطبيق Flutter** تحت `apps/mazad_app` يعمل أساسًا كتطبيق Android APK، ويتضمن أيضًا هياكل Flutter لـ iOS وWeb وWindows. يتصل تطبيق الهاتف بخادم Laravel الحي، وليس بقاعدة البيانات مباشرة.

قاعدة البيانات هي مصدر البيانات للمستخدمين والإعلانات والتصنيفات والمواقع الجغرافية والإعدادات والإشعارات والسجلات. المصادقة للـAPI تستخدم Laravel Sanctum Bearer tokens. الصور تحفظ في `storage/app/public`، مع مسار Laravel بديل لتقديمها إذا تعذّر symlink على الاستضافة.

المشروع يتضمن ميزات سوق حقيقية: البحث والتصفية، إعلانات بيع/شراء/إيجار/وظائف، تسجيل وتفعيل البريد، Google Sign-In، المفضلة والمتابعة والتعليقات، الإشعارات، وواجهة إدارة. هو ليس متجر دفع إلكتروني: لا يظهر تكامل دفع/تنفيذ معاملات مالية في المصدر الذي فُحص.

## 2. مخطط معماري سريع

```text
مستخدم المتصفح
   │ HTTPS
   ▼
Hostinger / CDN ── Apache .htaccess ── public/index.php
                                         │
                         ┌───────────────┴────────────────┐
                         │ Laravel routes/controllers      │
                         │ Blade pages + REST API          │
                         └──────┬────────┬─────────┬────────┘
                                │        │         │
                              Eloquent  Storage   SMTP / Google OAuth
                                │        │
                                ▼        ▼
                           MySQL/MariaDB  storage/app/public
                                ▲
                                │ JSON + Sanctum Bearer token
                                │
                       Flutter Android APK
                       ├─ واجهة Flutter / Dart
                       ├─ SharedPreferences cache/session
                       ├─ Android WorkManager worker
                       └─ الإشعارات وفتح الصور/الروابط
```

### مسارات التنفيذ المهمة

- **تصفح الويب:** `routes/web.php` ← Controllers ← Eloquent/Blade.
- **تصفح تطبيق الهاتف:** `apps/mazad_app/lib/main.dart` ← `ResilientApi` وHTTP ← `routes/api.php` ← `ApiController` ← Models/Services.
- **إنشاء إعلان:** واجهة الويب أو `CreateListingWizardView` ← API أو `ListingController` ← `ListingService` ← `SecureFileUploadService` ← `Listing`/`ListingImage` وقاعدة البيانات/التخزين.
- **المصادقة:** صفحات الويب أو `AuthDialog` في Flutter ← API/AuthController ← User/Sanctum ← تخزين token في SharedPreferences للهاتف أو جلسة Laravel للويب.
- **الإشعارات:** API يجمع إشعارات المستخدم والبث الإداري؛ Flutter يجلبها دوريًا في الواجهة، وAndroid Worker يجلب feed في الخلفية.

## 3. نوع المنتج والوظائف

منصة سوق مبوبة سورية ثنائية الواجهة (ويب + تطبيق هاتف) باسم «صفقه Safqah»، وتدعم:

- تصفح الأقسام والتصنيفات الفرعية والمحافظات والمناطق والأحياء.
- إعلانات جديدة ومستعملة بأسعار SYP أو USD وقابلية التفاوض.
- أنواع الإعلانات: `sale`, `wanted`, `rent`, `rent_wanted`, `job_seek`, `job_offer`.
- حقول مواصفات مرنة محفوظة في JSON حسب التصنيف.
- البحث بالكلمات، والتصفية حسب القسم/الموقع/الحالة/السعر ونوع الإعلان، والفرز.
- صفحة تفاصيل الإعلان، صور متعددة وصورة أساسية، عدّاد مشاهدة، ومعلومات البائع.
- تسجيل الحساب، التحقق برمز بريد من 6 أرقام، إعادة إرسال الرمز، واستعادة كلمة المرور برمز أو رابط.
- تسجيل دخول Google للويب والهاتف.
- المفضلة، متابعة البائعين، التعليقات/الردود، وإدارة حالة «تم البيع».
- لوحة مستخدم للإعلانات والمبيعات والإحصائيات والمتابعين والملف الشخصي.
- لوحة إدارة للمستخدمين والإعلانات والتصنيفات والبنرات والتعليقات والإعدادات والأمان والبثّ الإداري.
- قبول شروط المعلن عند استخدام معالج إنشاء الإعلان.
- صفحات سياسة الخصوصية والشروط ونسبة معلومات المطور.

لا يظهر من الملفات التي فُحصت وجود WebSocket أو FCM push حقيقي أو بوابة دفع. الإشعارات في التطبيق تعتمد على polling وAndroid WorkManager مع إشعارات محلية.

## 4. التقنيات وإصداراتها

### الخادم والويب

- PHP: شرط المشروع `^8.2`; نسخة PHP المحلية التي ظهرت في الفحص **8.2.12**.
- Laravel: `^12.0`.
- Sanctum: `^4.0` لتوكنات API.
- Laravel Socialite: `^5.31` لتدفق Google OAuth للويب.
- Composer المحلي: **2.10.3**.
- واجهة الويب: Blade + HTML/CSS/JavaScript.
- Vite **7** وLaravel Vite Plugin **2** وTailwind CSS **4** عبر `@tailwindcss/vite`.
- Alpine.js وTailwind CDN وFont Awesome وGoogle Fonts مستدعاة من صفحات الويب؛ توجد كذلك حزم npm محلية.
- قاعدة البيانات المدعومة بإعداد Laravel: SQLite وMySQL/MariaDB وPostgreSQL وSQL Server. الإعداد الافتراضي في `config/database.php` هو SQLite إن لم يضبط `DB_CONNECTION`; دليل Hostinger يوصي MySQL/MariaDB.
- البريد مضبوط عبر إعداد Laravel Mail من متغيرات البيئة؛ `.env.example` يذكر SMTP لدى Hostinger.

### تطبيق الهاتف

- Flutter **3.47.7 stable** وDart **3.13.5** في بيئة الفحص، ويطابق ذلك حد Dart في `pubspec.yaml`.
- Flutter Material 3 وواجهات RTL عربية، مع دعم locales `ar_SY` و`en_US`.
- الحزم الأساسية: `http`, `shared_preferences`, `google_sign_in`, `app_links`, `image_picker`, `cached_network_image`, `share_plus`, `url_launcher`, `intl`, `shimmer`, و`flutter_local_notifications`.
- Android: Kotlin، Gradle Kotlin DSL، Java bytecode target 17، Android Gradle Plugin `9.1.0`, Kotlin Gradle plugin `2.4.0`, Gradle wrapper `9.3.1`, compile SDK `37`.
- نسخة APK المفحوصة: `applicationId=com.mazad.syria.mazad_app`, `versionName=1.0.0`, `versionCode=1`, `minSdk=24`, `targetSdk=36`; ABI المضمنة `arm64-v8a`, `armeabi-v7a`, `x86_64`.
- توجد هياكل منصات iOS (Swift/Xcode)، Web، وWindows (C++/CMake) ضمن مشروع Flutter، لكن لا يظهر إعداد نشر iOS فعلي؛ الموقع يعلن iOS «قريبًا».

### أدوات البيئة المحلية التي أمكن التحقق منها

- Node.js `20.20.2`, npm `10.8.2`.
- Android SDK Build Tools `36.0.0` موجودة، واستُخدم `aapt` لقراءة خصائص APK.
- `java` و`adb` غير ظاهرين على PATH في جلسة الفحص؛ لم يُنفذ بناء Gradle أو اختبار على جهاز Android.
- PHP/Composer وFlutter موجودة محليًا. لم تُنفذ الاختبارات في هذا التقرير.

## 5. دليل بنية المشروع

### مخطط الجذر

```text
mazad/
├── app/                     # منطق Laravel: Controllers, Models, Services, Middleware
├── apps/
│   └── mazad_app/           # مشروع Flutter متعدد المنصات
├── bootstrap/               # Bootstrap Laravel وتسجيل Providers
├── config/                  # إعدادات Laravel
├── database/                # migrations, seeders, factories
├── public/                  # مدخل الويب والأصول العامة وAPK
├── resources/               # Blade views وCSS/JS
├── routes/                  # web.php, api.php, console.php
├── storage/                 # ملفات Laravel المرفوعة، cache، sessions، logs
├── tests/                   # PHPUnit feature/unit tests
├── vendor/                  # اعتماديات Composer موجودة محليًا؛ مولّدة/مستوردة
├── .env                     # موجود محليًا وغير متتبع؛ لم تُقرأ قيمه
├── .env.example             # قالب إعداد البيئة، دون أسرار فعلية
├── .htaccess                # توجيه الجذر إلى public وحظر بعض المسارات الحساسة
├── artisan
├── composer.json / lock
├── package.json
├── package-lock.json
├── phpunit.xml
├── vite.config.js
├── README.md
└── HOSTINGER_DEPLOYMENT_GUIDE.md
```

`vendor/`, `apps/mazad_app/build/`, `.dart_tool`, و`.gradle` تحتوي ملفات اعتماديات أو بناء مولّدة وغير مدرجة في شجرة المصدر أدناه. يوجد كذلك `database/database.sqlite` في بيئة العمل لكنه ليس ضمن الملفات المتتبعة؛ لا يُعدّ دليلًا على قاعدة بيانات الإنتاج. كان هناك ملف غير متتبع `apps/mazad_app/safqahicon.jpg` عند الفحص.

### قائمة الملفات المتتبعة في المصدر/الإعدادات (252 مسارًا وقت الفحص)

```text
.
├── .editorconfig
├── .env.example
├── .gitattributes
├── .gitignore
├── .htaccess
├── README.md
├── HOSTINGER_DEPLOYMENT_GUIDE.md
├── artisan
├── composer.json
├── composer.lock
├── package.json
├── phpunit.xml
├── vite.config.js
├── app/
│   ├── Console/Commands/
│   │   ├── HostingerSetupCommand.php
│   │   └── SecurityUnblockCommand.php
│   ├── Http/Controllers/
│   │   ├── Controller.php
│   │   ├── Api/ApiController.php
│   │   ├── AuthController.php
│   │   ├── CommentController.php
│   │   ├── HomeController.php
│   │   ├── ListingController.php
│   │   ├── LocationController.php
│   │   ├── MediaController.php
│   │   ├── SellerController.php
│   │   └── Admin/
│   │       ├── AdminAppearanceController.php
│   │       ├── AdminBannerController.php
│   │       ├── AdminBroadcastController.php
│   │       ├── AdminCategoryController.php
│   │       ├── AdminCommentController.php
│   │       ├── AdminDashboardController.php
│   │       ├── AdminListingController.php
│   │       ├── AdminSecurityController.php
│   │       └── AdminUserController.php
│   ├── Http/Middleware/
│   │   ├── AdminMiddleware.php
│   │   └── SecurityFirewallMiddleware.php
│   ├── Models/
│   │   ├── AdminBroadcast.php
│   │   ├── Banner.php
│   │   ├── BlockedIp.php
│   │   ├── Category.php
│   │   ├── Comment.php
│   │   ├── District.php
│   │   ├── Follow.php
│   │   ├── Governorate.php
│   │   ├── InAppNotification.php
│   │   ├── Listing.php
│   │   ├── ListingImage.php
│   │   ├── LoginAttempt.php
│   │   ├── Region.php
│   │   ├── SecurityLog.php
│   │   ├── SiteSetting.php
│   │   ├── Subcategory.php
│   │   └── User.php
│   ├── Providers/AppServiceProvider.php
│   └── Services/
│       ├── AuthMailService.php
│       ├── ListingService.php
│       ├── SecureFileUploadService.php
│       └── SecurityMonitorService.php
├── apps/mazad_app/
│   ├── .gitignore
│   ├── .metadata
│   ├── README.md
│   ├── analysis_options.yaml
│   ├── pubspec.yaml
│   ├── pubspec.lock
│   ├── lib/
│   │   ├── main.dart
│   │   ├── services/resilient_api.dart
│   │   └── widgets/
│   │       ├── create_listing_wizard.dart
│   │       ├── listing_card.dart
│   │       ├── privacy_and_notifications.dart
│   │       └── shimmer_cards.dart
│   ├── test/widget_test.dart
│   ├── android/
│   │   ├── .gitignore
│   │   ├── build.gradle.kts
│   │   ├── gradle.properties
│   │   ├── settings.gradle.kts
│   │   ├── gradle/wrapper/gradle-wrapper.properties
│   │   └── app/
│   │       ├── build.gradle.kts
│   │       ├── src/debug/AndroidManifest.xml
│   │       ├── src/profile/AndroidManifest.xml
│   │       ├── src/main/AndroidManifest.xml
│   │       ├── src/main/kotlin/com/mazad/syria/mazad_app/MainActivity.kt
│   │       ├── src/main/kotlin/com/mazad/syria/mazad_app/MazadNotificationWorker.kt
│   │       └── src/main/res/
│   │           ├── drawable/launch_background.xml
│   │           ├── drawable-v21/launch_background.xml
│   │           ├── values/styles.xml
│   │           ├── values-night/styles.xml
│   │           ├── mipmap-mdpi/ic_launcher.png
│   │           ├── mipmap-hdpi/ic_launcher.png
│   │           ├── mipmap-xhdpi/ic_launcher.png
│   │           ├── mipmap-xxhdpi/ic_launcher.png
│   │           └── mipmap-xxxhdpi/ic_launcher.png
│   ├── ios/
│   │   ├── .gitignore
│   │   ├── Flutter/AppFrameworkInfo.plist
│   │   ├── Flutter/Debug.xcconfig
│   │   ├── Flutter/Release.xcconfig
│   │   ├── Runner.xcodeproj/project.pbxproj
│   │   ├── Runner.xcodeproj/project.xcworkspace/contents.xcworkspacedata
│   │   ├── Runner.xcodeproj/project.xcworkspace/xcshareddata/
│   │   │   ├── IDEWorkspaceChecks.plist
│   │   │   └── WorkspaceSettings.xcsettings
│   │   ├── Runner.xcodeproj/xcshareddata/xcschemes/Runner.xcscheme
│   │   ├── Runner.xcworkspace/contents.xcworkspacedata
│   │   ├── Runner.xcworkspace/xcshareddata/IDEWorkspaceChecks.plist
│   │   ├── Runner/AppDelegate.swift
│   │   ├── Runner/SceneDelegate.swift
│   │   ├── Runner/Info.plist
│   │   ├── Runner/Runner-Bridging-Header.h
│   │   ├── Runner/Base.lproj/LaunchScreen.storyboard
│   │   ├── Runner/Base.lproj/Main.storyboard
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Contents.json
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Icon-App-1024x1024@1x.png
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Icon-App-20x20@1x.png
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Icon-App-20x20@2x.png
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Icon-App-20x20@3x.png
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Icon-App-29x29@1x.png
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Icon-App-29x29@2x.png
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Icon-App-29x29@3x.png
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Icon-App-40x40@1x.png
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Icon-App-40x40@2x.png
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Icon-App-40x40@3x.png
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Icon-App-60x60@2x.png
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Icon-App-60x60@3x.png
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Icon-App-76x76@1x.png
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Icon-App-76x76@2x.png
│   │   ├── Runner/Assets.xcassets/AppIcon.appiconset/Icon-App-83.5x83.5@2x.png
│   │   ├── Runner/Assets.xcassets/LaunchImage.imageset/Contents.json
│   │   ├── Runner/Assets.xcassets/LaunchImage.imageset/LaunchImage.png
│   │   ├── Runner/Assets.xcassets/LaunchImage.imageset/LaunchImage@2x.png
│   │   ├── Runner/Assets.xcassets/LaunchImage.imageset/LaunchImage@3x.png
│   │   ├── Runner/Assets.xcassets/LaunchImage.imageset/README.md
│   │   └── RunnerTests/RunnerTests.swift
│   ├── web/
│   │   ├── index.html
│   │   ├── manifest.json
│   │   ├── favicon.png
│   │   └── icons/
│   │       ├── Icon-192.png
│   │       ├── Icon-512.png
│   │       ├── Icon-maskable-192.png
│   │       └── Icon-maskable-512.png
│   └── windows/
│       ├── .gitignore
│       ├── CMakeLists.txt
│       ├── flutter/CMakeLists.txt
│       ├── flutter/generated_plugin_registrant.cc
│       ├── flutter/generated_plugin_registrant.h
│       ├── flutter/generated_plugins.cmake
│       └── runner/
│           ├── CMakeLists.txt
│           ├── Runner.rc
│           ├── runner.exe.manifest
│           ├── main.cpp
│           ├── resource.h
│           ├── flutter_window.cpp
│           ├── flutter_window.h
│           ├── utils.cpp
│           ├── utils.h
│           ├── win32_window.cpp
│           ├── win32_window.h
│           └── resources/app_icon.ico
├── bootstrap/
│   ├── app.php
│   ├── providers.php
│   └── cache/.gitignore
├── config/
│   ├── app.php
│   ├── auth.php
│   ├── cache.php
│   ├── database.php
│   ├── filesystems.php
│   ├── logging.php
│   ├── mail.php
│   ├── queue.php
│   ├── sanctum.php
│   ├── services.php
│   └── session.php
├── database/
│   ├── .gitignore
│   ├── factories/UserFactory.php
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   ├── 0001_01_01_000002_create_jobs_table.php
│   │   ├── 2026_10_27_220558_create_personal_access_tokens_table.php
│   │   ├── 2026_10_28_000001_add_mazad_fields_to_users_table.php
│   │   ├── 2026_10_28_000002_create_locations_tables.php
│   │   ├── 2026_10_28_000003_create_categories_tables.php
│   │   ├── 2026_10_28_000004_create_listings_and_images_tables.php
│   │   ├── 2026_10_28_000005_create_comments_table.php
│   │   ├── 2026_10_28_000006_create_follows_favorites_and_notifications_tables.php
│   │   ├── 2026_10_28_000007_create_security_and_settings_tables.php
│   │   ├── 2026_10_31_230343_create_banners_table.php
│   │   ├── 2026_11_03_234612_add_verification_and_reset_codes_to_users_table.php
│   │   ├── 2026_12_05_000001_add_broadcasts_and_terms_accepted.php
│   │   └── 2026_12_13_000001_rebrand_to_safqah.php
│   └── seeders/
│       ├── CategorySeeder.php
│       ├── DatabaseSeeder.php
│       ├── LocationSeeder.php
│       ├── SampleFeaturesSeeder.php
│       └── UserAndListingSeeder.php
├── public/
│   ├── .htaccess
│   ├── favicon.ico
│   ├── index.php
│   ├── robots.txt
│   └── downloads/mazad-syria.apk
├── resources/
│   ├── css/app.css
│   ├── js/app.js
│   ├── js/bootstrap.js
│   └── views/
│       ├── home.blade.php
│       ├── welcome.blade.php
│       ├── layouts/
│       │   ├── app.blade.php
│       │   └── admin.blade.php
│       ├── components/listing-card.blade.php
│       ├── auth/
│       │   ├── forgot-password.blade.php
│       │   ├── google-mobile-callback.blade.php
│       │   ├── login.blade.php
│       │   ├── register.blade.php
│       │   ├── reset-password.blade.php
│       │   └── verify-email.blade.php
│       ├── admin/
│       │   ├── appearance/index.blade.php
│       │   ├── banners/index.blade.php
│       │   ├── broadcasts/index.blade.php
│       │   ├── categories/index.blade.php
│       │   ├── comments/index.blade.php
│       │   ├── dashboard.blade.php
│       │   ├── listings/index.blade.php
│       │   ├── security/index.blade.php
│       │   └── users/index.blade.php
│       ├── errors/
│       │   ├── 403.blade.php
│       │   ├── 404.blade.php
│       │   ├── 500.blade.php
│       │   ├── blocked.blade.php
│       │   └── layout.blade.php
│       ├── listings/
│       │   ├── create.blade.php
│       │   ├── edit.blade.php
│       │   ├── index.blade.php
│       │   └── show.blade.php
│       ├── pages/privacy.blade.php
│       ├── sellers/show.blade.php
│       └── user/
│           ├── dashboard.blade.php
│           ├── my-listings.blade.php
│           └── notifications.blade.php
├── routes/
│   ├── api.php
│   ├── console.php
│   └── web.php
├── storage/
│   ├── app/.gitignore
│   ├── app/private/.gitignore
│   ├── app/public/.gitignore
│   ├── framework/.gitignore
│   ├── framework/cache/.gitignore
│   ├── framework/cache/data/.gitignore
│   ├── framework/sessions/.gitignore
│   ├── framework/testing/.gitignore
│   ├── framework/views/.gitignore
│   └── logs/.gitignore
└── tests/
    ├── TestCase.php
    ├── Feature/
    │   ├── AuthVerificationAndResetTest.php
    │   ├── BroadcastPrivacyAndWizardTest.php
    │   ├── ExampleTest.php
    │   ├── HostingerSecurityAndUploadTest.php
    │   └── MazadPlatformTest.php
    └── Unit/ExampleTest.php
```

## 6. مسؤوليات ملفات الخادم

### المسارات

- `routes/web.php`: صفحات الموقع، الحسابات، الإعلانات، البائعون، صفحات الخصوصية، لوحة الإدارة، تنزيل Android، وبديل مسار الوسائط.
- `routes/api.php`: واجهة JSON للهاتف/العملاء، مع مجموعة محمية بـ `auth:sanctum`.
- `routes/console.php`: مساحة أوامر Artisan الإضافية.

### Controllers

- `HomeController`: الصفحة الرئيسية وبيانات الملخص/التصنيفات/المواقع.
- `ListingController`: قوائم الإعلانات والتصفية والتفاصيل والنشر والتعديل والحذف والمفضلة والبيع.
- `AuthController`: دخول وتسجيل ويب، التحقق وإعادة الضبط، Google OAuth، لوحة الحساب والإشعارات.
- `ApiController`: معظم API؛ ملف كبير يجمع المصادقة والبيانات والإعلانات والتفاعل والإعدادات والبث والإشعارات.
- `LocationController`: مناطق/أحياء للموقع المختار.
- `CommentController`, `SellerController`: التعليقات ومتابعة البائعين.
- `MediaController`: خدمة الملفات العامة من storage مع تحقق من المسار والامتداد.
- مجلد `Admin/`: لوحة الإدارة لكل من المظهر والبنرات والبث والتصنيفات والتعليقات والإعلانات والأمان والمستخدمين.

### Models والعلاقات

- `User`: حساب، بيانات الاتصال، الدور، التحقق، Google، الإعلانات والتعليقات والمتابعة والمفضلة والإشعارات. الأدوار المستخدمة: `admin`, `seller`, `user`.
- `Listing`: إعلان مرتبط بمستخدم وتصنيف وموقع؛ له صور وتعليقات وبنرات ومفضّلون. Soft deletes، مواصفات JSON، نطاقات active/featured وحقول العرض.
- `ListingImage`: مسار صورة وترتيب وصورة أساسية.
- `Category` / `Subcategory`: تصنيف رئيسي وفرعي وصورة/أيقونة وترتيب وتفعيل.
- `Governorate` → `Region` → `District`: التسلسل الجغرافي السوري.
- `Comment`: تعليق وردود متداخلة، وموافقة.
- `Follow`: علاقة follower/seller.
- `InAppNotification`: إشعار شخصي بحالة قراءة ورابط/بيانات.
- `Banner`: إعلان مصوّر مرتبط بإعلان أو رابط خارجي مع ترتيب وعدّاد نقرات.
- `SiteSetting`: إعدادات ديناميكية مخزّنة ومخبأة ساعة، تشمل الاسم والمظهر والخصوصية والشروط والدعم وإعدادات الهاتف.
- `AdminBroadcast`: رسالة إدارية وجمهورها وإرسال التطبيق/البريد وعدّادات الإرسال.
- `BlockedIp`, `LoginAttempt`, `SecurityLog`: الحظر ومحاولات الدخول وسجل أحداث الأمان.

### Services

- `ListingService`: إنشاء/تعديل الإعلان داخل DB transaction، اختيار حالة pending/active وفق إعداد الموافقة، حفظ الصور، وإشعار المتابعين.
- `SecureFileUploadService`: فحص ملف الصورة، MIME/امتداد، كشف امتداد مزدوج ومحتوى خطير، حد 10MB، اسم UUID، ومحاولة إعادة ترميز GD.
- `SecurityMonitorService`: سجل محاولات الدخول، مراقبة أنماط الطلبات، حظر مؤقت، فك الحظر، وسجلات لوحة الأمن.
- `AuthMailService`: بريد رمز التحقق وإعادة الضبط والبث الإداري باستخدام Mail مع logging fallback عند فشل SMTP.

### Middleware وBootstrap

- `bootstrap/app.php` يركب مسارات الويب وAPI والأوامر وhealth check `/up`.
- يثق التطبيق في Proxy headers على مستوى الإعداد `trustProxies(at: '*')`.
- `SecurityFirewallMiddleware` مضاف عالميًا للطلبات؛ يفحص الحظر وأنماط Scanner/Traversal/SQLi/XSS ويضيف ترويسات أمان.
- Alias `admin` يشير إلى `AdminMiddleware`; مسارات الإدارة تجمع `auth` و`admin`.
- `AppServiceProvider` يضبط طول النص الافتراضي إلى 191 لتوافق MySQL/MariaDB القديم، وينشئ مجلدات storage/cache المفقودة عند الإقلاع.
- أوامر Artisan مخصصة: `hostinger:setup` لفحص/إنشاء إعدادات الاستضافة، و`security:unblock` للإدارة الطرفية لقائمة الحظر.

## 7. قاعدة البيانات

المخطط مبني عبر 14 migration؛ العلاقات والفهارس معرفة عبر Eloquent/foreign keys. أهم الكيانات:

| الجدول | الغرض والحقول المحورية |
|---|---|
| `users` | الاسم والبريد وكلمة المرور، هاتف فريد اختياري، role، avatar، bio، WhatsApp، governorate، verified، Google ID/URL، تذكر بيانات الاتصال، رموز/مواعيد تفعيل البريد وإعادة الضبط. |
| `password_reset_tokens`, `sessions` | جداول Laravel للجلسات/إعادة الضبط. |
| `personal_access_tokens` | Sanctum tokens للموبايل/API. |
| `governorates`, `regions`, `districts` | المناطق السورية مرتبة ومتسلسلة بمفاتيح خارجية. |
| `categories`, `subcategories` | أسماء عربية/إنجليزية، slug فريد، صور/أيقونات، ترتيب، تفعيل. |
| `listings` | user/category/subcategory، title/slug/description، price/currency، negotiation/condition، listing_type/job_type، governorate/region/district/address، specs JSON، phone/WhatsApp، comments/terms، status/is_sold/is_featured، views/likes، timestamps وsoft delete. |
| `listing_images` | مسارات الصور وترتيبها والصورة الأساسية. |
| `comments` | إعلان/كاتب/parent_id، النص وحالة الموافقة؛ يسمح ببنية ردود. |
| `follows` | follower/seller مع unique pair. |
| `saved_listings` | user/listing مع unique pair. |
| `in_app_notifications` | مستخدم، عنوان ورسالة ونوع ورابط وJSON وحالة قراءة. |
| `banners` | صورة وعنوان، نوع الرابط، listing أو external URL، لون/شارة/ترتيب/تفعيل ونقرات. |
| `site_settings` | key فريد، value، group/type/label عربي. |
| `blocked_ips`, `security_logs`, `login_attempts` | حظر، أحداث مصنفة، ومحاولات المصادقة مع IP ووقت وفهارس. |
| `admin_broadcasts` | جهة الإنشاء، الجمهور، النص، قنوات التطبيق/البريد وإحصاءات التوزيع. |
| `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | جداول Laravel للبنية التحتية. |

توجد فهارس على listing category/status والموقع/الحالة والحالة/condition والسعر، ومفاتيح خارجية وسياسات cascade/null/no-action مختلفة. يجب مراجعة migration وسلوك العلاقات قبل تغيير طريقة حذف المستخدمين أو الإعلانات.

### بيانات Seeder

- `DatabaseSeeder` ينفذ `LocationSeeder`, `CategorySeeder`, و`UserAndListingSeeder`.
- `CategorySeeder` و`LocationSeeder` يستخدمان update-or-create لإدخال التصنيفات والتسلسل الجغرافي.
- `UserAndListingSeeder` ينشئ حسابات وأمثلة إعلانات وتعليقات ومتابعات وإشعارات؛ توجد به بيانات دخول تجريبية ثابتة.
- `SampleFeaturesSeeder` يضيف إعدادات/إعلانات/بنرات نموذجية.
- دليل Hostinger يقترح `php artisan migrate --seed`. **لا تشغّل seeder على قاعدة الإنتاج دون مراجعة بياناته أولًا**؛ قد ينشئ حسابات/بيانات تجريبية معروفة ضمن المصدر. لم تُدرج أي بيانات دخول في هذا التقرير.

## 8. مسارات الويب وواجهات API

### مجموعات الويب الأساسية

- عام: `/`, `/jobs`, `/services`, `/wanted`, `/rent`, `/featured`, `/listings`, تفاصيل/تصنيفات، AJAX للمناطق، البائعون، الخصوصية، تنزيل APK.
- الحساب: `/login`, `/register`, `/logout`, Google OAuth redirect/callback, verify/resend, forgot/reset password.
- مصادق: `/dashboard`, `/my-listings`, `/profile`, `/notifications`.
- إدارة `admin` + `auth`: لوحة الإحصاءات، appearance، banners، security، categories، broadcasts، listings، users، comments.
- وسائط: `/storage/{path}` كبديل للـ symlink.

### API (بادئة Laravel المعتادة `/api`)

**عام:**

- `GET /settings`, `/banners`, `/categories`, `/locations`, `/listings`, `/listings/{idOrSlug}`, `/notifications/feed`.
- `POST /register`, `/login`, `/auth/google`, `/verify-email`, `/resend-verification`, `/forgot-password`, `/reset-password`.

**مع Sanctum:**

- `POST /logout`; `GET /user`; `PUT /user/profile`; `GET /user/dashboard`.
- `POST/PUT/DELETE /listings`, تحديث الإعلان أيضًا يقبل `POST /listings/{id}`؛ `GET /my-listings`; `POST /listings/{id}/sold`.
- `GET /favorites`; `POST /listings/{id}/favorite`.
- `POST /listings/{id}/comments`; `POST /sellers/{id}/toggle-follow`.
- `GET /notifications`.

الاستجابات عادة `{success, data, message...}`، والقوائم قد تضم `pagination`. التطبيق يرسل `Accept: application/json` وتوكن `Authorization: Bearer ...`.

## 9. تطبيق Flutter وسلوكه

### نقطة البدء والحالة

- `main.dart` يهيئ Flutter binding، يركب `runZonedGuarded` وFlutter/Platform error handlers، يقرأ `auth_token` و`auth_user` من SharedPreferences، ثم يفتح `MazadApp`.
- `AppConfig` يحدد host، API base URL، إعدادات المظهر، روابط الصور وGoogle client. في المصدر `useLocalHost=false` و`liveHost=https://mazad.ahmadinsights.online`; أي build من هذه الحالة يتجه إلى الإنتاج حتى عند تشغيله محليًا، ما لم يتغير الإعداد عند البناء.
- عند بدء `MainHomeScreen`: تهيئة الإشعارات، polling للـfeed كل 40 ثانية، تحميل cache محليًا، ثم جلب settings/banners/categories/locations بالتوازي.
- الصور النسبية تتحول إلى `host/storage/...`; URL المطلق يُستخدم كما هو، والصورة المفقودة لها fallback خارجي.

### شاشات/Widgets ظاهرة في المصدر

- واجهة منزلية ذات shell وتنقل داخلي، شرائح banners تلقائية، شبكة تصنيفات، shimmer، وأقسام رئيسية.
- `SearchResultsScreen`, `CategoryDetailScreen`, `ListingDetailScreen`.
- `UserDashboardScreen`, `MyListingsScreen`, `EditListingScreen`, `FavoritesScreen`, `FeaturedListingsScreen`.
- `AuthDialog` لتسجيل الدخول/التسجيل/تفعيل البريد/إعادة الضبط/Google.
- `CreateListingWizardView`: ثلاث خطوات؛ نوع الإعلان، التصنيف/الموقع والحقول المتخصصة، ثم الصور والشروط/النشر.
- `CategoriesDrawer`, `MoreMenuSheet`, `PrivacyPolicyView`, `NotificationsView`.
- مكونات مشتركة: `MazadListingCard`, `MazadCachedImage`, `CategoryGridShimmer`, `ListingsFeedShimmer`.

### طبقة الشبكة والإشعارات

- `ResilientApi.getWithRetry`: GET بمهلة 12 ثانية وإعادات محاولة للأخطاء العابرة والمهلات؛ cache JSON عبر SharedPreferences.
- `AppNotificationService`: تهيئة notification channel، طلب إذن Android 13+، جلب إشعارات/بث، تحديث العدد غير المقروء، وإظهار local alerts.
- Android `MainActivity` ينشئ notification channel ويجدول WorkManager periodic كل 15 دقيقة، ويضيف one-time work بعد انتقال التطبيق إلى الخلفية.
- `MazadNotificationWorker` يطلب `/api/notifications/feed` مباشرة من الموقع كلما شغّله WorkManager، يقرأ token/آخر IDs من `FlutterSharedPreferences` ويعرض إشعار نظام.
- `AndroidManifest.xml` يعلن INTERNET/NETWORK/POST_NOTIFICATIONS/BOOT_COMPLETED/VIBRATE/WAKE_LOCK، deep links `mazad://listing`, `mazad://auth`, وروابط HTTPS للإعلانات على `mazad.ahmadinsights.online` و`mazad.sy`.

## 10. المصادقة وتدفقات المستخدم

- **تسجيل البريد:** الخادم ينشئ مستخدمًا غير موثق ورمزًا سداسيًا صالحًا 15 دقيقة؛ الإرسال عبر `AuthMailService`. بعد التحقق يصدر API Sanctum token.
- **دخول البريد:** الويب يستخدم جلسة Laravel؛ API يصدر token. المستخدم غير الموثق يُعاد إلى خطوة التفعيل/يُرفض دخوله.
- **استعادة كلمة المرور:** رمز 6 أرقام ورابط token، مع صلاحية موقوتة؛ نجاح API يعيد token.
- **Google للويب:** Socialite redirect ثم callback، إنشاء/تحديث الحساب وربط البريد وGoogle ID، ثم جلسة ويب؛ تدفق الهاتف يعيد deep link `mazad://auth/google/callback`.
- **Google داخل API:** `ApiController::googleLogin` يتحقق من `id_token` عبر Google tokeninfo أو `access_token` عبر userinfo إذا أُرسل أحدهما.
- **الصلاحيات:** `auth:sanctum` يحمي API الخاص؛ `auth` + `AdminMiddleware` يحمي إدارة الويب. مالك الإعلان أو admin يستطيع التعديل والحذف وفق المسارات.

## 11. النشر والتخزين

- `public/index.php` هو front controller المعتاد لـ Laravel.
- `.htaccess` في الجذر يحول المسارات إلى `public/` ويحظر ملفات/مجلدات حساسة؛ `public/.htaccess` إعداد Apache الخاص بـ Laravel.
- `HOSTINGER_DEPLOYMENT_GUIDE.md` يشرح ربط Git أو رفع ZIP، إعداد MySQL و`.env`، تهيئة المفتاح، `hostinger:setup`, migrations/seed، وأوامر cache.
- تخزين الصور في `storage/app/public`; `MediaController` يقدم fallback بدون symlink، يقيد الامتدادات إلى الصور وبعض المستندات، ويضيف `nosniff` وcache طويل.
- فاحص الملفات يقبل صور JPG/JPEG/PNG/WEBP فقط، يفحص MIME والتوقيع والامتداد والامتداد المزدوج وبعض النصوص التنفيذية، ويضع حدًا 10MB. الاسم النهائي UUID. إذا توفرت GD يحاول إعادة ترميز الصورة لإزالة metadata؛ وإلا ينسخها بعد الفحص.
- إعدادات التطبيق الفعلية تأتي من `.env` وقاعدة البيانات و`site_settings`; لا يجوز استنتاج إعداد الإنتاج من `.env.example` أو قاعدة SQLite المحلية.

## 12. الاختبارات والتوثيق

- PHPUnit مضبوط على SQLite in-memory، cache/session array، queue sync، وmail array في `phpunit.xml`.
- Feature suites تغطي المنصة الأساسية، auth والتحقق وإعادة الضبط وGoogle، broadcasts/privacy/wizard، Hostinger security/file upload، وبعض حالات WAF والوسائط.
- Flutter لديه اختبار widget واحد smoke test يضمن ظهور `MazadApp`؛ لا يوجد ضمن المصدر اختبار integration Android أو instrumentation يغطي تثبيت APK/الإقلاع الحقيقي/الإشعارات.
- `README.md` الجذري قالب Laravel افتراضي إلى حد كبير؛ و`apps/mazad_app/README.md` قالب Flutter افتراضي. الدليل التشغيلي الأكثر خصوصية للمشروع هو `HOSTINGER_DEPLOYMENT_GUIDE.md`.
- تم تشغيل `php artisan test` بنجاح في هذا التحديث: 45 اختبارًا و271 تأكيدًا.
- تم تشغيل تثبيت اعتمادات Node النظيفة ببناء حزم Node بنجاح عبر `npm ci` ثم `npm run build`; خرج Vite بنجاح إلى `public/build`.
- لم يُنفذ بعد بناء Flutter/Gradle أو تثبيت APK فعليًا في جلسة التحديث؛ لذلك لا توجد نتيجة Runtime/Gradle يمكن نسبها إلى جهاز Android حقيقي.

## 13. ملاحظات ومخاطر مثبتة أو تستحق متابعة

تفصل البنود التالية بين عيب مؤكد في الشيفرة/النشر وبين السبب الذي يحتاج دليل تشغيل.

### أ. مسارات تنزيل APK يجب توحيدها وتوثيق إصدارها

- زر الصفحة الرئيسية يستخدم `/download/android`، ويقدّم أولًا `public/downloads/mazad-syria.apk`.
- المسار الثابت `/downloads/mazad-syria.apk` لا يزال مسارًا عامًا مستقلًا؛ قد يكون اختلافه عن مسار `download/android` مصدرًا لتثبيت نسختين لا تشيران إلى نفس البناء.
- عند غياب الملف العام، route التنزيل يحاول النسخ من Flutter build directories فقط؛ لذا لا يجوز افتراض أن الملف العام دائمًا هو آخر بناء ناجح.
- قبل كل إصدار: احذف أو استبدل نسخة APK العامة بصورة متطابقة مع نسخة البناء، وثبت `SHA-256` واسم الإصدار و`versionCode` في سجل النشر.

### ب. إصلاح تعطل Android عند بدء التشغيل مرتبط بـR8/WorkManager

تمت إضافة [proguard-rules.pro](C:/Users/ahmad/mazad/apps/mazad_app/android/app/proguard-rules.pro) لحماية Room `WorkDatabase`, AndroidX WorkManager, App Startup classes و`flutter_local_notifications` من إزالة R8 أو تغييرها في build release.

هذا إجراء وقائي مرتبط بتعطل بدء التشغيل السابق، لكنه يحتاج تحققًا فعليًا على جهاز Android بإصدار release لأن اختبارات Flutter الحالية لا تشغّل Gradle أو WorkManager.

`buildTypes.release` لا يزال مرتبطًا بـ`signingConfigs.debug`. هذا غير مناسب لتحديثات دائمة؛ يجب إنتاج توقيع release مخصص وإدارة مفتاحه خارج Git عند إتمام الإصدار.

### ج. مسار Google API يسمح بغياب إثبات Google — ملاحظة أمنية عالية الأولوية

`POST /api/auth/google` عام. في `ApiController::googleLogin` يجري التحقق مع Google عند وجود `id_token` أو `access_token`، لكن فرعًا بديلًا يقبل `email` و`name` من الطلب دون إثبات Google ثم يكمل إصدار حساب/توكن. ينبغي التعامل مع ذلك كخلل في ضمان هوية Google حتى يُراجع ويُعالج؛ لا يلزم هذا السلوك لعمل المسار الصحيح الموثق. لم تُجرَ أي محاولة طلب إلى هذا المسار أثناء الفحص.

### د. Seeders تتضمن حسابات ديمو ثابتة — خطر نشر

`UserAndListingSeeder` يحتوي بيانات دخول تجريبية ثابتة وحساب admin/بائعين/مستخدمين. دليل النشر يذكر `migrate --seed`; تشغيله على إنتاج قائم قد ينشئ/يحدّث حسابات وبيانات تجريبية. لا تضع بيانات الاعتماد التجريبية في تقرير أو مستودع عام، ولا تشغّل seeder على الإنتاج قبل مراجعة محتواه وحالة قاعدة البيانات.

### هـ. Route استعادة الحظر يعمل دون تسجيل دخول

`GET /admin/security/unblock-me` في `routes/web.php` يمسح حظر عنوان IP الحالي (وكذلك سجل loopback) دون middleware مصادقة. يبدو مصممًا كمسار إنقاذ false-positive، لكنه يغير حالة الخادم بطلب GET ومن دون مصادقة؛ يجب على الفريق تقرير ما إذا كان مطلوبًا وكيفية تقييده.

### و. أمر تهيئة Hostinger قد يرجع نجاحًا رغم فشل فحوص

`HostingerSetupCommand` يطبع حالات PHP/extensions، ويحاول الاتصال بقاعدة البيانات ويطبع الخطأ عند الفشل، لكنه في النهاية يعيد `Command::SUCCESS` على المسار الطبيعي حتى بعد خطأ اتصال قاعدة البيانات أو غياب extension. لذلك لا ينبغي اعتبار exit code صفر إثباتًا أن كل فحوص الإعداد نجحت؛ اقرأ مخرجات كل فحص. كما أن نجاح الأمر لا يثبت نجاح التطبيق end-to-end.

### ز. إعدادات WAF/Proxy وقابلية false-positive

- Middleware الأمان عالمي ويفحص URI وبيانات الطلب بأنماط نصية SQLi/XSS/path traversal/scanner، ويستثني عدة مسارات مثل الإدارة والأصول وGoogle callback.
- حظر الدخول التلقائي بعد 5 محاولات فاشلة خلال 15 دقيقة؛ بعض الهجمات الحرجة تؤدي لحظر 48 ساعة، ومحاولات رفع خطرة متكررة قد تؤدي لحظر 24 ساعة.
- `trustProxies(at: '*')` يجعل عنوان IP يعتمد على Proxy headers؛ يلزم التأكد أن بيئة Hostinger/CDN تضبطها بطريقة موثوقة. قواعد WAF النصية قد تصنف إدخالات مشروعة على أنها هجوم؛ توجد اختبارات خاصة لمنع false-positive في رفع الصور.
- `SecurityUnblockCommand` ولوحة الأمان يتيحان إدارة الحظر والسجلات.

### ح. غياب تقارير crash على التطبيق

أخطاء Flutter تُرسل إلى `debugPrint`، وبعض المعالجات تعتبر الأخطاء asynchronous handled. لا يظهر Firebase Crashlytics أو Sentry أو خدمة telemetry في dependencies. لذلك لا يستطيع الخادم أو المستودع كشف stack trace من جهاز المستخدم تلقائيًا. لا توجد بيانات Logcat مرفقة بالفحص، ولا يمكن تأكيد crash معين.

### ط. الموقع يستعمل CDN لأصول الواجهة

القالب `layouts/app.blade.php` يحمل Tailwind عبر CDN، إضافة إلى Google Fonts وAlpine.js وFont Awesome عبر مصادر خارجية. المتصفح أعاد تحذير Tailwind بأن CDN غير مخصص للإنتاج. هذا تحذير أداء/اعتمادية ويب، وليس دليلًا على انهيار APK.

### ي. هوية العرض ديناميكية

إعادة العلامة الجديدة مضمنة في الكود والإعدادات الافتراضية وMigration رقم `2026_12_13_000001_rebrand_to_safqah`.

القيم الحالية التي يجب اعتبارها مرجعية هي `صفقه Safqah` للويب والتطبيق و`Safqah` للاسم اللاتيني. اسم قاعدة الإنتاج الفعلي يجب التحقق منه عبر migration و`site_settings` بعد النشر، مع عدم الاعتماد فقط على `.env.example`.

## 14. ما تم التحقق منه على الموقع الحي

وقت الفحص السابق:

- الصفحة الرئيسية على `https://mazad.ahmadinsights.online/` فتحت، وزر APK فيها يؤدي إلى `/download/android`.
- `GET /api/settings`, `/api/categories`, و`/api/listings` أعادت HTTP 200 وJSON.
- ترويسة PHP للموقع أظهرت PHP `8.3.37` خلف Hostinger/HCD.

بعد التحديث الأخير، لم تُعاد زيارة الحالتين الحية لنسخة APK والهوية الجديدة؛ لذلك لا توثق هذه النتيجة أن الاسم الجديد أو ملف APK الجديد قد نُشرا على النطاق. التوثيق الموثوق هو تشغيل migration والنشر ثم فحص الواجهة وحجم/hash ملف التنزيل.
- هذه اختبارات قراءة عامة فقط؛ لا تثبت نجاح تسجيل الدخول، الإرسال بالبريد، رفع الصور، أي عملية database mutation، أو توافق تطبيق Android مع كل الأجهزة.

## 15. خريطة التعامل مع الأعطال المستقبلية

| العرض | أول ملفات/طبقات تُراجع |
|---|---|
| فشل تحميل الصفحة أو 500 | `public/index.php`, `.htaccess`, `bootstrap/app.php`, `.env` (دون مشاركته)، `storage/logs`, `routes/web.php`, controller/view المعني. |
| API يعيد 401/403 | `routes/api.php`, Sanctum config، `ApiController`, token المحفوظ، و`SecurityFirewallMiddleware`/IP المحظور. |
| الصفحة تعرض بيانات قديمة/اسمًا خاطئًا | `SiteSetting`, `api_settings_v1`/cache، DB production، `HomeController`, Blade، و`AppConfig` بالموبايل. |
| إنشاء/تعديل إعلان أو صورة يفشل | `CreateListingWizardView`, `ListingController`/`ApiController`, `ListingService`, `SecureFileUploadService`, PHP upload limits/GD، migrations، صلاحيات `storage/app/public` و`MediaController`. |
| التطبيق لا يثبت/لا يحدث | مصدر APK الدقيق، hash، package/applicationId، Android SDK، versionCode، توقيع release/debug، ABI وإصدار Android. |
| التطبيق يثبت ثم يغلق عند الفتح | APK المعني بالـhash، Android Logcat لـ`FATAL EXCEPTION`/native crash، `main.dart` initialization، plugins، Manifest، `MainActivity`, WorkManager، وإصدار Android/الجهاز. لا تستنتج السبب من نجاح صفحة Laravel في المتصفح. |
| Google Sign-In يفشل | OAuth client IDs في Android/Dart و`.env`/`config/services.php`، aud/azp للـID token، Google console redirect URI، SHA certificate، deep link، وAPI `googleLogin`. |
| الإشعارات لا تظهر | إذن Android 13+، notification channel، `AppNotificationService`, Worker/WorkManager، `notifications/feed`, token، battery restrictions، وبيانات last-seen. |
| حظر مستخدم سليم | Proxy IP headers، `SecurityMonitorService`, cache، WAF patterns، سجلات `security_logs` و`login_attempts`, واختبارات upload false-positive. |

لتحليل crash حقيقي، يحتاج المهندس إلى: **الرابط/المسار الذي نُزّل منه APK، SHA-256 للملف على الجهاز، نوع الجهاز وإصدار Android، هل الانهيار مباشرة أم بعد شاشة/عملية معينة، وLogcat stack trace عند إعادة الإنتاج**. لا توجد هذه الأدلة ضمن المستودع.

## 16. تعليمات لمساعد أو مهندس يستلم المشروع

1. اعتبر Laravel هو backend وواجهة الموقع، وFlutter هو عميل منفصل؛ لا تخلط Flutter Web scaffold مع موقع Blade المنشور.
2. ابدأ تتبع أي عطل من route → controller → service → model/migration → view/API client، ولا تفترض أن نجاح الويب يثبت سلامة التطبيق الأصلي.
3. لا تقرأ `.env` أو تطبع tokens/passwords؛ استخدم `.env.example` لفهم أسماء الإعدادات فقط.
4. لا تشغّل `migrate --seed` على الإنتاج بلا مراجعة seeders ونسخة احتياطية وموافقة.
5. قبل تعديل API، راجع مستهلكه في `apps/mazad_app/lib/main.dart` والـwidgets، وعقد JSON الحالي واختبارات Feature.
6. قبل تعديل الملفات أو حذف بيانات، تحقق من حالة Git؛ كان هناك ملف مستخدم غير متتبع عند الفحص.
7. بالنسبة لتوزيع Android، لا تخلط بين `/download/android` والمسار الثابت `/downloads/mazad-syria.apk`; تحقق من hash للتنزيل النهائي ومن التوقيع ومصدر البناء.
8. عند مراجعة إعادة العلامة، راجع migration الجديدة وكافة إعدادات `site_settings` وملفات الأصول والأيقونات؛ لا تعتمد على نصوص قديمة باسم مزاد أو Mazad.
9. عند نشر إصدار Android release، تحقق من قواعد R8/ProGuard والتوقيع الحقيقي ونسخة WorkManager/Room على جهاز فعلي، وليس على build debug فقط.
10. افصل بين المؤكد والمحتمل: سجل Android، سجلات Hostinger، إعداد قاعدة الإنتاج، وبيئة Google OAuth ليست مضمنة بالكامل في المستودع.

## 17. خلاصة التسليم

المشروع الآن منصة Laravel + Flutter تحمل هوية «صفقه Safqah»، بقاعدة بيانات علائقية وAPI Sanctum وموقع Blade ولوحة إدارة. تحديث المراجعة الأحدث يشمل migration لإعادة العلامة، أيقونة ومحتوى جديدين، وقواعد R8 لحماية Room/WorkManager، ونجاح اختبارات Laravel وبناء Vite.

أهم نقاط المتابعة المتبقية هي توحيد مساري APK والتحقق من SHA-256، استبدال توقيع release-debug بمفتاح إنتاج حقيقي، fallback مصادقة Google API دون إثبات token، بيانات دخول تجريبية داخل Seeder، route ذاتي لفك الحظر غير مصادق، وعدم وجود crash telemetry. إصلاح R8 قد يعالج تعطل بدء التشغيل المرتبط بـWorkManager، لكنه لا يثبت وحده سلامة الجهاز؛ يحتاج تحقق release وLogcat وحالة Build عند حدوث الانهيار.

