# التقرير التقني المعاد للفحص - منصة «صفقه Safqah»

**تاريخ الفحص:** 2026-12-21  
**المستودع:** `ahmad19ali87-ops/mazad`  
**الفرع:** `main`  
**آخر commit في المستودع:** `99ecb46ec9eefaba8fd50cb93ff17d1933fb87c5`  
**عنوان الموقع الحي:** `https://mazad.ahmadinsights.online`  
**مسار العمل:** `C:\Users\ahmad\mazad`

> هذا الفحص يجمع حالة Git الحالية، شيفرة المشروع، نتائج الاختبارات والبناء، ونتائج فحص الخادم الحي في تاريخ الفحص. لم تُقرأ قيم الأسرار أو مفاتيح الدخول من ملف `.env`.

---

## 1. الملخص التنفيذي

مشروع «صفقه Safqah» نظام سوق مبوبة سورية يجمع:

- خادم Laravel 12 وواجهة Blade للموقع ولوحة الإدارة.
- REST API مبني على Laravel Sanctum لتطبيق Flutter.
- تطبيق Flutter متعدد المنصات مع دعم واجهة عربية واتجاه RTL.
- إدارة الإعلانات والمستخدمين والتصنيفات والمواقع والصور والمفضلة والمتابعة والتعليقات والبث الإشعاري.

نتائج الفحص:

- الموقع الحي يستجيب بنجاح ومسار `/api/settings` يعمل ويعيد إعدادات المنصة.
- مسار sitemap.xml ومسار تنزيل APK يعملان.
- الواجهة الويب مبنية بنجاح عبر Vite.
- تطبيق Flutter يتحقق داخلياً دون أي Issues من `flutter analyze`.
- اختبارات Flutter الناجحة الحالية تمر، لكن اختبار الواجهة لا يشير إلى تغطية وظائف حقيقية.
- اختبارات Laravel فيها فشل واحد حالي من أصل 57 اختباراً.
- توجد تغييرات يدوية غير محفوظة في ملفات Backend وFlutter والواجهة والاختبارات.
- لا توجد آلية دفع أو حجز أو إتمام معاملات مالية حقيقية مثبتة في المشروع.

---

## 2. مراجعة حالة Git

### حالة الفرع

الحالة عند الفحص:

- الفرع: `main`
- التتبع: متصل بـ origin/main ولا توجد اختلافات commit قادمة أو خارجة ظاهرة.
- آخر commit: `feat: persistent VIP strip across pages, category top pinning, app version in settings, and SEO sitemap.xml`
- تاريخ commit الأخير: 2026-12-20 04:48:06 +0300.

الملفات المعدلة غير المحفوظة هي:

| الملف | نطاق التعديل الظاهر |
|---|---|
| `app/Http/Controllers/Api/ApiController.php` | بائعون، حساب المستخدم، تعديل الملف، حذف الحساب |
| `app/Http/Controllers/AuthController.php` | حذف الحساب عبر الويب وتنظيف العلاقات والجلسة |
| `apps/mazad_app/lib/main.dart` | شاشة البائع، واتساب/الاتصال، واجهة تفاصيل الإعلان والتعديلات الواسعة |
| `resources/views/listings/show.blade.php` | تحسينات صفحة الإعلان |
| `resources/views/user/dashboard.blade.php` | واجهة حساب وحذف الحساب |
| `routes/api.php` | مسار صفحة البائع ومسار حذف الحساب |
| `routes/web.php` | مسار حذف الحساب |
| `tests/Feature/BroadcastPrivacyAndWizardTest.php` | اختبارات متجددة للميزات والبائع والحذف وغيرها |
| `tests/Feature/SecurityFirewallTest.php` | اختبارات جدار الحماية والـ client IP |

إجمالي التغييرات غير المحفوظة: **9 ملفات معدلة، 1430 إضافة و456 حذف تقريبياً**.

### آخر خمسة commits

```text
99ecb46 feat: persistent VIP strip across pages, category top pinning, app version in settings, and SEO sitemap.xml
9cecfd1 Security: remove unauthenticated IP unblock route
e06556f Fix broadcast email action URL
6fb53bd Update mazad app config and listing view
98aee55 Release Safqah Android v1.0.0 signed APK
```

