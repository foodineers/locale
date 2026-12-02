<?php

declare(strict_types=1);

namespace Foodineers\Locale\Http\Middleware;

use Closure;
use Foodineers\Locale\LocaleCookie;
use Foodineers\Locale\LocaleResolver;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetLocaleFromRequest
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var array<string, string> $cookies */
        $cookies = [];

        $segment = mb_strtolower(explode('/', $request->path())[0]);
        $parts = explode('-', $segment, 2);
        $storedLang = LocaleCookie::value($request, 'lang');
        $storedCountry = LocaleCookie::value($request, 'country');
        $lang = LocaleResolver::language($request);

        if ($storedLang !== $lang && (mb_strlen($parts[0]) !== 2 || $storedLang !== $parts[0])) {
            $request->cookies->set('lang', $lang);
            $cookies['lang'] = $lang;
        }

        /** @var list<string> $countries */
        $countries = config('locale.countries', []);
        $country = LocaleResolver::country($request);
        $urlCountry = $parts[1] ?? '';

        if (count($countries) > 1 && is_string($country) && $storedCountry !== $country && (mb_strlen($urlCountry) !== 2 || $storedCountry !== $urlCountry)) {
            $request->cookies->set('country', $country);
            $cookies['country'] = $country;
        }

        $response = $next($request);

        foreach ($cookies as $name => $value) {
            $response->headers->setCookie(LocaleCookie::make($name, $value));
        }

        return $response;
    }
}
