<?php

namespace App\Http\Middleware;

use App\Support\Prefs;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the interface language for the request: the user's saved language,
 * otherwise the session (guests), otherwise Swahili. `?lang=` switches for
 * guests on public pages. Shares the preferences with every view.
 */
class ApplyUserPreferences
{
    public function handle(Request $request, Closure $next): Response
    {
        Prefs::reset();
        $lang = $request->query('lang');
        if (is_string($lang) && array_key_exists($lang, config('preferences.locales')) && ! $request->user() && $request->hasSession()) {
            $request->session()->put('locale', $lang);
        }
        $prefs = Prefs::get($request->user());
        app()->setLocale($prefs['locale']);
        \Carbon\Carbon::setLocale($prefs['locale']);
        \App\Support\TranslatedConfig::apply();
        view()->share('m24Prefs', $prefs);

        return $next($request);
    }
}
