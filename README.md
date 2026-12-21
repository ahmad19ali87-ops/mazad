# صفقه Safqah

[![CI](https://github.com/ahmad19ali87-ops/mazad/actions/workflows/ci.yml/badge.svg)](https://github.com/ahmad19ali87-ops/mazad/actions/workflows/ci.yml)

منصة سورية للإعلانات المبوبة: بيع وشراء السلع الجديدة والمستعملة، العقارات، السيارات، الوظائف والخدمات.
تتكوّن من **موقع ويب ولوحة إدارة** (Laravel) و**REST API** و**تطبيق أندرويد** (Flutter).

- الموقع: <https://mazad.ahmadinsights.online>
- تنزيل التطبيق: <https://mazad.ahmadinsights.online/download/android>

---

## الميزات

- إعلانات بأنواع: بيع، مطلوب، إيجار، مطلوب للإيجار، عرض عمل، بحث عن عمل.
- أقسام وفروع، وتصفية حسب المحافظة والمنطقة والسعر والحالة، وبحث نصي.
- الإعلانات المميزة (VIP) وتثبيت الإعلان في أعلى القسم.
- «تم البيع»: يبقى الإعلان ظاهراً بشارة، ويُرتّب في آخر النتائج.
- متاجر البائعين، المتابعة، المفضلة، التعليقات، وأزرار واتساب والاتصال.
- تسجيل بالبريد مع رمز تحقق سداسي، وتسجيل الدخول بحساب Google (ويب وتطبيق)، واستعادة كلمة المرور.
- إشعارات داخل التطبيق وبث إداري (تطبيق وبريد إلكتروني).
- حذف الحساب وبياناته من الويب والتطبيق.
- لوحة إدارة: الإعلانات، المستخدمون، الأقسام، البنرات، التعليقات، البث، المظهر والإعدادات، والأمان.
- تحسين محركات البحث: `sitemap.xml`، وسوم `meta` وOpen Graph وcanonical.

## التقنيات

| الطبقة | التقنية |
|---|---|
| الخادم | PHP 8.2+، Laravel 12، Laravel Sanctum، Laravel Socialite |
| الواجهة | Blade، Alpine.js، Tailwind CSS، Vite |
| قاعدة البيانات | MySQL/MariaDB في الإنتاج، SQLite للتطوير والاختبارات |
| التطبيق | Flutter (Dart)، واجهة عربية RTL |
| الاستضافة | Hostinger خلف Cloudflare |
| الجودة | PHPUnit، `flutter analyze` و`flutter test`، GitHub Actions |

## هيكل المشروع

```text
mazad/
├── app/                    # Controllers, Models, Middleware, Services, أوامر artisan
├── apps/mazad_app/         # تطبيق Flutter
│   ├── lib/                #   main.dart + widgets + services
│   └── android/            #   إعدادات أندرويد والتوقيع
├── database/               # migrations و seeders
├── public/downloads/       # ملف APK المنشور (mazad-syria.apk)
├── resources/views/        # قوالب Blade (الموقع ولوحة الإدارة)
├── routes/                 # web.php و api.php
├── tests/                  # اختبارات PHPUnit
└── .github/workflows/      # CI
```

---

## التشغيل المحلي (الخادم والموقع)

المتطلبات: PHP 8.2+ مع الإضافات (`mbstring`, `pdo_sqlite` أو `pdo_mysql`, `gd`, `fileinfo`, `openssl`, `curl`)، وComposer، وNode.js 20+.

```bash
git clone https://github.com/ahmad19ali87-ops/mazad.git
cd mazad
composer install
cp .env.example .env
php artisan key:generate
```

`.env.example` مضبوط على MySQL (إعدادات الإنتاج). للتطوير المحلي السريع غيّر في `.env`:

```ini
DB_CONNECTION=sqlite
SESSION_DRIVER=file
```

وأنشئ ملف القاعدة (`database/database.sqlite`)، ثم:

```bash
php artisan migrate
npm install && npm run build
php artisan serve
```

أو استخدم `composer dev` لتشغيل الخادم والطابور والسجلات وVite معاً. الأمر `composer setup` يفترض أن قاعدة بيانات `.env` جاهزة لأنه يشغّل الهجرات.

### بيانات تجريبية (للتطوير فقط)

```bash
php artisan db:seed
```

يزرع المحافظات والأقسام دائماً. أما **الحسابات والإعلانات التجريبية** (بكلمات مرور معروفة) فتُزرع فقط عندما تكون `APP_ENV` هي `local` أو `testing`، ويتخطاها الأمر في الإنتاج.

### إنشاء مدير

```bash
php artisan admin:create you@example.com --name="اسمك"
```

يطلب كلمة المرور بشكل مخفي (12 حرفاً على الأقل). إن كان البريد موجوداً يرقّيه إلى مدير ويعيّن كلمة المرور الجديدة.

### الاختبارات

```bash
composer test         # أو: php artisan test
```

## إعدادات البيئة (`.env`)

انسخ `.env.example` واضبط على الأقل:

| المفتاح | الوصف |
|---|---|
| `APP_URL` | عنوان الموقع الكامل مع `https` في الإنتاج |
| `DB_*` | اتصال قاعدة البيانات |
| `MAIL_*` | SMTP لرسائل التفعيل واستعادة كلمة المرور والبث |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | تسجيل الدخول بحساب Google |

> لا ترفع `.env` ولا أي مفاتيح إلى Git أبداً.

---

## تطبيق Flutter

```bash
cd apps/mazad_app
flutter pub get
flutter analyze
flutter test
flutter run
```

عنوان الخادم في `lib/main.dart` داخل `AppConfig`: اجعل `useLocalHost = true` للتجربة على خادمك المحلي، وأعده إلى `false` قبل بناء النسخة المنشورة.

### بناء APK موقّع ونشره

1. أنشئ ملف `apps/mazad_app/android/key.properties` (مستبعد من Git) بالمفاتيح: `storePassword` و`keyPassword` و`keyAlias` و`storeFile`، وضع ملف الـ keystore `.jks` خارج المستودع أو ضمن المسارات المستبعدة.
2. ارفع رقم الإصدار في `pubspec.yaml` وحدّثه في إعدادات الموقع من لوحة الإدارة.
3. ابنِ:
   ```bash
   flutter build apk --release
   ```
4. انسخ `build/app/outputs/flutter-apk/app-release.apk` إلى `public/downloads/mazad-syria.apk` وارفعه مع باقي التعديلات.

---

## النشر على Hostinger

```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan hostinger:setup     # فحص الإضافات وتجهيز مجلدات التخزين
php artisan config:clear && php artisan cache:clear && php artisan view:clear
```

- مجلد `public/build` (واجهة Vite المبنية) **مستبعد من Git**، فلن يصل مع `git pull`. ابنِه بـ`npm run build` (محلياً ثم ارفعه، أو على الخادم إن توفّر Node.js).
- الصور تُخدم عبر `/storage/...`، ومسار احتياطي (`MediaController`) يعمل إن تعذّر الرابط الرمزي.

## الأمان

- **جدار حماية** (`SecurityFirewallMiddleware`): حظر IP، كشف SQLi وXSS وTraversal، سجل أمني، ولوحة مراقبة في الإدارة.
- **الثقة بالـ proxy**: `bootstrap/app.php` يثق بنطاقات Cloudflare فقط، فلا يمكن تزوير عنوان IP عبر الـ headers. راجع النطاقات من <https://www.cloudflare.com/ips/> وحدّثها عند تغيّرها.
- **الصور المرفوعة**: فحص الامتداد وMIME والمحتوى الثنائي واكتشاف الملفات متعددة الصيغ (polyglot)، ويُهمل اسم الملف القادم من العميل.
- **تحديد المعدّل** على مسارات المصادقة، وكلمات المرور مشفّرة، ورموز التحقق تنتهي بعد 15 دقيقة.
- فك حظر IP من الطرفية:
  ```bash
  php artisan security:unblock --list
  php artisan security:unblock 203.0.113.5
  ```

للإبلاغ عن ثغرة، راسل `info@ahmadinsights.online` ولا تفتح Issue علنياً.

## واجهة API (مختصر)

عامة: `GET /api/settings` · `/api/banners` · `/api/categories` · `/api/locations` · `/api/listings` · `/api/listings/{idOrSlug}` · `/api/sellers/{id}`

محمية بـ Sanctum (`Authorization: Bearer <token>`): الملف الشخصي وتعديله وحذفه، إعلاناتي، المفضلة، المتابعة، التعليقات، تمييز «تم البيع»، الإشعارات.

التسجيل والدخول عبر `POST /api/register` و`/api/login` و`/api/auth/google`، والتحقق واستعادة كلمة المرور عبر `/api/verify-email` و`/api/forgot-password` و`/api/reset-password`، وكلها بتحديد معدّل. راجع `routes/api.php` للقائمة الكاملة.

## التكامل المستمر (CI)

عند كل `push` على `main` وكل Pull Request يشغّل GitHub Actions: اختبارات Laravel وبناء Vite، ثم `flutter analyze` و`flutter test`. الإعداد في `.github/workflows/ci.yml`.

## المطوّر

أحمد محسن العلي — <https://ahmadinsights.online>
mailto:ahmad19ali87@gmail.com
