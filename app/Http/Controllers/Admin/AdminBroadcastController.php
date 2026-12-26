<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminBroadcast;
use App\Models\InAppNotification;
use App\Services\PushService;
use App\Models\User;
use App\Services\AuthMailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AdminBroadcastController extends Controller
{
    protected AuthMailService $authMailService;

    public function __construct(AuthMailService $authMailService)
    {
        $this->authMailService = $authMailService;
    }

    public function index(): View
    {
        $broadcasts = AdminBroadcast::with('admin')->latest()->paginate(15);

        $audienceCounts = [
            'all' => User::count(),
            'sellers' => User::where('role', 'seller')->count(),
            'buyers' => User::where('role', 'user')->count(),
            'verified' => User::whereNotNull('badge_verified_at')->count(),
        ];

        return view('admin.broadcasts.index', compact('broadcasts', 'audienceCounts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|min:3|max:190',
            'message' => 'required|string|min:5|max:3000',
            'target_audience' => 'required|in:all,sellers,buyers,verified',
            'action_url' => 'nullable|string|max:500',
            'send_app' => 'nullable|boolean',
            'send_email' => 'nullable|boolean',
        ], [
            'title.required' => 'يرجى كتابة عنوان الإشعار',
            'message.required' => 'يرجى كتابة نص الرسالة',
        ]);

        $sendApp = $request->boolean('send_app', true);
        $sendEmail = $request->boolean('send_email', false);

        if (!$sendApp && !$sendEmail) {
            return back()->with('error', 'يرجى اختيار قناة إرسال واحدة على الأقل (التطبيق أو البريد الإلكتروني).')->withInput();
        }

        $query = User::query();
        if ($validated['target_audience'] === 'sellers') {
            $query->where('role', 'seller');
        } elseif ($validated['target_audience'] === 'buyers') {
            $query->where('role', 'user');
        } elseif ($validated['target_audience'] === 'verified') {
            $query->whereNotNull('badge_verified_at');
        }

        $recipientsCount = 0;
        $emailsSent = 0;

        $broadcast = AdminBroadcast::create([
            'admin_id' => Auth::id(),
            'title' => strip_tags($validated['title']),
            'message' => strip_tags($validated['message']),
            'target_audience' => $validated['target_audience'],
            'send_app' => $sendApp,
            'send_email' => $sendEmail,
            'action_url' => $validated['action_url'] ?? '/',
            'recipients_count' => 0,
            'emails_sent' => 0,
        ]);

        $query->orderBy('id')->chunk(200, function ($users) use ($broadcast, $sendApp, $sendEmail, &$recipientsCount, &$emailsSent) {
            $now = now();
            $notificationsBatch = [];

            foreach ($users as $user) {
                $recipientsCount++;

                if ($sendApp) {
                    $notificationsBatch[] = [
                        'user_id' => $user->id,
                        'title' => $broadcast->title,
                        'message' => $broadcast->message,
                        'type' => 'admin_broadcast',
                        'action_url' => $broadcast->action_url ?: '/',
                        'data' => json_encode(['broadcast_id' => $broadcast->id]),
                        'is_read' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($sendEmail && !empty($user->email)) {
                    $sent = $this->authMailService->sendBroadcastEmail(
                        $user,
                        $broadcast->title,
                        $broadcast->message,
                        $broadcast->action_url
                    );
                    if ($sent) {
                        $emailsSent++;
                    }
                }
            }

            if (!empty($notificationsBatch)) {
                InAppNotification::insert($notificationsBatch);
            }
        });

        $broadcast->update([
            'recipients_count' => $recipientsCount,
            'emails_sent' => $emailsSent,
        ]);

        Cache::forget('api_public_broadcasts_v1');

        if ($sendApp) {
            defer(fn () => app(PushService::class)->sendBroadcast($broadcast));
        }

        return back()->with(
            'success',
            "تم إرسال الإشعار بنجاح إلى {$recipientsCount} مستخدم" . ($sendEmail ? " (تم إرسال {$emailsSent} رسالة بريد إلكتروني عبر info@ahmadinsights.online)." : '.')
        );
    }

    public function destroy(int $id): RedirectResponse
    {
        AdminBroadcast::findOrFail($id)->delete();
        Cache::forget('api_public_broadcasts_v1');

        return back()->with('success', 'تم حذف الإشعار الجماعي بنجاح.');
    }
}