آخر التغييرات المؤكدة تضمنت:

- شريط إعلانات VIP ثابت عبر الصفحات.
- تثبيت الإعلانات في أعلى التصنيف.
- كشف إصدار تطبيق الجوال من إعدادات الموقع.
- إصدار sitemap.xml.
- إزالة مسار فك الحظر غير المصادق عليه.
- إصلاح رابط عمل رسائل البث الإداري.
- بناء APK موقّع.

---

## 3. التقنيات والإصدارات

### الويب والخادم

| العنصر | الإصدار المثبت/المعلن |
|---|---|
| PHP | 8.2.12 |
| Laravel | 12.x |
| Laravel Sanctum | 4.x |
| Laravel Socialite | 5.31 |
| PHPUnit | 11.5 |
| Composer | 2.10.3 |
| Node.js | 20.20.2 |
| npm | 10.8.2 |
| Vite | 7.3.8 |
| Tailwind CSS | 4.0 |
| Laravel Vite Plugin | 2.0 |

قاعدة بيانات التطوير يمكن أن تكون SQLite، في حين أن نموذج `.env.example` يهيئ بيئة Hostinger باستخدام MySQL/MariaDB. لا يثبت وجود SQLite وحده إعداد قاعدة بيانات الإنتاج.

### تطبيق Flutter

| العنصر | الإصدار |
|---|---|
| Flutter | 3.47.7 stable |
| Dart | 3.13.5 |
| إصدار التطبيق | 1.0.0+1 |
| Android applicationId | `com.mazad.syria.mazad_app` |
| Java/Kotlin target | 17 |

حزم Flutter الرئيسية: `http`، `shared_preferences`، `google_sign_in`، `app_links`، `image_picker`، `cached_network_image`، `share_plus`، `url_launcher`، `intl`، `shimmer` و`flutter_local_notifications`.

---

## 4. المعمارية

```text
المتصفح ─────────┐
                │ HTTPS
تطبيق Flutter ──┼── Laravel 12
                │      ├── Blade / Web Routes
                │      ├── Sanctum / API Routes
                │      ├── Controllers
                │      ├── Eloquent Models
                │      ├── Security Middleware
                │      ├── Mail / Socialite
                │      └── File / Cache / Database
                └────────── Cloudflare / Hostinger
```

آليات المصادقة الفعلية في المشروع:

- جلسة Laravel للمتصفح.
- Sanctum bearer tokens لتطبيق الجوال.
- Google OAuth/ID Token حسب سطح الواجهة.
- رموز تحقق بريدية من ستة أرقام.
- رموز إعادة تعيين كلمة المرور ورابط إعادة تعيين.

---

## 5. هيكل المشروع والحجم

الحزم المصدرية المفحوصة:

- 45 ملف PHP داخل `app/`.
- 17 نموذج Eloquent.
- 16 migration.
- 8 ملفات اختبار PHP.
- 6 ملفات Dart داخل `apps/mazad_app/lib`.

الهيكل الرئيس:

```text
mazad/
├── app/
│   ├── Http/Controllers/
│   ├── Http/Middleware/
│   ├── Models/
│   ├── Providers/
│   └── Services/
├── apps/mazad_app/
│   ├── lib/
│   ├── android/
│   ├── ios/
│   ├── web/
│   └── test/
├── database/migrations/
├── public/build/
├── public/downloads/
├── resources/views/
├── routes/
├── tests/
├── storage/
└── PROJECT_TECHNICAL_REPORT.md
```

---

## 6. مسارات الويب وAPI

### مسارات الويب الرئيسة

- الصفحة الرئيسية والتصنيفات والمسارات المختصرة للعمل والخدمات والشراء والإيجار والإعلانات المميزة.
- تصفح الإعلان وإنشاءه وتعديله وحذفه والمفضلة وحالة البيع.
- التعليقات والمتابعة والبائعون.
- التسجيل وتسجيل الدخول وGoogle ومراحل التفعيل وإعادة كلمة المرور.
- لوحة المستخدم والإشعارات والملف الشخصي وحذف الحساب.
- سياسة الخصوصية والشروط.
- sitemap.xml.
- لوحة الإدارة للإعلانات والمستخدمين والتصنيفات والبنرات والبث والأمان والمظهر والتعليقات.
- تنزيل APK عبر `/download/android`.

