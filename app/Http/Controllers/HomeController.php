<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        // الأقسام وأعدادها والإحصاءات تُحسب مرة كل بضع دقائق بدل كل زيارة
        $categories = Cache::remember('web_home_categories_v1', 300, fn () => Category::withCount(['listings' => function ($q) {
            $q->where('status', 'active');
        }])
            ->with(['subcategories' => function ($q) {
                $q->where('is_active', true);
            }])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get());

        $featuredListings = Listing::with(['category', 'governorate', 'region', 'images', 'user'])
            ->where('status', 'active')
            ->where('is_featured', true)
            ->latest()
            ->take(8)
            ->get();

        $latestListings = Listing::with(['category', 'governorate', 'region', 'images', 'user'])
            ->visible()
            ->soldLast()
            ->latest()
            ->take(12)
            ->get();

        $governorates = Governorate::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        // Active Featured Banners (سلايدرات البنرات الإعلانية)
        $banners = Banner::active()->with('listing.category')->take(6)->get();

        // Stats
        $counts = Cache::remember('web_home_counts_v1', 300, fn () => [
            'total' => Listing::where('status', 'active')->count(),
            'new' => Listing::where('status', 'active')->ofCondition('new')->count(),
            'used' => Listing::where('status', 'active')->ofCondition('used')->count(),
            'sellers' => User::where('role', 'seller')->count(),
        ]);

        return view('home', compact('categories', 'featuredListings', 'latestListings', 'governorates', 'counts', 'banners'));
    }
}

