<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Subcategory;
use App\Services\SecureFileUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminCategoryController extends Controller
{
    protected SecureFileUploadService $fileUploadService;

    public function __construct(SecureFileUploadService $fileUploadService)
    {
        $this->fileUploadService = $fileUploadService;
    }

    public function index(): View
    {
        $categories = Category::with('subcategories')->withCount(['subcategories', 'listings'])->orderBy('sort_order')->get();
        return view('admin.categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => 'required|string|max:100',
            'name_en' => 'nullable|string|max:100',
            'icon' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'image' => 'nullable|string|max:500',
        ]);

        if ($request->hasFile('image_file') && $request->file('image_file')->isValid()) {
            $inspection = $this->fileUploadService->inspect($request->file('image_file'));
            if ($inspection['is_safe']) {
                $validated['image'] = $this->fileUploadService->storeSafely(
                    file: $request->file('image_file'),
                    destinationDir: 'categories',
                    safeExt: $inspection['safe_extension']
                );
            }
        }

        unset($validated['image_file']);
        $validated['slug'] = Str::slug(($validated['name_en'] ?? null) ?: $validated['name_ar']) . '-' . rand(100, 999);
        $validated['is_active'] = true;

        Category::create($validated);
        Cache::forget('api_categories_v1');
        Cache::forget('web_home_categories_v1');

        return back()->with('success', 'تمت إضافة القسم الرئيسي بنجاح.');
    }

    public function updateImage(Request $request, int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);

        $request->validate([
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'image' => 'nullable|string|max:500',
        ]);

        $newImage = $request->input('image');
        if ($request->hasFile('image_file') && $request->file('image_file')->isValid()) {
            $inspection = $this->fileUploadService->inspect($request->file('image_file'));
            if ($inspection['is_safe']) {
                $newImage = $this->fileUploadService->storeSafely(
                    file: $request->file('image_file'),
                    destinationDir: 'categories',
                    safeExt: $inspection['safe_extension']
                );
            }
        }

        if (!empty($newImage)) {
            $category->update(['image' => $newImage]);
            Cache::forget('api_categories_v1');
            Cache::forget('web_home_categories_v1');
            return back()->with('success', "تم تحديث صورة قسم ({$category->name_ar}) بنجاح.");
        }

        return back()->with('error', 'يرجى اختيار صورة أو إدخال رابط صالح.');
    }

    public function storeSubcategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name_ar' => 'required|string|max:100',
            'name_en' => 'nullable|string|max:100',
            'icon' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer',
        ]);

        $validated['slug'] = Str::slug(($validated['name_en'] ?? null) ?: $validated['name_ar']) . '-' . rand(100, 999);
        $validated['is_active'] = true;

        Subcategory::create($validated);
        Cache::forget('api_categories_v1');
        Cache::forget('web_home_categories_v1');

        return back()->with('success', 'تمت إضافة القسم الفرعي بنجاح.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);

        // حذف القسم يمسح إعلاناته نهائياً، فلا يُسمح به ما دامت فيه إعلانات
        if (\App\Models\Listing::withoutGlobalScopes()->whereNull('deleted_at')->where('category_id', $category->id)->exists()) {
            return back()->with('error', 'لا يمكن حذف قسم يحتوي على إعلانات. انقل إعلاناته أو احذفها أولاً.');
        }

        $category->delete();
        Cache::forget('api_categories_v1');
        Cache::forget('web_home_categories_v1');

        return back()->with('success', 'تم حذف القسم بنجاح.');
    }

    public function destroySubcategory(int $id): RedirectResponse
    {
        $sub = Subcategory::findOrFail($id);
        $sub->delete();
        Cache::forget('api_categories_v1');
        Cache::forget('web_home_categories_v1');

        return back()->with('success', 'تم حذف القسم الفرعي بنجاح.');
    }
}
