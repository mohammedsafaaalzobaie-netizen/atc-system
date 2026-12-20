<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the interface language the visitor chose (stored in the session).
 * Arabic is the default; English is the only other supported language.
 */
class SetLocale
{
    public const SUPPORTED = ['ar', 'en'];

    public const DEFAULT = 'ar';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale', self::DEFAULT);

        app()->setLocale(in_array($locale, self::SUPPORTED, true) ? $locale : self::DEFAULT);

        return $next($request);
    }
}
