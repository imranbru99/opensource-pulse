<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

final class EnforceLocale
{
    /** @var list<string> */
    private const array SUPPORTED = ['en'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $locale = $user !== null ? $user->locale : $request->session()->get('locale', 'en');

        if (! is_string($locale) || ! in_array($locale, self::SUPPORTED, true)) {
            $locale = 'en';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
