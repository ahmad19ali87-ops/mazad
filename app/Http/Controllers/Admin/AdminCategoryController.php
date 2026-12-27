<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Subcategory;
use App\Services\SecureFileUploadService;
use App\Support\CategoryFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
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
        $categories = Category::with('subcategories')->withCount(['subcategories', 'listings'])->orderBy('sort_order')->orderBy('id')->get();
        return view('admin.categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_ar' => 'required|string|max:100',
            'name_en' => 'nullable|string|max:100',
            'icon' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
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
        $validated['has_condition'] = $request->boolean('has_condition', true);
        $validated['fields'] = [];
        $position = $validated['sort_order'] ?? null;
        unset($validated['sort_order']);

        $category = Category::create($validated);
        $this->place($category, Category::query(), $position);
        $this->forgetCache();

        return redirect()->route('admin.categories.edit', $category->id)
            ->with('success', 'تمت إضافة القسم. أضف الآن أقسامه الفرعية وحقوله.');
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
            $this->forgetCache();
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
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $position = $validated['sort_order'] ?? null;
        unset($validated['sort_order']);
        $validated['slug'] = Str::slug(($validated['name_en'] ?? null) ?: $validated['name_ar']) . '-' . rand(100, 999);
        $validated['is_active'] = true;

        $sub = Subcategory::create($validated);
        $this->place($sub, Subcategory::where('category_id', $sub->category_id), $position);
        $this->forgetCache();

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
        $this->renumber(Category::query());
        $this->forgetCache();

        return redirect()->route('admin.categories.index')->with('success', 'تم حذف القسم بنجاح.');
    }

    public function destroySubcategory(int $id): RedirectResponse
    {
        $sub = Subcategory::findOrFail($id);
        $sub->delete();
        $this->renumber(Subcategory::where('category_id', $sub->category_id));
        $this->forgetCache();

        return back()->with('success', 'تم حذف القسم الفرعي بنجاح.');
    }

    public function edit(int $id): View
    {
        $category = Category::with('subcategories')->findOrFail($id);
        $total = Category::count();

        return view('admin.categories.edit', compact('category', 'total'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate($this->rules() + ['description' => 'nullable|string|max:500', 'icon' => 'nullable|string|max:50']);

        $category->update([
            'name_ar' => $validated['name_ar'],
            'name_en' => $validated['name_en'] ?? null,
            'description' => $validated['description'] ?? null,
            'icon' => $validated['icon'] ?? null,
            'title_hint' => $validated['title_hint'] ?? null,
            'desc_hint' => $validated['desc_hint'] ?? null,
            'has_condition' => $request->boolean('has_condition'),
            'is_active' => $request->boolean('is_active'),
            'fields' => CategoryFields::normalize($validated['fields'] ?? null),
        ]);
        $this->place($category, Category::query(), $validated['sort_order'] ?? null);
        $this->forgetCache();

        return back()->with('success', "تم حفظ قسم ({$category->name_ar}).");
    }

    public function editSubcategory(int $id): View
    {
        $sub = Subcategory::with('category')->findOrFail($id);
        $total = Subcategory::where('category_id', $sub->category_id)->count();

        return view('admin.categories.edit-subcategory', compact('sub', 'total'));
    }

    public function updateSubcategory(Request $request, int $id): RedirectResponse
    {
        $sub = Subcategory::findOrFail($id);

        $validated = $request->validate($this->rules() + [
            'condition_mode' => 'required|in:inherit,yes,no',
            'fields_mode' => 'required|in:inherit,custom',
        ]);

        $sub->update([
            'name_ar' => $validated['name_ar'],
            'name_en' => $validated['name_en'] ?? null,
            'title_hint' => $validated['title_hint'] ?? null,
            'desc_hint' => $validated['desc_hint'] ?? null,
            'has_condition' => ['inherit' => null, 'yes' => true, 'no' => false][$validated['condition_mode']],
            'is_active' => $request->boolean('is_active'),
            'fields' => $validated['fields_mode'] === 'inherit' ? null : CategoryFields::normalize($validated['fields'] ?? null),
        ]);
        $this->place($sub, Subcategory::where('category_id', $sub->category_id), $validated['sort_order'] ?? null);
        $this->forgetCache();

        return back()->with('success', "تم حفظ القسم الفرعي ({$sub->name_ar}).");
    }

    private function rules(): array
    {
        return [
            'name_ar' => 'required|string|max:100',
            'name_en' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
            'title_hint' => 'nullable|string|max:190',
            'desc_hint' => 'nullable|string|max:255',
            'fields' => 'nullable|array|max:20',
            'fields.*.key' => 'nullable|string|max:60',
            'fields.*.label_en' => 'nullable|string|max:60',
            'fields.*.type' => 'nullable|in:' . implode(',', CategoryFields::TYPES),
            'fields.*.options' => 'nullable|string|max:1000',
            'fields.*.hint' => 'nullable|string|max:120',
            'fields.*.required' => 'nullable|boolean',
        ];
    }

    /** يضع العنصر في الموضع المطلوب (0 = الأول) ويعيد ترقيم إخوته. null = يبقى أو يُلحق بالآخر. */
    private function place(Model $model, Builder $siblings, ?int $position): void
    {
        $others = (clone $siblings)->whereKeyNot($model->getKey())->orderBy('sort_order')->orderBy('id')->get();

        if ($position === null) {
            $position = $model->wasRecentlyCreated ? $others->count() : $others->where('sort_order', '<', (int) $model->sort_order)->count();
        }

        $others->splice(min($position, $others->count()), 0, [$model]);
        $this->save($others);
    }

    private function renumber(Builder $siblings): void
    {
        $this->save($siblings->orderBy('sort_order')->orderBy('id')->get());
    }

    private function save($ordered): void
    {
        foreach ($ordered->values() as $position => $item) {
            if ($item->sort_order !== $position) {
                $item->newQuery()->whereKey($item->getKey())->update(['sort_order' => $position]);
            }
        }
    }

    private function forgetCache(): void
    {
        Cache::forget('api_categories_v1');
        Cache::forget('web_home_categories_v1');
    }
}
