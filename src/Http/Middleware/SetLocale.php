<?php

declare(strict_types=1);

namespace Foodineers\Locale\Http\Middleware;

use Closure;
use Foodineers\Locale\LocaleCookie;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetLocale
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $lang = LocaleCookie::value($request, 'lang');

        /** @var list<string> $countries */
        $countries = config('locale.countries', []);
        $country = count($countries) === 1 ? $countries[0] : LocaleCookie::value($request, 'country');

        if ($lang !== '') {
            app()->setLocale(mb_strlen($country) === 2 ? $lang . '_' . mb_strtoupper($country) : $lang);
        }

        return $next($request);
    }
}
