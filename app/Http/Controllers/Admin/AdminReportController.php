<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminReportController extends Controller
{
    public function index(): View
    {
        $reports = ContentReport::with(['reporter', 'reportedUser', 'listing', 'comment'])
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(20);

        return view('admin.reports.index', compact('reports'));
    }

    // إغلاق البلاغ، مع حذف المحتوى المخالف إن طُلب
    public function resolve(Request $request, int $id): RedirectResponse
    {
        $request->validate(['action' => 'required|in:dismiss,remove']);
        $report = ContentReport::findOrFail($id);

        if ($request->action === 'remove') {
            if ($report->comment) {
                $report->comment->delete();
            } elseif ($report->listing) {
                $report->listing->update(['status' => 'rejected']);
            }
        }

        $report->update(['status' => $request->action === 'remove' ? 'resolved' : 'dismissed']);

        return back()->with('success', 'تمت معالجة البلاغ.');
    }
}
