<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\Listing;
use App\Models\Region;
use App\Models\Subcategory;
use App\Services\ListingRenewalService;
use App\Services\ListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ListingController extends Controller
{
    protected ListingService $listingService;

    public function __construct(ListingService $listingService)
    {
        $this->listingService = $listingService;
    }

    public function index(Request $request): View
    {
        $query = Listing::with(['category', 'subcategory', 'governorate', 'region', 'images', 'user'])
            ->visible();

        // Search text
        if ($request->filled('q')) {
            $search = '%' . trim($request->q) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', $search)
                  ->orWhere('description', 'like', $search)
                  ->orWhere('street_address', 'like', $search);
            });
        }

        // Category & Subcategory (Safe for SQL Server: numeric id vs string slug)
        if ($request->filled('category')) {
            $catVal = $request->category;
            $query->whereHas('category', function ($q) use ($catVal) {
                if (is_numeric($catVal)) {
                    $q->where('id', (int)$catVal);
                } else {
                    $q->where('slug', $catVal);
                }
            });
        }

        if ($request->filled('subcategory')) {
            $subVal = $request->subcategory;
            $query->whereHas('subcategory', function ($q) use ($subVal) {
                if (is_numeric($subVal)) {
                    $q->where('id', (int)$subVal);
                } else {
                    $q->where('slug', $subVal);
                }
            });
        }

        // Listing Type: 'sale', 'wanted', 'rent', 'rent_wanted', 'job_seek', 'job_offer'
        if ($request->filled('listing_type') && in_array($request->listing_type, Listing::TYPES, true)) {
            $query->where('listing_type', $request->listing_type);
        }

        // Featured VIP Listings
        if ($request->boolean('featured') || $request->get('is_featured') == '1') {
            $query->where('is_featured', true);
        }

        // Job Type: 'vacancy' (مطلوب موظف) vs 'seeker' (باحث عن عمل)
        if ($request->filled('job_type') && in_array($request->job_type, ['vacancy', 'seeker'])) {
            $query->where('job_type', $request->job_type);
        }

        // Condition: 'new' or 'used' (الجديد من القديم)
        if ($request->filled('condition') && in_array($request->condition, ['new', 'used'])) {
            $query->ofCondition($request->condition);
        }

        // Governorate
        if ($request->filled('governorate_id')) {
            $query->where('governorate_id', $request->governorate_id);
        }

        // Region
        if ($request->filled('region_id')) {
            $query->where('region_id', $request->region_id);
        }

        // Price range
        if ($request->filled('min_price')) {
            $query->where('price', '>=', (float)$request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float)$request->max_price);
        }

        // Currency
        if ($request->filled('currency') && in_array($request->currency, ['SYP', 'USD'])) {
            $query->where('currency', $request->currency);
        }

        // المباعة دائماً في الأسفل ثم الترتيب المطلوب
        $query->soldLast();

        // Sorting (Featured VIP listings take precedence in default latest view)
        $sort = $request->get('sort', 'latest');
        switch ($sort) {
            case 'price_low':
                $query->orderBy('price', 'asc');
                break;
            case 'price_high':
                $query->orderBy('price', 'desc');
                break;
            case 'popular':
                $query->orderBy('views_count', 'desc');
                break;
            default:
                $query->orderByDesc('is_pinned')->orderByDesc('is_featured')->latest();
                break;
        }

        $listings = $query->paginate(16)->withQueryString();

        $categories = Category::with('subcategories')->where('is_active', true)->orderBy('sort_order')->get();
        $governorates = Governorate::where('is_active', true)->orderBy('sort_order')->get();

        // معايير البحث الحالية القابلة للحفظ كتنبيه
        $alertCriteria = array_filter([
            'q' => mb_substr(trim((string) $request->q), 0, 100),
            'category_id' => $request->filled('category')
                ? $categories->first(fn ($c) => (string) $c->id === (string) $request->category || $c->slug === $request->category)?->id
                : null,
            'governorate_id' => $governorates->firstWhere('id', (int) $request->governorate_id)?->id,
            'listing_type' => in_array($request->listing_type, \App\Models\SavedSearch::TYPES, true) ? $request->listing_type : null,
        ]);

        return view('listings.index', compact('listings', 'categories', 'governorates', 'alertCriteria'));
    }

    public function category(string $slug, Request $request): View
    {
        $category = is_numeric($slug)
            ? Category::where('id', (int)$slug)->firstOrFail()
            : Category::where('slug', $slug)->firstOrFail();

        $request->merge(['category' => $category->slug]);
        return $this->index($request);
    }

    public function subcategory(string $categorySlug, string $subcategorySlug, Request $request): View
    {
        $category = is_numeric($categorySlug)
            ? Category::where('id', (int)$categorySlug)->firstOrFail()
            : Category::where('slug', $categorySlug)->firstOrFail();

        $subcategory = is_numeric($subcategorySlug)
            ? Subcategory::where('id', (int)$subcategorySlug)->where('category_id', $category->id)->firstOrFail()
            : Subcategory::where('slug', $subcategorySlug)->where('category_id', $category->id)->firstOrFail();

        $request->merge(['category' => $category->slug, 'subcategory' => $subcategory->slug]);
        return $this->index($request);
    }

    public function show(string $slug): View|RedirectResponse
    {
        $listing = Listing::with([
            'category',
            'subcategory',
            'governorate',
            'region',
            'district',
            'images',
            'user.followers',
            'comments.user',
            'comments.replies.user',
        ])
            ->where(function ($q) use ($slug) {
                $q->where('slug', $slug);
                if (is_numeric($slug)) {
                    $q->orWhere('id', (int)$slug);
                }
            })
            ->firstOrFail();

        // If not active, allow only author or admin to preview
        if (!in_array($listing->status, ['active', 'sold'], true)) {
            $isOwnerOrAdmin = Auth::check() && (Auth::id() === $listing->user_id || Auth::user()->isAdmin());
            if (!$isOwnerOrAdmin) {
                return redirect()->route('home')
                    ->with('info', __('هذا الإعلان قيد المراجعة والتدقيق حالياً من قبل إدارة الموقع وسيتاح للجمهور قريباً.'));
            }
        }

        // Increment views count safely without modifying updated_at
        $listing->timestamps = false;
        $listing->increment('views_count');
        $listing->timestamps = true;

        // Related listings in the same category
        $relatedListings = Listing::with(['category', 'governorate', 'region', 'images'])
            ->where('category_id', $listing->category_id)
            ->where('id', '!=', $listing->id)
            ->where('status', 'active')
            ->latest()
            ->take(4)
            ->get();

        $isFollowingSeller = Auth::check() && Auth::user()->isFollowing($listing->user_id);
        $isFavorited = Auth::check() && Auth::user()->savedListings()->where('listing_id', $listing->id)->exists();

        return view('listings.show', compact('listing', 'relatedListings', 'isFollowingSeller', 'isFavorited'));
    }

    public function create(): View|RedirectResponse
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('info', __('يرجى تسجيل الدخول أو إنشاء حساب لعرض سلعتك للبيع.'));
        }

        $categories = Category::with('subcategories')->where('is_active', true)->orderBy('sort_order')->get();
        $governorates = Governorate::with('regions')->where('is_active', true)->orderBy('sort_order')->get();

        return view('listings.create', compact('categories', 'governorates'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        Listing::prepareLostFound($request);
        $listingType = $request->input('listing_type', 'sale');
        $isNonImageRequired = in_array($listingType, ['wanted', 'rent_wanted', 'job_seek', 'job_offer', 'lost', 'found'], true) || $request->filled('job_type');

        $rules = [
            'title' => 'required|string|min:5|max:190',
            'category_id' => 'required|exists:categories,id',
            'subcategory_id' => 'nullable|exists:subcategories,id',
            'condition' => 'nullable|in:new,used',
            'listing_type' => 'nullable|in:' . implode(',', Listing::TYPES),
            'job_type' => 'nullable|in:vacancy,seeker',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|in:SYP,USD',
            'is_negotiable' => 'nullable|boolean',
            'description' => 'required|string|min:15|max:10000',
            'governorate_id' => 'required|exists:governorates,id',
            'region_id' => 'nullable|exists:regions,id',
            'district_id' => 'nullable|exists:districts,id',
            'district_name' => 'nullable|string|max:100',
            'street_address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'whatsapp' => 'nullable|string|max:30',
            'allow_comments' => 'nullable|boolean',
            'specs_keys' => 'nullable|array',
            'specs_values' => 'nullable|array',
            'dynamic_specs' => 'nullable|array',
            'images' => $isNonImageRequired ? 'nullable|array|max:10' : 'required|array|min:1|max:10',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120', // Max 5MB each
        ];

        if ($request->boolean('wizard_submitted') || $request->has('terms_accepted')) {
            $rules['terms_accepted'] = 'required|accepted';
        }

        $validated = $request->validate($rules, [
            'title.required' => __('يرجى إدخال عنوان الإعلان أو السلعة'),
            'category_id.required' => __('يرجى اختيار القسم الرئيسي'),
            'price.required' => __('يرجى تحديد السعر / الراتب / الميزانية'),
            'description.required' => __('يرجى كتابة وصف تفصيلي للإعلان'),
            'governorate_id.required' => __('يرجى اختيار المحافظة'),
            'images.required' => __('يرجى رفع صورة واحدة على الأقل للإعلان المعروض'),
            'images.*.image' => __('يجب أن تكون الملفات المرفوعة صوراً صالحة'),
            'images.*.max' => __('حجم الصورة لا يجب أن يتجاوز 5 ميجابايت'),
            'terms_accepted.required' => __('يجب الموافقة على إخلاء مسؤولية المنصة وتحمل مسؤولية المعلن قبل النشر'),
            'terms_accepted.accepted' => __('يجب الموافقة على إخلاء مسؤولية المنصة وتحمل مسؤولية المعلن قبل النشر'),
        ]);

        // Auto-sync job_type & default condition for non-physical types
        if ($listingType === 'job_seek') {
            $validated['job_type'] = 'seeker';
            $validated['condition'] = $validated['condition'] ?? 'used';
        } elseif ($listingType === 'job_offer') {
            $validated['job_type'] = 'vacancy';
            $validated['condition'] = $validated['condition'] ?? 'used';
        } else {
            $validated['condition'] = $validated['condition'] ?? 'used';
        }

        $validated['terms_accepted'] = true;

        // Sanitize string inputs to eliminate XSS
        $validated['title'] = strip_tags($validated['title']);
        $validated['description'] = strip_tags($validated['description'], '<p><br><b><strong><ul><li><ol>');
        if (!empty($validated['district_name'])) {
            $validated['district_name'] = strip_tags($validated['district_name']);
        }
        if (!empty($validated['street_address'])) {
            $validated['street_address'] = strip_tags($validated['street_address']);
        }

        // Build specs dictionary from structured dynamic_specs + custom specs_keys/values
        $specs = [];
        if (!empty($request->dynamic_specs) && is_array($request->dynamic_specs)) {
            foreach ($request->dynamic_specs as $key => $val) {
                if (is_string($key) && !empty(trim($key)) && is_scalar($val) && !empty(trim((string)$val))) {
                    $specs[strip_tags(trim($key))] = strip_tags(trim((string)$val));
                }
            }
        }
        if (!empty($request->specs_keys) && is_array($request->specs_keys)) {
            foreach ($request->specs_keys as $idx => $key) {
                $val = $request->specs_values[$idx] ?? '';
                if (!empty(trim((string)$key)) && !empty(trim((string)$val))) {
                    $specs[strip_tags(trim((string)$key))] = strip_tags(trim((string)$val));
                }
            }
        }
        $validated['specs'] = !empty($specs) ? $specs : null;
        unset($validated['dynamic_specs'], $validated['specs_keys'], $validated['specs_values']);

        $images = $request->file('images', []);
        $listing = $this->listingService->createListing(Auth::user(), $validated, $images);
        \Illuminate\Support\Facades\Cache::forget('api_categories_v1');

        if ($listing->status === 'pending') {
            return redirect()->route('dashboard')
                ->with('info', __('تم استلام إعلانك بنجاح! الإعلان قيد المراجعة والتدقيق من قبل إدارة الموقع وسيتم نشره فور اعتماده.'));
        }

        return redirect()->route('listings.show', $listing->slug)
            ->with('success', __('تم نشر إعلانك بنجاح! تم إشعار المتابعين أيضاً.'));
    }

    public function edit(int $id): View|RedirectResponse
    {
        $listing = Listing::with(['images'])->findOrFail($id);

        if (!Auth::check() || (Auth::id() !== $listing->user_id && !Auth::user()->isAdmin())) {
            abort(403, __('غير مصرح لك بتعديل هذا الإعلان'));
        }

        $categories = Category::with('subcategories')->where('is_active', true)->orderBy('sort_order')->get();
        $governorates = Governorate::with('regions')->where('is_active', true)->orderBy('sort_order')->get();

        return view('listings.edit', compact('listing', 'categories', 'governorates'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $listing = Listing::findOrFail($id);

        if (!Auth::check() || (Auth::id() !== $listing->user_id && !Auth::user()->isAdmin())) {
            abort(403, __('غير مصرح لك بتعديل هذا الإعلان'));
        }

        Listing::prepareLostFound($request, $listing);

        $validated = $request->validate([
            'title' => 'required|string|min:5|max:190',
            'category_id' => 'required|exists:categories,id',
            'subcategory_id' => 'nullable|exists:subcategories,id',
            'condition' => 'nullable|in:new,used',
            'listing_type' => 'nullable|in:' . implode(',', Listing::TYPES),
            'job_type' => 'nullable|in:vacancy,seeker',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|in:SYP,USD',
            'is_negotiable' => 'nullable|boolean',
            'description' => 'required|string|min:15|max:10000',
            'governorate_id' => 'required|exists:governorates,id',
            'region_id' => 'nullable|exists:regions,id',
            'district_id' => 'nullable|exists:districts,id',
            'district_name' => 'nullable|string|max:100',
            'street_address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'whatsapp' => 'nullable|string|max:30',
            'allow_comments' => 'nullable|boolean',
            'status' => 'nullable|in:active,sold,pending',
            'specs_keys' => 'nullable|array',
            'specs_values' => 'nullable|array',
            'images' => 'nullable|array|max:10',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'delete_image_ids' => 'nullable|array',
            'delete_image_ids.*' => 'integer',
        ]);

        $validated['title'] = strip_tags($validated['title']);
        $validated['description'] = strip_tags($validated['description'], '<p><br><b><strong><ul><li><ol>');
        if (!empty($validated['district_name'])) {
            $validated['district_name'] = strip_tags($validated['district_name']);
        }
        if (!empty($validated['street_address'])) {
            $validated['street_address'] = strip_tags($validated['street_address']);
        }

        $specs = [];
        if (!empty($request->specs_keys) && is_array($request->specs_keys)) {
            foreach ($request->specs_keys as $idx => $key) {
                $val = $request->specs_values[$idx] ?? '';
                if (!empty(trim($key)) && !empty(trim($val))) {
                    $specs[trim($key)] = trim($val);
                }
            }
        }
        $validated['specs'] = !empty($specs) ? $specs : null;

        $images = $request->file('images', []);
        $this->listingService->updateListing($listing, $validated, $images, Auth::user(), $validated['delete_image_ids'] ?? []);

        return redirect()->route('listings.show', $listing->slug)->with('success', __('تم حفظ تعديلات الإعلان بنجاح.'));
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $listing = Listing::findOrFail($id);

        if (!Auth::check() || (Auth::id() !== $listing->user_id && !Auth::user()->isAdmin())) {
            abort(403);
        }

        // حذف الإدارة يُبقي الصور دليلاً للبلاغات
        if (Auth::id() === $listing->user_id) {
            $listing->purgeImages();
        }
        $listing->delete();

        $referer = $request->headers->get('referer', '');
        if (str_contains($referer, '/listings/' . $listing->slug) || str_contains($referer, '/listings/' . $listing->id)) {
            return redirect()->route('dashboard')->with('success', __('تم حذف الإعلان بنجاح.'));
        }

        return redirect()->back()->with('success', __('تم حذف الإعلان بنجاح.'));
    }

    public function toggleFavorite(int $id): RedirectResponse
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        if ($user->savedListings()->where('listing_id', $id)->exists()) {
            $user->savedListings()->detach($id);
            $msg = __('تمت إزالة السلعة من المفضلة.');
        } else {
            $user->savedListings()->attach($id);
            $msg = __('تمت إضافة السلعة إلى قائمة المفضلة بنجاح.');
        }

        return back()->with('info', $msg);
    }

    public function renew(int $id, ListingRenewalService $renewal): RedirectResponse
    {
        $listing = Listing::findOrFail($id);

        abort_unless(Auth::id() === $listing->user_id, 403);

        if (!in_array($listing->status, ['active', 'expired'], true)) {
            return back()->with('error', __('لا يمكن تغيير حالة إعلان قيد المراجعة أو مرفوض.'));
        }

        $renewal->renew($listing);

        return back()->with('success', __('تم تجديد الإعلان.'));
    }

    public function toggleSold(int $id): RedirectResponse
    {
        $listing = Listing::findOrFail($id);

        if (!Auth::check() || (Auth::id() !== $listing->user_id && !Auth::user()->isAdmin())) {
            abort(403);
        }

        if (!Auth::user()->isAdmin() && $listing->isUnderModeration()) {
            return back()->with('error', __('لا يمكن تغيير حالة إعلان قيد المراجعة أو مرفوض.'));
        }

        $listing->is_sold = !$listing->is_sold;
        $listing->status = $listing->is_sold ? 'sold' : 'active';
        $listing->save();

        $msg = $listing->is_sold
            ? __('تم تمييز الإعلان كـ ":label" بنجاح.', ['label' => __($listing->done_label)])
            : __('تمت إعادة تنشيط الإعلان.');
        return back()->with('success', $msg);
    }
}

