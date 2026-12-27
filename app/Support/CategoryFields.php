<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * حقول القسم كما تديرها الإدارة، ومواصفات الإعلان المبنية عليها.
 * يطابق apps/mazad_app/lib/category_fields.dart
 */
class CategoryFields
{
    public const TYPES = ['text', 'number', 'select'];

    /** الحقول الإلزامية تُفرض على من يعرض شيئاً، لا على من يبحث عنه. */
    public const REQUIRED_FOR = ['sale', 'rent'];

    private const MAX_FIELDS = 20;
    private const MAX_SPECS = 30;

    /** حقول القسم الفرعي تحل محل حقول الرئيسي، وnull يعني الوراثة. */
    public static function resolve(?Category $category, ?Subcategory $subcategory): array
    {
        if ($subcategory && $category && $subcategory->category_id !== $category->id) {
            $subcategory = null;
        }

        return $subcategory?->fields ?? $category?->fields ?? [];
    }

    /** تنظيف ما ترسله الإدارة من محرر الحقول. */
    public static function normalize(?array $rows): array
    {
        $fields = [];

        foreach ($rows ?? [] as $row) {
            $key = self::clean($row['key'] ?? '', 60);
            if ($key === '' || isset($fields[$key])) {
                continue;
            }

            $type = in_array($row['type'] ?? '', self::TYPES, true) ? $row['type'] : 'text';
            $options = [];
            if ($type === 'select') {
                $raw = preg_split('/[\n,،]+/u', (string) ($row['options'] ?? ''));
                $options = array_values(array_unique(array_filter(array_map(fn ($o) => self::clean($o, 60), $raw), fn ($o) => $o !== '')));
                if (!$options) {
                    $type = 'text';
                }
            }

            $field = [
                'key' => $key,
                'type' => $type,
                'hint' => self::clean($row['hint'] ?? '', 120),
                'options' => $options,
                'required' => !empty($row['required']),
            ];
            if (($label = self::clean($row['label_en'] ?? '', 60)) !== '') {
                $field['label_en'] = $label;
            }
            $fields[$key] = $field;
        }

        return array_slice(array_values($fields), 0, self::MAX_FIELDS);
    }

    /**
     * مواصفات الإعلان من كل مصادرها: حقول القسم ثم ما أضافه المستخدم.
     * يعيد null إن لم يبقَ شيء.
     */
    public static function collect(Request $request): ?array
    {
        $specs = [];
        $add = function ($key, $value) use (&$specs) {
            if (!is_scalar($key) || !is_scalar($value)) {
                return;
            }
            $key = self::clean($key, 60);
            $value = self::clean($value, 255);
            if ($key !== '' && $value !== '' && count($specs) < self::MAX_SPECS) {
                $specs[$key] = $value;
            }
        };

        $sent = $request->input('specs');
        if (is_string($sent)) {
            $sent = json_decode($sent, true);
        }
        foreach ([$sent, $request->input('dynamic_specs')] as $map) {
            foreach (is_array($map) ? $map : [] as $key => $value) {
                $add($key, $value);
            }
        }

        $keys = $request->input('specs_keys');
        foreach (is_array($keys) ? $keys : [] as $i => $key) {
            $add($key, $request->input('specs_values')[$i] ?? '');
        }

        return $specs ?: null;
    }

    /**
     * التطبيقات القديمة لا ترسل fields_version ولا تعرف الحقول الجديدة، فلا تُمنع من النشر.
     */
    public static function assertRequired(Request $request, ?array $specs, string $type): void
    {
        if (!$request->filled('fields_version') || !in_array($type, self::REQUIRED_FOR, true)) {
            return;
        }

        $category = Category::find((int) $request->input('category_id'));
        $subcategory = Subcategory::find((int) $request->input('subcategory_id'));

        foreach (self::resolve($category, $subcategory) as $field) {
            if (!empty($field['required']) && !isset($specs[$field['key']])) {
                throw ValidationException::withMessages([
                    'specs' => [__('الحقل «:field» مطلوب في هذا القسم.', ['field' => self::label($field)])],
                ]);
            }
        }
    }

    public static function label(array $field): string
    {
        if (app()->getLocale() === 'en' && !empty($field['label_en'])) {
            return $field['label_en'];
        }

        return __($field['key']);
    }

    private static function clean(mixed $value, int $max): string
    {
        return mb_substr(trim(strip_tags((string) $value)), 0, $max);
    }
}
