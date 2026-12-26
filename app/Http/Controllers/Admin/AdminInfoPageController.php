<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\InfoPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminInfoPageController extends Controller
{
    // حقل value من نوع TEXT (نحو 65 ألف بايت)
    private const MAX_BYTES = 60000;

    public function index(): View
    {
        return view('admin.pages.index', ['keys' => array_keys(InfoPages::PAGES)]);
    }

    public function edit(string $key): View
    {
        $this->ensureExists($key);

        return view('admin.pages.edit', ['key' => $key, 'page' => InfoPages::editable($key)]);
    }

    public function update(Request $request, string $key): RedirectResponse
    {
        $this->ensureExists($key);

        $data = $request->validate([
            'title_ar' => 'required|string|max:150',
            'title_en' => 'nullable|string|max:150',
            'intro_ar' => 'nullable|string|max:600',
            'intro_en' => 'nullable|string|max:600',
            'sections' => 'required|array|min:1|max:30',
            'sections.*.heading_ar' => 'required|string|max:200',
            'sections.*.heading_en' => 'nullable|string|max:200',
            'sections.*.body_ar' => 'required|string|max:4000',
            'sections.*.body_en' => 'nullable|string|max:4000',
        ], [
            'title_ar.required' => 'عنوان الصفحة مطلوب',
            'sections.required' => 'أضف قسماً واحداً على الأقل',
            'sections.*.heading_ar.required' => 'كل قسم يحتاج عنواناً بالعربية',
            'sections.*.body_ar.required' => 'كل قسم يحتاج نصاً بالعربية',
        ]);

        $clean = fn (?string $text) => trim(str_replace("\r", '', (string) $text));
        $page = [];
        foreach (['title_ar', 'title_en', 'intro_ar', 'intro_en'] as $field) {
            $page[$field] = $clean($data[$field] ?? '');
        }
        // ترتيب الأقسام هو ترتيبها في النموذج
        $page['sections'] = array_values(array_map(fn (array $section) => [
            'heading_ar' => $clean($section['heading_ar']),
            'heading_en' => $clean($section['heading_en'] ?? ''),
            'body_ar' => $clean($section['body_ar']),
            'body_en' => $clean($section['body_en'] ?? ''),
        ], $data['sections']));

        if (strlen(json_encode($page, JSON_UNESCAPED_UNICODE)) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['sections' => 'نص الصفحة طويل جداً، اختصره قليلاً.']);
        }

        InfoPages::save($key, $page);

        return back()->with('success', 'تم حفظ الصفحة.');
    }

    public function reset(string $key): RedirectResponse
    {
        $this->ensureExists($key);
        InfoPages::reset($key);

        return redirect()->route('admin.pages.edit', $key)->with('success', 'تمت استعادة النص الأصلي.');
    }

    private function ensureExists(string $key): void
    {
        abort_unless(array_key_exists($key, InfoPages::PAGES), 404);
    }
}
