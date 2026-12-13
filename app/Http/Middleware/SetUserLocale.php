<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetUserLocale
{
    /** Apply the authenticated user's saved language to the current request. */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->preferences?->locale ?? config('app.locale', 'en');

        if (! in_array($locale, ['en', 'id'], true)) {
            $locale = 'en';
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
