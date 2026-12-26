<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::withCount(['listings', 'followers']);

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('q')) {
            $q = '%' . $request->q . '%';
            $query->where(function ($b) use ($q) {
                $b->where('name', 'like', $q)
                  ->orWhere('email', 'like', $q)
                  ->orWhere('phone', 'like', $q);
            });
        }

        $users = $query->latest()->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function toggleVerification(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $user->is_verified = !$user->is_verified;
        $user->save();

        $msg = $user->is_verified ? 'تم توثيق حساب المستخدم بنجاح ومنحه شارة التوثيق.' : 'تم إلغاء توثيق الحساب.';
        return back()->with('success', $msg);
    }

    public function updateRole(Request $request, int $id): RedirectResponse
    {
        $request->validate(['role' => 'required|in:admin,seller,user']);
        $user = User::findOrFail($id);
        $user->role = $request->role;
        $user->save();

        return back()->with('success', 'تم تحديث دور المستخدم إلى ' . $request->role);
    }

    // إيقاف المستخدم المسيء أو إعادته
    public function toggleBan(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        if ($user->isAdmin()) {
            return back()->with('error', 'لا يمكن إيقاف حساب إداري.');
        }

        $user->forceFill(['banned_at' => $user->banned_at ? null : now()])->save();
        if ($user->banned_at) {
            $user->tokens()->delete();
        }
        Cache::forget('api_categories_v1');
        Cache::forget('api_banners_v1');

        return back()->with('success', $user->banned_at ? 'تم إيقاف المستخدم وإخفاء محتواه.' : 'تم إلغاء إيقاف المستخدم.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        if ($user->id === 1 || $user->email === 'admin@mazad.sy') {
            return back()->with('error', 'لا يمكن حذف الحساب الإداري الرئيسي.');
        }

        $images = \App\Models\ListingImage::whereIn('listing_id', \App\Models\Listing::withTrashed()->withoutGlobalScopes()->where('user_id', $user->id)->pluck('id'))->get();

        $user->tokens()->delete();
        $user->delete();
        $images->each->deleteWithFile();

        return back()->with('success', 'تم حذف المستخدم وجميع بياناته بنجاح.');
    }
}

