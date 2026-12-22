<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Menentukan bahasa aktif dari route group (id/en) dan menyimpannya ke session & cookie.
     */
    public function handle(
        Request $request,
        Closure $next,
        string $locale = 'id'
    ): Response {
        if (! in_array($locale, ['id', 'en'], true)) {
            $locale = 'id';
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        if ($request->hasSession()) {
            $request->session()->put('locale', $locale);
        }

        Cookie::queue('djava_locale', $locale, 60 * 24 * 30);

        return $next($request);
    }
}
