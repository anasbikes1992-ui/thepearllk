<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->header('Accept-Language');
        
        if (!$locale) {
            $locale = $request->user()?->preferred_language ?? 'en';
        }

        // Validate against supported languages
        $supportedLocales = config('business.supported_languages', ['en']);
        if (!in_array($locale, $supportedLocales)) {
            $locale = 'en';
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
