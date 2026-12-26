<?php

namespace App\Http\Controllers;

use App\Models\SavedSearch;
use App\Services\SavedSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SavedSearchController extends Controller
{
    public function __construct(private SavedSearchService $searches)
    {
    }

    public function index(Request $request): View|JsonResponse
    {
        $items = SavedSearch::with(['category', 'governorate'])
            ->where('user_id', $request->user()->id)->latest('id')->get();

        return $request->is('api/*')
            ? response()->json(['success' => true, 'data' => $items])
            : view('user.saved-searches', ['searches' => $items]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->searches->save($request->user(), $request->validate(SavedSearchService::rules()));
        $message = __('سننبهك عند نشر إعلان جديد يطابق هذا البحث.');

        return $request->is('api/*')
            ? response()->json(['success' => true, 'message' => $message], 201)
            : back()->with('success', $message);
    }

    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        SavedSearch::where('user_id', $request->user()->id)->findOrFail($id)->delete();

        return $request->is('api/*')
            ? response()->json(['success' => true])
            : back()->with('success', __('تم حذف التنبيه.'));
    }
}
