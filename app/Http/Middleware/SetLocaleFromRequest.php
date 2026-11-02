<?php

namespace App\Http\Middleware;

use App\Enums\Language;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uses the app's `Accept-Language` (en / bn / hi) for validation messages.
 */
class SetLocaleFromRequest
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $language = Language::tryFrom(substr((string) $request->header('Accept-Language'), 0, 2));
        if ($language !== null) {
            app()->setLocale($language->value);
        }

        return $next($request);
    }
}
