<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** لغة واجهة الموقع: العربية افتراضياً، والإنجليزية باختيار الزائر. لوحة الإدارة عربية دائماً. */
class SetLocale
{
    public const SUPPORTED = ['ar', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        // تعمل مرتين: عامةً (قبل الجلسة، من الكوكي) ليشمل ذلك صفحات 404 والحظر، ثم ضمن مجموعة web من الجلسة.
        $locale = $request->hasSession()
            ? $request->session()->get('locale', $request->cookie('locale'))
            : $request->cookie('locale');

        if ($request->is('admin', 'admin/*', 'api/*') || !in_array($locale, self::SUPPORTED, true)) {
            $locale = 'ar';
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
