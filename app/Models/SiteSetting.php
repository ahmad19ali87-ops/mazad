<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    use HasFactory;

    protected $table = 'site_settings';

    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
        'label_ar',
    ];

    public static function defaultPrivacyPolicy(): string
    {
        return "مرحباً بكم في منصة صفقه Safqah. نحن نولي أهمية قصوى لحماية خصوصيتكم وأمن بياناتكم الشخصية والمالية، وتوضح هذه السياسة آلية جمع واستخدام وحماية المعلومات عند استخدامكم للموقع الإلكتروني وتطبيق الأندرويد:\n\n"
            . "1. البيانات التي نقوم بجمعها:\n"
            . "• معلومات الحساب الأساسية مثل الاسم الكامل، البريد الإلكتروني، رقم الهاتف، والمحافظة السورية لتسهيل التواصل المباشر بين البائعين والمشترين.\n"
            . "• تفاصيل الإعلانات والصور والمواصفات التي تقومون بنشرها طوعاً في المنصة.\n"
            . "• بيانات الجلسة والأمان (عنوان IP، نوع الجهاز) لأغراض الحماية من الاحتيال والاختراق وضمان استقرار الخدمة تحت الضغط العالي.\n\n"
            . "2. كيفية استخدام وحماية البيانات:\n"
            . "• لا نقوم ببيع أو تأجير أو مشاركة بياناتكم الشخصية مع أي جهات تسويقية أو أطراف ثالثة تحت أي ظرف.\n"
            . "• يتم تشفير كلمات المرور باستخدام خوارزميات التشفير الحديثة، وتأمين الاتصالات عبر بروتوكول HTTPS المشفر.\n"
            . "• يُستخدم البريد الإلكتروني الرسمي (info@ahmadinsights.online) حصراً لإرسال أكواد التفعيل السداسية، استعادة كلمات المرور، والإشعارات والتنبيهات الهامة.\n\n"
            . "3. الإشعارات والتواصل:\n"
            . "• يتيح التطبيق إرسال تنبيهات فورية عند متابعة البائعين أو وصول تعليقات أو إعلانات وإشعارات إدارية هامة حتى في حال إغلاق التطبيق.\n"
            . "• يمكنكم تعديل بيانات التواصل أو تفعيل خيار 'تذكر معلوماتي' أو إلغاء المتابعة في أي وقت من لوحة التحكم.\n\n"
            . "4. إخلاء المسؤولية والملكية الفكرية:\n"
            . "• منصة صفقه Safqah هي وسيط عرض إلكتروني يجمع البائعين والمشترين في سوريا، ويتحمل المعلن أو البائع كامل المسؤولية القانونية والمادية عن صحة المعلومات وحالة السلع المعروضة.\n"
            . "• ننصح دائماً بالمعاينة المباشرة والفحص قبل إتمام أي عملية دفع أو تسليم.\n\n"
            . "5. حقوقكم والتواصل معنا:\n"
            . "• يحق لكل مستخدم طلب تعديل أو حذف بياناته وإعلاناته في أي وقت.\n"
            . "• للاستفسارات أو البلاغات: info@ahmadinsights.online";
    }

    public static function defaultTermsOfUse(): string
    {
        return "تعليمات وشروط استخدام منصة صفقه Safqah:\n\n"
            . "1. يُمنع منعاً باتاً نشر أي إعلانات مخالفة للقوانين، أو سلع مسروقة أو وهمية، أو محتوى مسيء.\n"
            . "2. يقر المعلن عند نشر أي إعلان (بيع، شراء، تأجير، استئجار، أو عمل) بأنه المسؤول الوحيد عن دقة وصحة البيانات والصور والأسعار المدرجة، وأن المنصة لا تتحمل أي مسؤولية قانونية أو مالية عن التعاملات.\n"
            . "3. يجب وضع الإعلان في القسم المناسب مع تحديد نوع الإعلان بدقة وتوضيح الحالة (جديد/مستعمل).\n"
            . "4. المعاينة الفعلية قبل الدفع هي الضمان الأساسي لحماية المشتري والبائع.";
    }

    public static function defaultDeveloperName(): string
    {
        return 'أحمد محسن العلي';
    }

    public static function defaultDeveloperUrl(): string
    {
        return 'https://ahmadinsights.online';
    }

    public static function defaultAppVersion(): string
    {
        return '1.0.0+1';
    }

    public static function get(string $key, $default = null)
    {
        return Cache::remember("site_setting_{$key}", 3600, function () use ($key, $default) {
            $setting = static::where('key', $key)->first();
            return $setting ? $setting->value : $default;
        });
    }

    public static function set(string $key, $value, string $group = 'general', string $type = 'text', ?string $label = null): void
    {
        static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'group' => $group,
                'type' => $type,
                'label_ar' => $label,
            ]
        );

        Cache::forget("site_setting_{$key}");
        Cache::forget("site_settings_all");
        Cache::forget("api_settings_v1");
    }

    public static function allGrouped(): array
    {
        return Cache::remember("site_settings_all", 3600, function () {
            $all = static::all();
            $grouped = [];
            foreach ($all as $item) {
                $grouped[$item->group][$item->key] = $item->value;
            }
            return $grouped;
        });
    }
}
