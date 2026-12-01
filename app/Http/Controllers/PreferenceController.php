<?php

namespace App\Http\Controllers;

use App\Support\Prefs;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Language, theme, time zone, date and number format of the signed-in user (language also for guests). */
class PreferenceController extends Controller
{
    public function edit(Request $request)
    {
        $zones = \DateTimeZone::listIdentifiers();
        $common = array_values(array_intersect(config('preferences.common_timezones'), $zones));

        return view('preferences.edit', ['prefs' => Prefs::get($request->user()), 'common' => $common, 'zones' => array_values(array_diff($zones, $common)),
            'layout' => app(\App\Services\Platform\PlatformAccess::class)->isPlatformUser($request->user()) ? 'platform.layouts.app' : 'layouts.business']);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(array_keys(config('preferences.locales')))],
            'theme' => ['required', Rule::in(array_keys(config('preferences.themes')))],
            'timezone' => ['required', 'timezone:all'],
            'date_format' => ['required', Rule::in(array_keys(config('preferences.date_formats')))],
            'number_format' => ['required', Rule::in(array_keys(config('preferences.number_formats')))],
        ]);
        Prefs::save($request->user(), $data);
        $request->session()->put('locale', $data['locale']);
        app()->setLocale($data['locale']);

        return redirect()->route('preferences.edit')->with('success', __('Preferences saved.'));
    }

    /** Language switcher (top navigation, login page): saved for users, kept in the session for guests. */
    public function language(Request $request, string $locale)
    {
        abort_unless(array_key_exists($locale, config('preferences.locales')), 404);
        $request->session()->put('locale', $locale);
        if ($request->user()) {
            Prefs::save($request->user(), ['locale' => $locale]);
        }
        app()->setLocale($locale);

        return $request->expectsJson() ? response()->json(['locale' => $locale]) : back()->with('success', __('Language changed to :language.', ['language' => config('preferences.locales')[$locale]]));
    }

    /** Theme switcher (AJAX from the top navigation). */
    public function theme(Request $request)
    {
        $data = $request->validate(['theme' => ['required', Rule::in(array_keys(config('preferences.themes')))]]);
        if ($request->user()) {
            Prefs::save($request->user(), ['theme' => $data['theme']]);
        }

        return response()->json(['theme' => $data['theme']]);
    }
}
