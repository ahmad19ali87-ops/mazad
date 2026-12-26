<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    /**
     * Generate dynamic SEO XML Sitemap covering all core pages, categories, active listings, and sellers.
     */
    public function index(): Response
    {
        $xml = Cache::remember('seo_sitemap_xml_v1', 600, function () {
            $baseUrl = rtrim(config('app.url', url('/')), '/');
            $urls = [];

            $addUrl = function (string $loc, string $changefreq = 'daily', string $priority = '0.8', ?string $lastmod = null) use (&$urls) {
                $urls[] = [
                    'loc' => $loc,
                    'changefreq' => $changefreq,
                    'priority' => $priority,
                    'lastmod' => $lastmod,
                ];
            };

            // Static & Hub Pages
            $addUrl($baseUrl . '/', 'hourly', '1.0', now()->toAtomString());
            $addUrl($baseUrl . '/listings', 'hourly', '0.9', now()->toAtomString());
            $addUrl($baseUrl . '/featured', 'hourly', '0.9');
            $addUrl($baseUrl . '/wanted', 'daily', '0.8');
            $addUrl($baseUrl . '/rent', 'daily', '0.8');
            $addUrl($baseUrl . '/jobs', 'daily', '0.8');
            $addUrl($baseUrl . '/services', 'daily', '0.8');
            $addUrl($baseUrl . '/privacy-policy', 'monthly', '0.4');
            $addUrl($baseUrl . '/contact', 'monthly', '0.4');
            foreach (['about', 'safety', 'prohibited-ads', 'faq', 'delete-account'] as $path) {
                $addUrl($baseUrl . '/' . $path, 'monthly', '0.4');
            }

            // Categories & Subcategories
            $categories = Category::with(['subcategories' => function ($q) {
                $q->where('is_active', true);
            }])
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();

            foreach ($categories as $cat) {
                $addUrl(
                    $baseUrl . '/category/' . urlencode($cat->slug),
                    'daily',
                    '0.85',
                    optional($cat->updated_at)->toAtomString()
                );

                foreach ($cat->subcategories as $sub) {
                    $addUrl(
                        $baseUrl . '/categories/' . urlencode($cat->slug) . '/' . urlencode($sub->slug),
                        'daily',
                        '0.75',
                        optional($sub->updated_at)->toAtomString()
                    );
                }
            }

            // Active Listings (prioritize pinned & featured first, up to 2000 latest)
            $listings = Listing::query()
                ->select(['id', 'slug', 'updated_at', 'is_pinned', 'is_featured'])
                ->where('status', 'active')
                ->orderByDesc('is_pinned')
                ->orderByDesc('is_featured')
                ->latest('updated_at')
                ->take(2000)
                ->get();

            foreach ($listings as $listing) {
                $addUrl(
                    $baseUrl . '/listings/' . urlencode($listing->slug),
                    'daily',
                    ($listing->is_pinned || $listing->is_featured) ? '0.9' : '0.7',
                    optional($listing->updated_at)->toAtomString()
                );
            }

            // Sellers who have at least 1 active listing
            $sellerIds = Listing::where('status', 'active')->distinct()->pluck('user_id')->take(500);
            if ($sellerIds->isNotEmpty()) {
                $sellers = User::whereIn('id', $sellerIds)->select(['id', 'updated_at'])->get();
                foreach ($sellers as $seller) {
                    $addUrl(
                        $baseUrl . '/sellers/' . $seller->id,
                        'weekly',
                        '0.6',
                        optional($seller->updated_at)->toAtomString()
                    );
                }
            }

            $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
            foreach ($urls as $u) {
                $out .= "  <url>\n";
                $out .= '    <loc>' . e($u['loc']) . "</loc>\n";
                if (!empty($u['lastmod'])) {
                    $out .= '    <lastmod>' . e($u['lastmod']) . "</lastmod>\n";
                }
                $out .= '    <changefreq>' . e($u['changefreq']) . "</changefreq>\n";
                $out .= '    <priority>' . e($u['priority']) . "</priority>\n";
                $out .= "  </url>\n";
            }
            $out .= '</urlset>';

            return $out;
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
        ]);
    }
}