### مسارات API العامة

- `/api/settings`
- `/api/banners`
- `/api/categories`
- `/api/locations`
- `/api/listings`
- `/api/listings/{idOrSlug}`
- `/api/listings/resolve/{slug}`
- `/api/sellers/{id}`
- `/api/notifications/feed`

### مصادقة API

المسارات محمية بـ `throttle:auth` للتسجيل والدخول وGoogle والتحقق وإعادة تعيين كلمة المرور.

المسارات المحمية بـ Sanctum تشمل:

- الملف الشخصي وتعديله وحذفه.
- لوحة المستخدم والإعلانات.
- المفضلة والمتابعة والتعليقات وحالة البيع.
- الإشعارات وتسجيل الخروج.

التغييرات غير المحفوظة أضافت حذف الحساب نهائياً عبر الويب والـ API بعد حماية حساب المدير.

---

## 7. نماذج البيانات

النماذج الرئيسية:

- `User`
- `Listing`
- `ListingImage`
- `Category`
- `Subcategory`
- `Governorate`
- `Region`
- `District`
- `Comment`
- `Follow`
- `InAppNotification`
- `AdminBroadcast`
- `Banner`
- `SiteSetting`
- `BlockedIp`
- `LoginAttempt`
- `SecurityLog`

أنواع الإعلانات المدعومة:

- `sale`
- `wanted`
- `rent`
- `rent_wanted`
- `job_seek`
- `job_offer`

---

## 8. الميزات الممثلة في الشيفرة

- عرض الإعلانات والتصفية حسب التصنيف والحالة والموقع.
- تثبيت الإعلانات المميزة والمثبتة وإعدادات الظهور.
- متاجر البائعين وقوائم إعلاناتهم النشطة.
- متابعة البائعين والمفضلة والتعليقات.
- إنشاء الإعلان عبر Wizard مع شروط ورسوم مفصلة.
- إعلانات وظائف والبحث عن عمل مع تنبيهات وشروط منفصلة.
- التحقق من البريد ورمزاً سداسياً صالحاً لمدة 15 دقيقة.
- Google Sign-In على الويب والتطبيق.
- إرسال الإشعارات داخل التطبيق والبريد الإداري.
- شريط إشعارات/Broadcast مع سلوك تخزين وكاش منفصل.
- حذف الحساب وإعلاناته وتفاعلاته عبر مسارات الويب والـ API.
- تنزيل التطبيق Android من الموقع.
- sitemap.xml وقابلية تعديل الاسم والإصدار والخصوصية من لوحة الإدارة.

---

## 9. الأمان والحماية

### جدار الحماية

الميدلوير العام يطبق حالياً ما يلي:

- حظر عناوين IP المسجلة عندما لم تنته صلاحيتها.
- استثناء localhost ومسارات الإدارة وتسجيل الدخول من الحظر.
- فحص SQL injection وXSS وTraversal ومسارات الفحص الآلي.
- إرجاع JSON موحد لطلبات API وصفحة حظر لطلبات الويب.
- رفض الهجمات وتسجيلها في نظام المراقبة.
- إضافة رؤوس أمان عامة للردود.

رؤوس الأمان المفحوصة في الوب الحي والمحلي تشمل:

