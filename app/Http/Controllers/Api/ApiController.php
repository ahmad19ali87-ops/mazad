<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdminBroadcast;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Follow;
use App\Models\Governorate;
use App\Models\InAppNotification;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AuthMailService;
use App\Services\ListingRenewalService;
use App\Services\ListingService;
use App\Support\CategoryFields;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApiController extends Controller
{
    protected ListingService $listingService;
    protected AuthMailService $authMailService;

    public function __construct(ListingService $listingService, AuthMailService $authMailService)
    {
        $this->listingService = $listingService;
        $this->authMailService = $authMailService;
    }

    // Auth: Register (Requires 6-Digit Email Code)
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|min:3|max:100',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|min:9|max:25|unique:users,phone',
            'password' => 'required|string|min:6',
            'governorate' => 'nullable|string',
            'whatsapp' => 'nullable|string',
            'role' => 'nullable|in:user,seller',
        ], [
            'name.required' => 'يرجى إدخال الاسم الكامل',
            'email.required' => 'يرجى إدخال البريد الإلكتروني',
            'email.unique' => 'البريد الإلكتروني مسجل مسبقاً',
            'phone.required' => 'يرجى إدخال رقم الهاتف',
            'phone.unique' => 'رقم الهاتف مسجل مسبقاً',
            'password.required' => 'يرجى إدخال كلمة المرور',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 6 خانات',
        ]);

        $verificationCode = (string) random_int(100000, 999999);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'governorate' => $validated['governorate'] ?? null,
            'whatsapp' => $validated['whatsapp'] ?? $validated['phone'],
            'role' => $validated['role'] ?? 'user',
            'is_verified' => false,
            'verification_code' => $verificationCode,
            'verification_code_expires_at' => now()->addMinutes(15),
            'remember_contact_info' => true,
        ]);

        // Send 6-digit verification code from info@ahmadinsights.online
        $this->authMailService->sendVerificationCode($user, $verificationCode);

        return response()->json([
            'success' => true,
            'requires_verification' => true,
            'email' => $user->email,
            'message' => 'تم إنشاء الحساب بنجاح. يرجى إدخال رمز التحقق السداسي المرسل إلى بريدك الإلكتروني لتفعيل الحساب.',
        ], 201);
    }

    // Auth: Verify Email via 6-Digit Code
    public function verifyEmail(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string|size:6',
        ], [
            'email.required' => 'يرجى إدخال البريد الإلكتروني',
            'code.required' => 'يرجى إدخال رمز التحقق السداسي',
            'code.size' => 'رمز التحقق يجب أن يتكون من 6 أرقام',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'المستخدم غير مسجل',
            ], 404);
        }

        if ($user->is_verified) {
            return response()->json([
                'success' => false,
                'message' => 'الحساب مفعل بالفعل، يرجى تسجيل الدخول.',
            ], 409);
        }

        if ($user->verification_code !== trim($request->code)) {
            return response()->json([
                'success' => false,
                'message' => 'رمز التحقق غير صحيح، يرجى التأكد وإعادة المحاولة.',
            ], 422);
        }

        if ($user->verification_code_expires_at && $user->verification_code_expires_at->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'انتهت صلاحية رمز التحقق (الصلاحية 15 دقيقة). يرجى طلب رمز جديد.',
            ], 422);
        }

        // Activate User
        $user->update([
            'is_verified' => true,
            'email_verified_at' => now(),
            'verification_code' => null,
            'verification_code_expires_at' => null,
        ]);

        $token = $user->createToken('mazad_mobile_app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'تم تفعيل الحساب بنجاح! أهلاً بك في صفقه Safqah.',
            'token' => $token,
            'user' => $user->makeVisible(['email', 'google_id']),
        ]);
    }

    // Auth: Resend 6-Digit Verification Code
    public function resendVerification(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'المستخدم غير مسجل'], 404);
        }

        if ($user->is_verified) {
            return response()->json(['success' => true, 'message' => 'الحساب مفعل بالفعل']);
        }

        $newCode = (string) random_int(100000, 999999);
        $user->update([
            'verification_code' => $newCode,
            'verification_code_expires_at' => now()->addMinutes(15),
        ]);

        $this->authMailService->sendVerificationCode($user, $newCode);

        return response()->json([
            'success' => true,
            'message' => 'تم إرسال رمز تحقق سداسي جديد إلى بريدك الإلكتروني بنجاح',
        ]);
    }

    // Auth: Forgot Password (Send 6-digit code and link)
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'لم نتمكن من العثور على حساب مسجل بهذا البريد الإلكتروني',
            ], 404);
        }

        $resetCode = (string) random_int(100000, 999999);
        $resetToken = Str::random(60);

        $user->update([
            'password_reset_code' => $resetCode,
            'password_reset_token' => $resetToken,
            'password_reset_expires_at' => now()->addMinutes(15),
        ]);

        $resetUrl = route('password.reset', [
            'token' => $resetToken,
            'email' => $user->email,
        ]);

        $this->authMailService->sendPasswordReset($user, $resetCode, $resetUrl);

        return response()->json([
            'success' => true,
            'message' => 'تم إرسال رمز الاستعادة ورابط التعيين إلى بريدك الإلكتروني بنجاح',
        ]);
    }

    // Auth: Reset Password (Accepts 6-digit code or link token)
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:6|confirmed',
            'code' => 'nullable|string',
            'token' => 'nullable|string',
        ], [
            'email.required' => 'يرجى إدخال البريد الإلكتروني',
            'password.required' => 'يرجى إدخال كلمة المرور الجديدة',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 6 أحرف',
        ]);

        if (!$request->filled('code') && !$request->filled('token')) {
            return response()->json([
                'success' => false,
                'message' => 'يرجى تزويد رمز الاستعادة السداسي أو رابط التعيين',
            ], 422);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'المستخدم غير مسجل'], 404);
        }

        if ($user->password_reset_expires_at && $user->password_reset_expires_at->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'انتهت صلاحية رمز ورابط الاستعادة (الصلاحية 15 دقيقة). يرجى طلب استعادة جديدة.',
            ], 422);
        }

        $valid = false;

        if ($request->filled('code') && $user->password_reset_code && trim($request->code) === $user->password_reset_code) {
            $valid = true;
        }

        if ($request->filled('token') && $user->password_reset_token && $request->token === $user->password_reset_token) {
            $valid = true;
        }

        if (!$valid) {
            return response()->json([
                'success' => false,
                'message' => 'رمز التحقق أو رابط الاستعادة غير صالح',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->password),
            'password_reset_code' => null,
            'password_reset_token' => null,
            'password_reset_expires_at' => null,
            'is_verified' => true,
            'email_verified_at' => $user->email_verified_at ?: now(),
        ]);

        $user->tokens()->delete();
        $token = $user->createToken('mazad_mobile_app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'تمت إعادة تعيين كلمة المرور بنجاح وتم تسجيل دخولك',
            'token' => $token,
            'user' => $user->makeVisible(['email', 'google_id']),
        ]);
    }

    // Auth: Login
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات الدخول غير صحيحة',
            ], 401);
        }

        if ($user->banned_at) {
            return response()->json(['success' => false, 'message' => 'تم إيقاف حسابك لمخالفة شروط الاستخدام.'], 403);
        }

        // Require email verification
        if (!$user->is_verified) {
            $code = (string) random_int(100000, 999999);
            $user->update([
                'verification_code' => $code,
                'verification_code_expires_at' => now()->addMinutes(15),
            ]);
            $this->authMailService->sendVerificationCode($user, $code);

            return response()->json([
                'success' => false,
                'requires_verification' => true,
                'email' => $user->email,
                'message' => 'حسابك بحاجة إلى تفعيل. لقد أرسلنا رمز تحقق سداسي جديد إلى بريدك الإلكتروني.',
            ], 403);
        }

        $token = $user->createToken('mazad_mobile_app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الدخول بنجاح',
            'token' => $token,
            'user' => $user->makeVisible(['email', 'google_id']),
        ]);
    }

    // Auth: Logout
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['success' => true, 'message' => 'تم تسجيل الخروج بنجاح']);
    }

    // Current User Profile
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->loadCount(['listings', 'followers', 'following']);
        return response()->json(['success' => true, 'user' => $user->makeVisible(['email', 'google_id'])]);
    }

    // Active Sponsored & Promotional Banners (Cached for high concurrency)
    public function banners(): JsonResponse
    {
        $banners = Cache::remember('api_banners_v1', 120, function () {
            return Banner::active()
                ->with(['listing' => function ($q) {
                    $q->select('id', 'title', 'slug', 'price', 'currency', 'status');
                }])
                ->get();
        });

        return response()->json([
            'success' => true,
            'data' => $banners,
        ]);
    }

    // Categories and Subcategories (Cached for high concurrency)
    public function categories(): JsonResponse
    {
        $categories = Cache::remember('api_categories_v1', 300, function () {
            return Category::with(['subcategories' => function ($q) {
                $q->where('is_active', true);
            }])
                ->withCount(['listings' => function ($q) {
                    $q->where('status', 'active');
                }])
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        });

        return response()->json(['success' => true, 'data' => $categories]);
    }

    // Locations (Governorates with Regions & Districts - Cached for high concurrency)
    public function locations(): JsonResponse
    {
        $governorates = Cache::remember('api_locations_v1', 3600, function () {
            return Governorate::with(['regions.districts'])
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();
        });

        return response()->json(['success' => true, 'data' => $governorates]);
    }

    // Listings index with filtering (Category, Subcategory, Condition, Governorate, Price, Search)
    public function listings(Request $request): JsonResponse
    {
        // تُخزن صفحات التصفح الأولى دقيقة واحدة، لأنها أكثر الطلبات تكراراً
        $cacheKey = $this->listingsCacheKey($request);
        $version = Cache::get('listings_version', '0');

        if ($cacheKey && ($hit = Cache::get($cacheKey)) && $hit['version'] === $version) {
            return JsonResponse::fromJsonString($hit['json']);
        }

        $query = Listing::with(['category', 'subcategory', 'governorate', 'region', 'district', 'images', 'user'])
            ->visible();

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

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

        if ($request->filled('subcategory_id')) {
            $query->where('subcategory_id', $request->subcategory_id);
        }

        // Condition: 'new' vs 'used' (الجديد من القديم)
        if ($request->filled('condition') && in_array($request->condition, ['new', 'used'])) {
            $query->ofCondition($request->condition);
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

        if ($request->filled('governorate_id')) {
            $query->where('governorate_id', $request->governorate_id);
        }

        if ($request->filled('region_id')) {
            $query->where('region_id', $request->region_id);
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', (float)$request->min_price);
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float)$request->max_price);
        }

        if ($request->filled('currency')) {
            $query->where('currency', $request->currency);
        }

        if ($request->filled('q')) {
            $search = '%' . trim($request->q) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', $search)
                  ->orWhere('description', 'like', $search)
                  ->orWhere('street_address', 'like', $search);
            });
        }

        // المباعة دائماً في الأسفل ثم الترتيب المطلوب
        $query->soldLast();

        $sort = $request->get('sort', 'latest');
        if ($sort === 'price_asc') {
            $query->orderBy('price', 'asc');
        } elseif ($sort === 'price_desc') {
            $query->orderBy('price', 'desc');
        } elseif ($sort === 'popular') {
            $query->orderBy('views_count', 'desc');
        } else {
            $query->orderByDesc('is_pinned')->orderByDesc('is_featured')->latest();
        }

        $perPage = min((int)$request->get('per_page', 15), 50);
        $paginated = $query->paginate($perPage);

        $response = response()->json([
            'success' => true,
            'data' => $paginated->items(),
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ]);

        if ($cacheKey) {
            Cache::put($cacheKey, ['version' => $version, 'json' => $response->getContent()], 60);
        }

        return $response;
    }

    // null يعني لا تخزين: بحث نصي أو سعري، أو مشاهد يرى قائمة خاصة به (مدير أو لديه محظورون)
    private function listingsCacheKey(Request $request): ?string
    {
        if ($request->filled('q') || $request->filled('min_price') || $request->filled('max_price') || (int) $request->query('page', 1) > 5) {
            return null;
        }

        $viewer = $request->user() ?? $request->user('sanctum');
        if ($viewer && ($viewer->isAdmin() || DB::table('user_blocks')->where('user_id', $viewer->id)->exists())) {
            return null;
        }

        $params = $request->only([
            'category_id', 'category', 'subcategory_id', 'condition', 'listing_type', 'featured', 'is_featured',
            'job_type', 'governorate_id', 'region_id', 'currency', 'sort', 'per_page', 'page',
        ]);
        ksort($params);

        return 'api_listings_' . md5($request->getSchemeAndHttpHost() . json_encode($params));
    }

    // Single Listing Details
    public function showListing(Request $request, $idOrSlug): JsonResponse
    {
        $listing = Listing::with([
            'category',
            'subcategory',
            'governorate',
            'region',
            'district',
            'images',
            'user' => function ($q) {
                $q->select('id', 'name', 'phone', 'whatsapp', 'bio', 'governorate', 'avatar', 'role', 'is_verified', 'badge_verified_at', 'created_at')
                  ->withCount('followers');
            },
            'comments.user:id,name,avatar',
            'comments.replies.user:id,name,avatar',
        ])
            ->where(is_numeric($idOrSlug) ? 'id' : 'slug', $idOrSlug)
            ->firstOrFail();

        abort_unless($listing->isViewableBy($request->user('sanctum')), 404, 'الإعلان غير موجود أو غير متاح');

        $listing->recordView($request, $request->user('sanctum'));

        $isFollowing = false;
        $isFavorited = false;
        if ($request->user('sanctum')) {
            $isFollowing = $request->user('sanctum')->isFollowing($listing->user_id);
            $isFavorited = $request->user('sanctum')->savedListings()->where('listing_id', $listing->id)->exists();
        }

        return response()->json([
            'success' => true,
            'data' => $listing,
            'is_following_seller' => $isFollowing,
            'is_favorited' => $isFavorited,
        ]);
    }

    // Seller Storefront & Active Listings (Public)
    public function sellerProfile(Request $request, int $id): JsonResponse
    {
        $seller = User::select(['id', 'name', 'phone', 'whatsapp', 'bio', 'governorate', 'avatar', 'role', 'is_verified', 'badge_verified_at', 'created_at'])
            ->withCount([
                'listings' => fn ($q) => $q->where('status', 'active'),
                'followers',
            ])
            ->findOrFail($id);

        $listings = Listing::with(['category', 'subcategory', 'governorate', 'region', 'images', 'user'])
            ->where('user_id', $seller->id)
            ->visible()
            ->soldLast()
            ->orderByDesc('is_pinned')
            ->orderByDesc('is_featured')
            ->latest()
            ->take(40)
            ->get();

        $isFollowing = false;
        if ($request->user('sanctum')) {
            $isFollowing = $request->user('sanctum')->isFollowing($seller->id);
        }

        return response()->json([
            'success' => true,
            'seller' => $seller,
            'is_following' => $isFollowing,
            'data' => $listings,
        ]);
    }

    // Store listing via API
    public function storeListing(Request $request): JsonResponse
    {
        $user = $request->user();

        Listing::prepareLostFound($request);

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
            'description' => 'required|string|min:15',
            'governorate_id' => 'required|exists:governorates,id',
            'region_id' => 'nullable|exists:regions,id',
            'district_id' => 'nullable|exists:districts,id',
            'district_name' => 'nullable|string|max:100',
            'street_address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'whatsapp' => 'nullable|string|max:30',
            'allow_comments' => 'nullable|boolean',
            'specs' => 'nullable',
            'images' => 'nullable|array|max:10',
            'images.*' => 'nullable',
        ];

        if ($request->has('terms_accepted') || $request->boolean('wizard_submitted')) {
            $rules['terms_accepted'] = 'required|accepted';
        }

        $validated = $request->validate($rules, [
            'terms_accepted.required' => 'يجب الموافقة على إقرار مسؤولية المعلن وإخلاء مسؤولية المنصة قبل النشر',
            'terms_accepted.accepted' => 'يجب الموافقة على إقرار مسؤولية المعلن وإخلاء مسؤولية المنصة قبل النشر',
        ]);

        $listingType = $validated['listing_type'] ?? 'sale';
        if ($listingType === 'job_seek') {
            $validated['job_type'] = 'seeker';
            $validated['condition'] = $validated['condition'] ?? 'used';
        } elseif ($listingType === 'job_offer') {
            $validated['job_type'] = 'vacancy';
            $validated['condition'] = $validated['condition'] ?? 'used';
        } else {
            $validated['condition'] = $validated['condition'] ?? 'used';
        }

        $validated['specs'] = CategoryFields::collect($request);
        CategoryFields::assertRequired($request, $validated['specs'], $listingType);

        $validated['terms_accepted'] = true;
        $validated['title'] = strip_tags($validated['title']);
        $validated['description'] = strip_tags($validated['description'], '<p><br><b><strong><ul><li><ol>');

        $images = $request->file('images', []);
        $listing = $this->listingService->createListing($user, $validated, $images);
        Cache::forget('api_categories_v1');

        $msg = $listing->status === 'pending'
            ? 'تم إرسال إعلانك بنجاح وهو قيد المراجعة من قبل الإدارة وسيتم نشره فور اعتماده.'
            : 'تم نشر الإعلان بنجاح وتم إشعار المتابعين';

        return response()->json([
            'success' => true,
            'message' => $msg,
            'data' => $listing->load(['images', 'category', 'governorate']),
        ], 201);
    }

    // Update listing via API
    public function updateListing(Request $request, int $id): JsonResponse
    {
        $listing = Listing::findOrFail($id);
        $user = $request->user();

        if ($user->id !== $listing->user_id && !$user->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'غير مصرح لك بتعديل هذا الإعلان'], 403);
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
            'description' => 'required|string|min:15',
            'governorate_id' => 'required|exists:governorates,id',
            'region_id' => 'nullable|exists:regions,id',
            'district_id' => 'nullable|exists:districts,id',
            'district_name' => 'nullable|string|max:100',
            'street_address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'whatsapp' => 'nullable|string|max:30',
            'allow_comments' => 'nullable|boolean',
            'status' => 'nullable|in:active,sold,pending',
            'specs' => 'nullable',
            'images' => 'nullable|array|max:10',
            'images.*' => 'nullable',
            'delete_image_ids' => 'nullable|array',
            'delete_image_ids.*' => 'integer',
        ]);

        $listingType = $validated['listing_type'] ?? $listing->listing_type;
        if ($listingType === 'job_seek') {
            $validated['job_type'] = 'seeker';
        } elseif ($listingType === 'job_offer') {
            $validated['job_type'] = 'vacancy';
        }

        // التطبيقات القديمة لا ترسل المواصفات عند التعديل، فتبقى كما هي
        unset($validated['specs']);
        if ($request->has('specs')) {
            $validated['specs'] = CategoryFields::collect($request);
            CategoryFields::assertRequired($request, $validated['specs'], $listingType);
        }

        $images = $request->file('images', []);
        $updatedListing = $this->listingService->updateListing($listing, $validated, $images, $user, $validated['delete_image_ids'] ?? []);
        Cache::forget('api_categories_v1');

        return response()->json([
            'success' => true,
            'message' => 'تم حفظ تعديلات الإعلان بنجاح',
            'data' => $updatedListing->load(['images', 'category', 'governorate']),
        ]);
    }

    // Delete listing via API
    public function destroyListing(Request $request, int $id): JsonResponse
    {
        $listing = Listing::findOrFail($id);
        $user = $request->user();

        if ($user->id !== $listing->user_id && !$user->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'غير مصرح بحذف هذا الإعلان'], 403);
        }

        if ($user->id === $listing->user_id) {
            $listing->purgeImages();
        }
        $listing->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف الإعلان بنجاح',
        ]);
    }

    // Add Comment on Listing
    public function addComment(Request $request, int $listingId): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'comment' => 'required|string|min:2|max:1000',
            'parent_id' => 'nullable|exists:comments,id',
        ]);

        $listing = Listing::findOrFail($listingId);
        abort_unless($listing->isViewableBy($user), 404, 'الإعلان غير موجود أو غير متاح');

        if (!$listing->allow_comments) {
            return response()->json(['success' => false, 'message' => 'التعليقات مغلقة على هذه السلعة'], 403);
        }

        if (\App\Services\ModerationService::hasBlocked($listing->user_id, $user->id)) {
            return response()->json(['success' => false, 'message' => 'لا يمكنك التعليق على إعلانات هذا المعلن.'], 403);
        }

        $comment = Comment::create([
            'listing_id' => $listing->id,
            'user_id' => $user->id,
            'parent_id' => $validated['parent_id'] ?? null,
            'comment' => strip_tags($validated['comment']),
            'is_approved' => true,
        ]);

        if ($listing->user_id !== $user->id) {
            InAppNotification::create([
                'user_id' => $listing->user_id,
                'title' => 'تعليق جديد على سلعتك',
                'message' => 'علق ' . $user->name . ' على إعلانك: ' . $listing->title,
                'type' => 'new_comment',
                'action_url' => '/listings/' . $listing->slug,
                'data' => ['listing_id' => $listing->id, 'comment_id' => $comment->id],
                'is_read' => false,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'تمت إضافة التعليق بنجاح',
            'data' => $comment->load('user:id,name,avatar'),
        ], 201);
    }

    // Toggle Follow Seller
    public function toggleFollow(Request $request, int $sellerId): JsonResponse
    {
        $user = $request->user();

        if ($user->id === $sellerId) {
            return response()->json(['success' => false, 'message' => 'لا يمكنك متابعة نفسك'], 422);
        }

        $seller = User::findOrFail($sellerId);

        $follow = Follow::where('follower_id', $user->id)->where('seller_id', $sellerId)->first();

        if ($follow) {
            $follow->delete();
            $isFollowing = false;
            $msg = 'تم إلغاء متابعة ' . $seller->name;
        } else {
            Follow::create([
                'follower_id' => $user->id,
                'seller_id' => $sellerId,
            ]);
            $isFollowing = true;
            $msg = 'تمت متابعة ' . $seller->name . ' بنجاح! ستصلك إشعارات عند إضافة سلع جديدة.';

            InAppNotification::create([
                'user_id' => $seller->id,
                'title' => 'متابع جديد!',
                'message' => 'بدأ ' . $user->name . ' بمتابعتك.',
                'type' => 'new_follower',
                // الضغط عليه يفتح صفحة المتابِع
                'action_url' => '/sellers/' . $user->id,
                'is_read' => false,
            ]);
        }

        return response()->json([
            'success' => true,
            'is_following' => $isFollowing,
            'followers_count' => $seller->followers()->count(),
            'message' => $msg,
        ]);
    }

    // User's listings
    public function myListings(Request $request): JsonResponse
    {
        $listings = Listing::with(['category', 'governorate', 'images'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $listings->items(),
            'pagination' => [
                'current_page' => $listings->currentPage(),
                'last_page' => $listings->lastPage(),
                'total' => $listings->total(),
            ],
        ]);
    }

    // Public + Personal Notification Feed (for background push polling & Notifications screen)
    public function notificationFeed(Request $request): JsonResponse
    {
        $sinceId = (int) $request->query('since_broadcast_id', 0);

        $broadcasts = Cache::remember('api_public_broadcasts_v1', 60, function () {
            return AdminBroadcast::where('send_app', true)
                ->latest('id')
                ->take(20)
                ->get(['id', 'title', 'message', 'target_audience', 'action_url', 'created_at']);
        });

        $items = [];
        $user = $request->user('sanctum');

        if ($user) {
            $personal = $user->inAppNotifications()
                ->latest('id')
                ->take(30)
                ->get();

            foreach ($personal as $n) {
                $items[] = [
                    'feed_key' => 'user_' . $n->id,
                    'id' => $n->id,
                    'title' => $n->title,
                    'message' => $n->message,
                    'type' => $n->type ?? 'system',
                    'action_url' => $n->action_url,
                    'is_read' => (bool)$n->is_read,
                    'created_at' => optional($n->created_at)->toIso8601String(),
                ];
            }
        } else {
            foreach ($broadcasts as $b) {
                // الزائر لا يرى إلا إشعارات الأسبوع الأخير
                if ($b->id <= $sinceId || $b->created_at?->lt(now()->subDays(InAppNotification::KEEP_READ_DAYS))) {
                    continue;
                }
                $items[] = [
                    'feed_key' => 'broadcast_' . $b->id,
                    'id' => $b->id,
                    'title' => $b->title,
                    'message' => $b->message,
                    'type' => 'admin_broadcast',
                    'action_url' => $b->action_url,
                    'is_read' => false,
                    'created_at' => optional($b->created_at)->toIso8601String(),
                ];
            }
        }

        // Also include latest broadcast summary if user is logged in and broadcasts weren't inserted individually
        $latestBroadcast = $broadcasts->first();
        return response()->json([
            'success' => true,
            'data' => $items,
            'latest_broadcast_id' => $latestBroadcast ? $latestBroadcast->id : 0,
            'unread_count' => collect($items)->where('is_read', false)->count(),
        ]);
    }

    // In-app Notifications
    public function notifications(Request $request): JsonResponse
    {
        $notifications = $request->user()->inAppNotifications()->paginate(20);
        $request->user()->inAppNotifications()->where('is_read', false)->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'data' => $notifications->items(),
            'pagination' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    // Public Site & App Appearance Settings (Cached + includes rich Privacy Policy & Developer details)
    public function settings(): JsonResponse
    {
        $settings = Cache::remember('api_settings_v1', 600, function () {
            $raw = SiteSetting::all()->pluck('value', 'key')->toArray();

            $raw['privacy_policy_text'] = !empty($raw['privacy_policy_text'])
                ? $raw['privacy_policy_text']
                : SiteSetting::defaultPrivacyPolicy();
            $raw['terms_of_use_text'] = !empty($raw['terms_of_use_text'])
                ? $raw['terms_of_use_text']
                : SiteSetting::defaultTermsOfUse();
            $raw['developer_name'] = !empty($raw['developer_name'])
                ? $raw['developer_name']
                : SiteSetting::defaultDeveloperName();
            $raw['developer_url'] = !empty($raw['developer_url'])
                ? $raw['developer_url']
                : SiteSetting::defaultDeveloperUrl();
            $raw['mobile_app_version'] = !empty($raw['mobile_app_version'])
                ? $raw['mobile_app_version']
                : SiteSetting::defaultAppVersion();

            return $raw;
        });
        //الجديده لاشعارات
        

        return response()->json([
            'success' => true,
            'data' => $settings,
        ]);
    }

    // Google Sign-In for Mobile & Web API (verifies real Google id_token or access_token)
    public function googleLogin(Request $request): JsonResponse
{
    $googleEmail = null;
    $googleName = null;
    $googleId = null;
    $avatarUrl = null;


        if ($request->filled('id_token')) {
            $tokenRes = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $request->input('id_token'),
            ]);

            if (!$tokenRes->ok()) {
                return response()->json([
                    'success' => false,
                    'message' => 'تعذر التحقق من رمز الدخول من Google.',
                ], 401);
            }

            $payload = $tokenRes->json();
            $expectedClientId = config('services.google.client_id');
            $aud = $payload['aud'] ?? '';
            $azp = $payload['azp'] ?? '';

            if ($expectedClientId && $aud !== $expectedClientId && $azp !== $expectedClientId) {
                return response()->json([
                    'success' => false,
                    'message' => 'رمز Google غير مطابق لإعدادات التطبيق.',
                ], 401);
            }

            if (empty($payload['sub'])) {
    return response()->json([
        'success' => false,
        'message' => 'بيانات حساب Google غير مكتملة.',
    ], 401);
}

            if (empty($payload['email']) || (($payload['email_verified'] ?? false) !== true && ($payload['email_verified'] ?? '') !== 'true')) {
                return response()->json([
                    'success' => false,
                    'message' => 'يرجى استخدام حساب Google ببريد إلكتروني موثق.',
                ], 422);
            }

            $googleEmail = $payload['email'];
            $googleName = $payload['name'] ?? ($googleName ?: 'مستخدم Google');
            $googleId = $payload['sub'] ?? $googleId;
            $avatarUrl = $payload['picture'] ?? $avatarUrl;
        } elseif ($request->filled('access_token')) {
            $clientId = config('services.google.client_id');
            $check = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', [
                'access_token' => $request->input('access_token'),
            ]);

            if (!$clientId || !$check->ok()
                || ($check->json('aud') !== $clientId && $check->json('azp') !== $clientId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'رمز Google غير مطابق لإعدادات التطبيق.',
                ], 401);
            }

            $userInfoRes = Http::timeout(10)
                ->withToken($request->input('access_token'))
                ->get('https://www.googleapis.com/oauth2/v3/userinfo');

            if (!$userInfoRes->ok() || empty($userInfoRes->json('email'))) {
                return response()->json([
                    'success' => false,
                    'message' => 'تعذر جلب بيانات حساب Google.',
                ], 401);
            }

            $payload = $userInfoRes->json();

            if (!in_array($payload['email_verified'] ?? false, [true, 'true'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'يرجى استخدام حساب Google ببريد إلكتروني موثق.',
                ], 422);
            }

            $googleEmail = $payload['email'];
            $googleName = $payload['name'] ?? ($googleName ?: 'مستخدم Google');
            $googleId = $payload['sub'] ?? $googleId;
            $avatarUrl = $payload['picture'] ?? $avatarUrl;

        } else {
    return response()->json([
        'success' => false,
        'message' => 'يجب إرسال Google ID Token أو Access Token',
    ], 422);
}

      if (empty($googleId)) {
    return response()->json([
        'success' => false,
        'message' => 'تعذر التحقق من معرف حساب Google.',
    ], 422);
}
        $avatarUrl = $avatarUrl ?: 'https://lh3.googleusercontent.com/a/default-user';

        $user = User::where('email', $googleEmail)->first();

