<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * القيم الابتدائية لحقول الأقسام (كانت مكتوبة داخل الموقع والتطبيق).
 * تُطبَّق على ما لم تُحدَّد له حقول بعد، ثم تُدار من لوحة الإدارة.
 */
class DefaultCategoryFields
{
    public static function apply(): void
    {
        $text = fn (string $key, string $hint = '') => ['key' => $key, 'type' => 'text', 'hint' => $hint, 'options' => [], 'required' => false];
        $select = fn (string $key, array $options) => ['key' => $key, 'type' => 'select', 'hint' => '', 'options' => $options, 'required' => false];

        $area = $text('المساحة (م²)', 'مثال: 140 م²');
        $bigArea = $text('المساحة (م²)', 'مثال: 500 م² أو 4 دونم');
        $floor = $text('الطابق', 'مثال: الطابق الثاني مع مصعد');
        $home = [$area, $text('عدد الغرف', 'مثال: 3 غرف وصالون'), $floor, $select('الفرش والجاهزية', ['مفروش بالكامل', 'غير مفروش (على العظم/بلاط)', 'إكساء سوبر ديلوكس'])];
        $year = $text('سنة الصنع / الموديل', 'مثال: 2022');
        $mileage = $text('الممشى (كم)', 'مثال: 45,000 كم');
        $brand = $text('الماركة والموديل', 'مثال: Samsung S24 / iPhone 15');

        // slug => [fields, title_hint, desc_hint, has_condition]
        $categories = [
            'cars-vehicles' => [[$year, $mileage, $select('ناقل الحركة', ['أوتوماتيك', 'عادي', 'تيبترونيك']), $select('نوع الوقود', ['بنزين', 'ديزل', 'هايبرد', 'كهرباء'])], 'هيونداي توسان 2023 خالية العلام', 'حالة المحرك والبخ، الفحص، الأوراق...', true],
            'real-estate' => [[$area], 'شقة 3 غرف وصالون في المزة', 'الموقع، الإكساء، الطابق، نوع الملكية...', false],
            'electronics' => [[$brand, $text('سعة التخزين والرام', 'مثال: 256GB / 8GB RAM'), $text('البطارية والملحقات', 'مثال: الكرتونة والشاحن الأصلي')], 'آيفون 15 برو 256 جيجا', 'حالة الجهاز، البطارية، الملحقات...', true],
            'furniture-decor' => [[$text('نوع الخشب / الخامة', 'مثال: زان، قماش تركي'), $text('عدد القطع والأبعاد', 'مثال: طقم 7 مقاعد')], 'طقم كنب 7 مقاعد خشب زان', 'الخامة، المقاسات، مدة الاستعمال...', true],
            'fashion-beauty' => [[], 'فستان سهرة مقاس M', 'المقاس، اللون، الخامة...', true],
            'services-jobs' => [[], 'صيانة وتركيب طاقة شمسية', 'الخدمة المقدمة، المناطق، أوقات العمل...', false],
            'jobs-employment' => [[], 'محاسب بدوام كامل', 'المهام، المتطلبات، أوقات الدوام...', false],
            'animals-pets' => [[], 'خروف عواس للبيع', 'العمر، الوزن، الصحة واللقاحات...', false],
            'industrial-construction' => [[], 'مولدة كهرباء 20 KVA', 'القدرة، سنة الصنع، حالة التشغيل...', true],
            'lost-found' => [[], null, null, false],
        ];

        foreach ($categories as $slug => [$fields, $title, $desc, $condition]) {
            DB::table('categories')->where('slug', $slug)->whereNull('fields')->update([
                'fields' => json_encode($fields, JSON_UNESCAPED_UNICODE),
                'title_hint' => $title,
                'desc_hint' => $desc,
                'has_condition' => $condition,
            ]);
        }

        // أقسام المواد الغذائية التي أضافتها الإدارة: بلا «جديد/مستعمل» وبحقول تناسبها
        DB::table('categories')->where('name_ar', 'like', '%غذائ%')->whereNull('fields')->update([
            'fields' => json_encode([
                $select('نوع المنتج', ['مونة', 'معلبات', 'ألبان وأجبان', 'خضار وفواكه', 'لحوم', 'حلويات ومخبوزات', 'أخرى']),
                $text('الوزن / الكمية', 'مثال: 5 كغ'),
                $text('تاريخ الانتهاء', 'مثال: 2027/06'),
            ], JSON_UNESCAPED_UNICODE),
            'title_hint' => 'زيت زيتون بلدي 16 ليتر',
            'desc_hint' => 'المصدر، تاريخ الإنتاج، طريقة التعبئة والتسليم...',
            'has_condition' => false,
        ]);

        // slug => [fields, title_hint, has_condition]
        $subcategories = [
            'apartments-sale' => [$home, 'شقة 3 غرف وصالون طابو أخضر', null],
            'apartments-rent' => [$home, 'شقة مفروشة 3 غرف في المالكي', null],
            'houses-villas' => [$home, 'بيت عربي مع أرض ديار', null],
            'lands-farms' => [[$bigArea, $select('نوع الأرض', ['سكنية', 'زراعية', 'مزرعة', 'تجارية', 'صناعية']), $select('نوع الملكية', ['طابو أخضر', 'أسهم', 'حكم محكمة', 'كاتب عدل', 'وكالة', 'غير ذلك'])], 'أرض زراعية 4 دونم مع بئر', null],
            'commercial-offices' => [[$area, $floor, $select('الإكساء والجاهزية', ['جاهز', 'على العظم', 'يحتاج ترميم'])], 'محل تجاري على الشارع العام', null],
            'warehouses' => [[$bigArea, $text('الخدمات المتوفرة', 'مثال: كهرباء، ماء، مدخل شاحنات')], 'مستودع 500 متر بمدخل شاحنات', null],
            'auto-parts' => [[$text('القطعة متوافقة مع', 'مثال: كيا ريو 2012')], 'محرك كيا ريو 1400', null],
            'special-plates' => [[], 'لوحة دمشق رقم مميز', false],
            'motorcycles' => [[$year, $mileage, $text('سعة المحرك', 'مثال: 150 سي سي')], 'دراجة نارية 150 سي سي', null],
            'boats-marine' => [[$year, $text('الطول (م)', 'مثال: 6 أمتار')], 'قارب صيد 6 أمتار مع محرك', null],
            'tvs-screens' => [[$brand, $text('حجم الشاشة', 'مثال: 55 بوصة')], 'شاشة سامسونج 55 بوصة', null],
            'solar-energy' => [[$brand, $text('القدرة / السعة', 'مثال: لوح 550 واط أو بطارية 200 أمبير')], 'ألواح طاقة شمسية 550 واط', null],
            'home-appliances' => [[$brand], 'براد LG 18 قدم', null],
            'cameras' => [[$brand], 'كاميرا كانون مع عدسة', null],
            'video-games' => [[$brand], 'بلايستيشن 5 مع يدين', null],
        ];

        foreach ($subcategories as $slug => [$fields, $title, $condition]) {
            DB::table('subcategories')->where('slug', $slug)->whereNull('fields')->update([
                'fields' => json_encode($fields, JSON_UNESCAPED_UNICODE),
                'title_hint' => $title,
                'has_condition' => $condition,
            ]);
        }
    }
}
