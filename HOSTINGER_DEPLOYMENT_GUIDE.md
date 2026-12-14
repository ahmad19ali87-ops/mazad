# دليل رفع وتشغيل منصة «مزاد سوريا» على Hostinger

هذا المشروع تطبيق Laravel 12 PHP، وليس موقعًا ثابتًا. يجب تشغيله على استضافة PHP مخصصة لمجلد `public`، مع MySQL وإصدار PHP 8.2 أو أحدث.

## ملخص فحص المشروع الحالي

- Laravel: 12.70.2
- PHP المطلوب: 8.2 وما فوق
- الواجهة الأمامية: Vite وTailwind CSS
- قاعدة البيانات: MySQL/MariaDB للإنتاج، وSQLite للاختبارات المحلية
- المستودع الرسمي: `https://github.com/ahmad19ali87-ops/mazad.git`
- الفرع الحالي: `main`
- ملف قفل اعتمادات Node: `package-lock.json`
- التحقق الآلي الحالي: 45 اختبارًا ناجحًا وبعدد 271 تأكيدًا
- البناء الأمامي يحتاج تثبيت حزم Node ثم تنفيذ `npm run build`
- المشروع يحتوي على نظام حماية للرفع، ووحدة تدقيق هوستنجر، ووسائط بديلة عند تعطّل الروابط الرمزية

## 1. متطلبات hPanel

1. أنشئ موقعًا في hPanel واختر PHP 8.2 أو إصدارًا أحدث.
2. أنشئ قاعدة بيانات MySQL.
3. أنشئ مستخدمًا بصلاحيات كاملة لهذه القاعدة واحفظ كلمة مرور قوية.
4. اربط النطاق بالموقع وفعّل شهادة SSL.
5. تأكد من تفعيل إضافات PHP التالية:
   - `pdo_mysql`
   - `fileinfo`
   - `mbstring`
   - `openssl`
   - `curl`
   - `gd`

## 2. اختيار طريقة النشر

### الطريقة A — النشر عبر Git، وهي الموصى بها

من hPanel:

1. افتح **Websites** ثم موقعك ثم **Advanced > Git**.
2. اربط مستودع المشروع:

   ```text
   https://github.com/ahmad19ali87-ops/mazad.git
   ```

3. استخدم الفرع `main`.
4. اجعل مسار منشور الموقع أو Document Root يشير إلى مجلد مشروع Laravel عند الحاجة، ثم ضبطه على مجلد `public` بحسب خيار hPanel.

تنبيه: الاتصال عبر Git لا يرفع مجلدات محلية مستبعدة مثل `.env` و`vendor` و`node_modules` و`public/build` و`public/storage`. يجب تثبيت تبعيات السيرفر وتشغيل البناء عليه أو بعده عبر SSH.

### الطريقة B — رفع أرشيف ZIP

استخدم هذه الطريقة فقط إذا كان SSH أو Git غير متاحين:

1. ارفع مجلد المشروع كاملاً إلى الخادم، ويفضّل خارج `public_html` إن سمح حسابك بذلك.
2. اجعل Document Root للموقع يشير إلى مجلد المشروع/`public`.
3. لا تترك مجلدات `node_modules` و`.git` وملفات `.env` في الأرشيف المرفوع.
4. نفذ Composer وVite عبر SSH إن كان الطرفية متاحة.

إذا لم تسمح hPanel بتعديل Document Root خارج `public_html`, يمكن وضع المشروع داخل مجلد خارج مجلد الويب ونقله وفق إعدادات الحساب، أو استخدام طبقة `.htaccess` الموجودة في الجذر لتحويل الطلبات إلى `public`.

لا ترفع الدلائل `app` و`bootstrap` و`config` و`database` و`resources` و`storage` داخل Document Root `public` كعناصر عامة.

## 3. إعداد وثائق الموقع

المجلد الذي يخدم المتصفح يجب أن يكون:

```text
.../مزاد-مشروع/public
```

وفي hPanel يكون الإعداد عادةً ضمن:

```text
Websites > Website Settings > Change PHP Configuration > Document Root
```

ملفات `public/index.php` و`public/.htaccess` جزءان حقيقيان من مشروع Laravel ويجب رفعهما دون تعديل المسار.

ملف `.htaccess` في جذر المشروع موجود كطبقة حماية إضافية، ويمنع الوصول المباشر إلى `.env` ومجلدات الإطار الداخلية.

## 4. إعداد قاعدة البيانات ومتغيرات البيئة

اتصل بـ SSH داخل مجلد المشروع، ثم انسخ النموذج:

```bash
cd /home/<username>/domains/<domain>/public_html
cp .env.example .env
nano .env
```

اضبط القيم الإنتاجية، مثل:

```env
APP_NAME="مزاد سوريا"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://<domain>

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=<hostinger_database_name>
DB_USERNAME=<hostinger_database_user>
DB_PASSWORD=<hostinger_database_password>

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
FILESYSTEM_DISK=public
CACHE_STORE=file
QUEUE_CONNECTION=sync
LOG_CHANNEL=stack
LOG_LEVEL=error
```

لا تكتب بيانات قاعدة البيانات الحقيقية في Git أو في دليل النشر. ملف `.env` مستبعد من Git.

### إعداد البريد