if (!$user && $googleId) {
    $user = User::where('google_id', $googleId)->first();
}

        if ($user) {
            if (!$user->is_verified) {
                $user->tokens()->delete();
                $user->forceFill(['password' => Str::random(40), 'remember_token' => Str::random(60)])->save();
            }
            $user->update([
                'google_id' => $user->google_id ?: $googleId,
                'avatar_url' => $user->avatar_url ?: $avatarUrl,
                'is_verified' => true,
                'email_verified_at' => $user->email_verified_at ?: now(),
            ]);
        } else {
            $user = User::create([
                'name' => $googleName,
                'email' => $googleEmail,
                'phone' => null,
                'password' => Hash::make(Str::random(16)),
                'google_id' => $googleId,
                'avatar_url' => $avatarUrl,
                'role' => 'user',
                'is_verified' => true,
                'email_verified_at' => now(),
                'remember_contact_info' => true,
            ]);
        }

        $token = $user->createToken('mazad-mobile-google')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الدخول بحساب Google بنجاح',
            'token' => $token,
            'user' => $user->makeVisible(['email', 'google_id']),
        ]);
    }

    // Toggle Sold status
    public function toggleSold(Request $request, int $id): JsonResponse
    {
        $listing = Listing::findOrFail($id);

        if ($request->user()->id !== $listing->user_id && !$request->user()->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'غير مصرح'], 403);
        }

        if (!$request->user()->isAdmin() && $listing->isUnderModeration()) {
            return response()->json(['success' => false, 'message' => 'لا يمكن تغيير حالة إعلان قيد المراجعة أو مرفوض.'], 403);
        }

        $listing->is_sold = !$listing->is_sold;
        $listing->status = $listing->is_sold ? 'sold' : 'active';
        $listing->save();

        return response()->json([
            'success' => true,
            'is_sold' => $listing->is_sold,
            'status' => $listing->status,
            'message' => $listing->is_sold ? 'تم تمييز الإعلان كـ "' . $listing->done_label . '"' : 'تمت إعادة عرض الإعلان',
        ]);
    }

    // «ما زال متاحاً»: يبدأ مدة جديدة للإعلان
    public function renewListing(Request $request, int $id, ListingRenewalService $renewal): JsonResponse
    {
        $listing = Listing::findOrFail($id);

        if ($request->user()->id !== $listing->user_id) {
            return response()->json(['success' => false, 'message' => 'غير مصرح'], 403);
        }

        if (!in_array($listing->status, ['active', 'expired'], true)) {
            return response()->json(['success' => false, 'message' => 'لا يمكن تغيير حالة إعلان قيد المراجعة أو مرفوض.'], 403);
        }

        $renewal->renew($listing);

        return response()->json(['success' => true, 'message' => 'تم تجديد الإعلان.']);
    }

    // Toggle Favorite status
    public function toggleFavorite(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $listing = Listing::findOrFail($id);

        if ($user->savedListings()->where('listing_id', $listing->id)->exists()) {
            $user->savedListings()->detach($listing->id);
            $isFavorited = false;
            $msg = 'تمت إزالة السلعة من المفضلة';
        } else {
            abort_unless($listing->isViewableBy($user), 404, 'الإعلان غير موجود أو غير متاح');
            $user->savedListings()->attach($listing->id);
            $isFavorited = true;
            $msg = 'تمت إضافة السلعة إلى المفضلة';
        }

        return response()->json([
            'success' => true,
            'is_favorited' => $isFavorited,
            'message' => $msg,
        ]);
    }

    // List User Favorites
    public function favorites(Request $request): JsonResponse
    {
        $user = $request->user();
        $favorites = $user->savedListings()
            ->visible()
            ->with(['category', 'governorate', 'images', 'user'])
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $favorites->items(),
            'pagination' => [
                'current_page' => $favorites->currentPage(),
                'last_page' => $favorites->lastPage(),
                'total' => $favorites->total(),
            ],
        ]);
    }

    // User Mobile Dashboard (Stats, Purchases, Sales, Following)
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();

        $counts = [
            'total_listings' => Listing::where('user_id', $user->id)->count(),
            'active_listings' => Listing::where('user_id', $user->id)->where('is_sold', false)->where('status', 'active')->count(),
            'sold_listings' => Listing::where('user_id', $user->id)->where('is_sold', true)->count(),
            'wanted_listings' => Listing::where('user_id', $user->id)->where('listing_type', 'wanted')->count(),
            'views_count' => (int) Listing::where('user_id', $user->id)->sum('views_count'),
            'followers_count' => $user->followers()->count(),
            'following_count' => $user->following()->count(),
        ];

        $savedListings = $user->savedListings()->visible()->with(['category', 'images', 'governorate'])->take(10)->get();
        $followingSellers = $user->following()->withCount('listings')->take(10)->get();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user->makeVisible(['email', 'google_id']),
                'counts' => $counts,
                'saved_listings' => $savedListings,
                'following_sellers' => $followingSellers,
            ],
        ]);
    }

    // Update Profile via API
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|min:3|max:100',
            'phone' => 'nullable|string|min:9|max:25|unique:users,phone,' . $user->id,
            'whatsapp' => 'nullable|string|max:30',
            'governorate' => 'nullable|string|max:100',
            'bio' => 'nullable|string|max:500',
            'remember_contact_info' => 'nullable|boolean',
            'new_password' => 'nullable|string|min:6|max:100',
        ], [
            'name.required' => 'يرجى إدخال الاسم الكامل',
            'name.min' => 'الاسم يجب أن يتكون من 3 أحرف على الأقل',
            'phone.min' => 'رقم الهاتف غير مكتمل',
            'phone.unique' => 'رقم الهاتف مستخدم في حساب آخر',
            'new_password.min' => 'كلمة المرور الجديدة يجب ألا تقل عن 6 أحرف',
        ]);

        $updateData = [
            'name' => $validated['name'],
            'phone' => array_key_exists('phone', $validated) && $validated['phone'] !== '' ? $validated['phone'] : $user->phone,
            'whatsapp' => $validated['whatsapp'] ?? $user->whatsapp,
            'governorate' => $validated['governorate'] ?? $user->governorate,
            'bio' => $validated['bio'] ?? $user->bio,
            'remember_contact_info' => array_key_exists('remember_contact_info', $validated)
                ? (bool) $validated['remember_contact_info']
                : $user->remember_contact_info,
        ];

        if (!empty($validated['new_password'])) {
            $updateData['password'] = Hash::make($validated['new_password']);
        }

        $user->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث الملف الشخصي بنجاح',
            'user' => $user->fresh()->makeVisible(['email', 'google_id']),
        ]);
    }

    // Delete Own Account permanently via API
    public function deleteAccount(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن حذف حساب المدير الرئيسي من تطبيق الجوال لحماية النظام.',
            ], 403);
        }

        // ملفات صور إعلاناته (ومنها المحذوفة سابقاً) تُمسح بعد نجاح حذف الحساب
        $images = \App\Models\ListingImage::whereIn('listing_id', Listing::withTrashed()->withoutGlobalScopes()->where('user_id', $user->id)->pluck('id'))->get();

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            Listing::where('user_id', $user->id)->delete();
            Follow::where('follower_id', $user->id)->orWhere('seller_id', $user->id)->delete();
            Comment::where('user_id', $user->id)->delete();
            InAppNotification::where('user_id', $user->id)->delete();
            $user->savedListings()->detach();
            $user->delete();
        });

        $images->each->deleteWithFile();

        Cache::forget('web_persistent_vip_v1');
        Cache::forget('seo_sitemap_xml_v1');

        return response()->json([
            'success' => true,
            'message' => 'تم حذف حسابك وجميع بياناتك وإعلاناتك بنجاح.',
        ]);
    }
}

