<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Support\InfoPages;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InfoPageController extends Controller
{
    public function show(Request $request): View
    {
        // التطبيق يفتح الصفحة في المتصفح مع ?lang= ليراها المستخدم بلغته
        $lang = $request->query('lang');
        if (in_array($lang, SetLocale::SUPPORTED, true)) {
            $request->session()->put('locale', $lang);
            app()->setLocale($lang);
        }

        $key = $request->route()->defaults['page'];

        return view('pages.info', ['key' => $key, 'page' => InfoPages::localized($key)]);
    }
}