إذا كنت تستخدم قناة بريد هوستنجر، عيّن:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=<email_account>
MAIL_PASSWORD=<email_password>
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS=<email_account>
MAIL_FROM_NAME="${APP_NAME}"
```

### إعداد Google OAuth

عيّن القيم الحقيقية في `.env` مع رابط معاودة مطابق للنطاق:

```env
GOOGLE_CLIENT_ID=<google_client_id>
GOOGLE_CLIENT_SECRET=<google_client_secret>
GOOGLE_REDIRECT_URI=https://<domain>/auth/google/callback
```

## 5. تثبيت المشروع على الخادم

نفذ الأوامر التالية عبر SSH من جذر المشروع:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build

php artisan key:generate --force
php artisan migrate --seed --force
php artisan hostinger:setup --force

php artisan config:clear
php artisan route:clear
php artisan view:clear

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

إذا كان النشر على قاعدة مجهزة مسبقًا ولا يجب إضافة بيانات تعريفية تجريبية، استبدل أمر الهجرة ب:

```bash
php artisan migrate --force
```

## 6. صلاحيات المجلدات والملفات

نفذ من جذر المشروع:

```bash
chmod -R 775 storage bootstrap/cache
chmod 600 .env
```

يتحقق أمر `hostinger:setup` من مجلدات التخزين وCache ويقوم بإنشائها عند فقدها.

لا يجب نشر مجلدات `storage/framework/views` أو `storage/framework/cache/data` أو `storage/framework/sessions` كأهداف فارغة؛ مزود Laravel ينشئها تلقائيًا عند التشغيل.

## 7. رفع الصور والملفات

المشروع يستخدم قرص التخزين العام `public` ويحتوي على مسار احتياطي عند عدم عمل رابط التخزين الرمزي:

```text
/storage/{path}
```

اختيارية عند عمل روابط رمزية، نفذ:

```bash
php artisan storage:link
```

إذا منع هوستنجر دالة `symlink()`، يبقى المسار الاحتياطي `/storage/{path}` يعمل عبر `MediaController`.

لا تسمح برفع PHP أو سكربتات تنفيذية في مجلد الرفع؛ حماية المشروع تفحص الامتدادات والـMIME والمحتوى الثنائي وترفض الامتدادات الخطرة.

## 8. النشر اللاحق عبر Git

بعد كل تعديل مدفوع على الفرع `main`:

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
npm ci
npm run build

php artisan migrate --force
php artisan optimize
```

استخدم `composer install --no-dev` فقط في بيئة الإنتاج، ولا تنفذ تلقائيًا أوامر تحتاج بيانات حساسة خارج `.env`.

## 9. فحص المشروع بعد النشر

نفذ:

```bash
php artisan hostinger:setup
php artisan about
php artisan route:list --except-vendor
```

ثم تحقق من الروابط الحية عبر المتصفح أو curl:

```bash
curl -I https://<domain>/
curl -I https://<domain>/api/categories
curl -I https://<domain>/privacy-policy
curl -I https://<domain>/download/android
```

النتيجة الناجحة للصفحة الرئيسية هي `200` مع ظهور واجهة مزاد سوريا أو اسمها الفعلي، وليس صفحة افتراضية أو صفحة هوستنجر المؤقتة.

فحص سريع إضافي:

```bash
curl -L https://<domain>/auth/google/redirect
curl -I https://<domain>/storage/listings/<known-image>.jpg
```

تأكد يدويًا من تسجيل الدخول، رفع إعلان، تحميل ملف APK، وتعليقات العرض والشراء حسب الصلاحيات.

## 10. فحص الأصول والبيئة المحلية

قبل النشر شغّل:

```bash
php artisan test
npm ci
npm run build
```

نتيجة الفحص في هذا الإصدار:

- Laravel يعمل مع PHP CLI 8.2.12 وإطار Laravel 12.70.2.
- مسارات التطبيق الأساسية وAPI مسجلة بنجاح.
- مجموعة الاختبارات تمرّ بالكامل: 45 اختبارًا و271 تأكيدًا.
- تم إنشاء `package-lock.json` وبعده نجح بناء Vite للإنتاج عبر `npm run build`.

## 11. مشاكل شائعة

### يظهر 500 Server Error

1. افحص `storage/logs/laravel.log`.
2. تأكد من وجود `.env` ووجود `APP_KEY`.
3. تأكد من اتصال MySQL وصلاحيات مجلدات `storage` و`bootstrap/cache`.

### الصفحة تعرض Laravel افتراضيًا أو صفحة هوستنجر

1. تأكد أن Document Root يشير إلى مجلد `public`.
2. تأكد أن `public/index.php` مرفوع.
3. امسح الكاش:

   ```bash
   php artisan optimize:clear
   ```

### الصور تعطي 404

1. نفذ `php artisan storage:link`.
2. نفذ `php artisan hostinger:setup`.
3. استخدم المسار الاحتياطي `/storage/{path}`.

### Google OAuth يعيد خطأ redirect_uri

تطابق النطاق تمامًا مع `GOOGLE_REDIRECT_URI` وفي إعدادات Google Console.

### خطأ قاعدة بيانات أو PHP غير متوافق

- استخدم PHP 8.2 أو أحدث.
- استخدم `DB_CONNECTION=mysql`.
- لا تستخدم مزود SQL Server على هوستنجر.