- `X-Frame-Options: SAMEORIGIN`
- `X-XSS-Protection: 1; mode=block`
- `X-Content-Type-Options: nosniff`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy`

### ملحقات الأمان

- كلمات المرور مشفرة بواسطة Laravel hashing.
- كود التحقق وإعادة كلمة المرور تنتهي بعد 15 دقيقة.
- رفع الصور يفحص الامتداد وMIME والمحتوى الثنائي وبيانات XMP ومسارات التخزين.
- مسار فك الحظر غير المصادق عليه تمت إزالته من commit الأخير.
- لوحة الإدارة محمية بـ Auth + middleware الإدارة.

### نتائج مراجعة الثقة والعناوين

ملف `bootstrap/app.php` يستخدم حالياً:

```php
$middleware->trustProxies(at: '*');
```

هذا يسمح بالاعتماد على رؤوس بروكسي متقدمة، لكنه واسع ويحتاج تقييداً بعناوين Cloudflare أو الـ proxy موثوقة فعلياً. الاختبار الحالي الخاص بـ X-Forwarded-For فشل لأن المستودع اختبر REMOTE_ADDR بينما Laravel وtrustProxies الكلي استخدما عنوان الـ forwarded value.

يجب عدم اعتماد هذا الإعداد على أنه حماية ضد تزوير IP؛ استخدم `REMOTE_ADDR` أو نطاقات proxy موثوقة فقط وفق بيئة الاستضافة.

---

## 10. اختبار Laravel

تم تنفيذ:

```powershell
php artisan test
```

النتيجة:

- **56 اختباراً ناجحاً**
- **1 اختبار فاشل**
- **326 تأكيداً**
- المدة: 18.86 ثانية

الاختبار الفاشل هو:

```text
Tests\Feature\SecurityFirewallTest
test_request_ip_is_not_spoofed_by_untrusted_headers
```

القيمة المتوقعة: `198.51.100.10`  
القيمة الفعلية: `203.0.113.99`

سبب النتيجة هو اعتماد middleware الثقة الواسع في الاختبار؛ الـ header غير الموثوق أصبح هو عنوان الطلب عبر `request->ip()`. هذا يمثل خللاً في سياسة تحديد IP أو في الاختبار، ويجب حسمه قبل الاعتماد الإنتاجي للحظر الآلي.

بقية الاختبارات الناجحة غطت:

- التسجيل والتحقق وإعادة كلمة المرور.
- Google OAuth وGoogle ID Token.
- خصائص البث وWizard وملف البائع وحذف الحساب.
- خصوصية API والإدارة.
- رفع الصور والامتدادات وMIME وpolyglot والخزائن.
- صفحة الرئيسية وواجهات API والفرز والفئات والتعليقات والمتابعة.
- الحظر واللوحة والتنزيل والإشعارات والمعتدلين.
- جدار الحماية وXSS وSQLi وTraversal والـ headers.

---

## 11. بناء الواجهة

تم تنفيذ:

```powershell
npm run build
```

النتيجة ناجحة:

- 62 module تم تحويلها.
- CSS الناتج: 106.04 kB.
- JS الناتج: 60.15 kB.
- تم إنشاء `public/build/manifest.json`.

---

## 12. فحص تطبيق Flutter

تم تنفيذ:

```powershell
flutter analyze
flutter test
```

نتائج `flutter analyze`:

- لا توجد Issues.

نتائج `flutter test`:

- الاختبار ناجح بالكامل.
- توجد رسالة وقت تشغيل في smoke test:

```text
Notification init error: LateInitializationError:
Field '_instance@1187271368' has not been initialized.
```

رغم نجاح الاختبار، الرسالة تدل على أن تهيئة الإشعارات المحلية ليست خالية تماماً من أخطاء بيئة الاختبار. اختبار Flutter الحالي هو smoke test بسيط ولا يغطي التدفقات الفعلية للمستخدم.

ملف التطبيق يحتوي أيضاً تغييرات غير مؤمنة من Git تضيف:

- رابط WhatsApp يتضمن عنوان الإعلان تلقائياً.
- زر اتصال مباشر.
- بطاقة بائع قابلة للانتقال إلى متجر البائع.
- عداد متابعين ومحافظة البائع.

---

## 13. حالة ملف APK

تم التحقق من الملف:

- المسار: `public/downloads/mazad-syria.apk`
- الاسم عند التنزيل: `Safqah.apk`
- الحجم: `59,369,208` بايت تقريباً 56.61 MiB.
- آخر تعديل: 2026-12-20 04:46:51.
- مسار الويب الحي يعيد HTTP 200 ويضبط نوع الملف إلى `application/vnd.android.package-archive`.

لم يتم:

- تنزيل التوقيع وفحص SHA-256 داخلياً.
- تثبيت APK على جهاز Android فعلي.
- إكمال اختبار تسجيل دخول أو إنشاء إعلان على نسخة Android حية.

---

## 14. فحص الخادم الحي

تم فحص النطاق الحي:

- الصفحة الرئيسية `/`: HTTP 200.
- `/api/settings`: HTTP واستجابة JSON ناجحة.
- `/sitemap.xml`: يعمل ويعيد XML مع روابط الموقع والإعلانات المتاحة.
- `/download/android`: HTTP 200 ويعيد ملف 56.61 MiB.
- الاستجابة تتضمن Cloudflare وHostinger وLiteSpeed.
- ملفات الجلسة وXSRF تُرسل عبر HTTPS وSamesite=Lax.
- رؤوس الأمان الضرورية موجودة.

الإعدادات الحية التي ظهرت عبر API:

- اسم الموقع: صفقه Safqah.
- تسجيل Google مفعّل.
- ميزتا المطلوبة والوظائف مفعّلَتان في التطبيق.
- اعتماد الإعلان موجود كإعداد ديناميكي.
- إصدار التطبيق: `1.0.0+1`.

لا يعني هذا الفحص نجاح جميع التدفقات الحساسة مثل الدفع أو الإشعارات أو رفع الصور؛ لا يمكن إثباتها بدون حسابات اختبار موثقة.

---

## 15. مخاطر فنية ووقف نشر

### أولويات تمنع الاعتماد التشغيلي الكامل

1. إصلاح أو تقييد سياسة trust proxies ومراجعة اختبار عنوان IP.
2. عدم التراجع عن الحظر عن طريق مسارات كشفية غير مصادق عليها؛ التأكد من حمايتها في النشر الحي.
3. تأمين اختبار `/admin/security/block` ضد ادخال IP غير صالح أو نطاقات شبكة خطرة.
4. مراجعة حذف الحساب للتأكد من حذف أو تعطيل جميع الصور والتفاعلات والسجلات المرتبطة حسب سياسة الخصوصية.
5. عدم نشر التغييرات غير المحفوظة دون مراجعة diff كاملة واختبارات إضافية.

### أولويات أمنية عالية

- عدم وضع مفاتيح أو أسرار داخل Flutter أو Git أو public.
- التحقق من إحصائية `.env` و`APP_KEY` و`key.properties` والـ keystore خارج المستودع.
- تقييد trust proxies والـ forwarded headers على Cloudflare/Proxy الفعلي.
- تفعيل وتوثيق backup وmigration وrollback لقاعدة الإنتاج.
- إضافة اختبارات SMTP وربط البريد وعدم الاعتماد فقط على array/queue sync.

### أولويات جودة وتشغيل

- استبدال smoke test Flutter باختبارات تدفقات المصادقة والإعلانات والتصفية والروابط.
- إضافة CI لاختبار PHP وبناء Vite وتحليل Flutter واختبار APK.
- توحيد README ليطابق المشروع بدلاً من قالب Laravel الافتراضي.
- توثيق API باستخدام OpenAPI.
- إضافة اختبارات لثقة proxy، الحظر، الكاش، وحذف الحساب.
- مراجعة استخدام الكاش والسجلات عند الحظر المؤقت والمنتهي.

---

## 16. التقييم النهائي

المشروع في حالة تنفيذ متقدمة وقابلية تشغيل عالية لأسطح الويب والتطبيق، ويظهر أنه منشور فعلياً ويخدم إعدادات وملفات حية.

لكن الفحص الجديد يرفع حدتين حاجتين:

1. **الفشل الحالي في اختبارات Laravel** مرتبط مباشرة بجدار الحماية وتحديد عنوان IP، وليس مشكلة عابرة.
2. **جدار الحماية واسع الثقة في Proxy headers** وقد يسبب حظر عنوان خاطئ أو قبول عناوين مزيفة عند إعداد خاطئ.

بناء الواجهة ناجح، Flutter يحلل بدون مشاكل، والموقع الحي وAPI وAPK يعملون بشكل ظاهر. لن تعتبر النسخة جاهزة لإطلاق نهائي حتى إصلاح فحص IP وإجراء اختبارات تدفق Android على جهاز فعلي.

---

## 17. أوامر التشغيل والصيانة

### الخادم والواجهة

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run dev
php artisan serve
```

### فحص الجودة

```powershell
php artisan test
npm run build

cd apps/mazad_app
flutter analyze
flutter test
flutter build apk --release
```
