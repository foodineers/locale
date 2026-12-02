<?php

declare(strict_types=1);

namespace Foodineers\Locale\Http\Middleware;

use Closure;
use Foodineers\Locale\LocaleCookie;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class GetLocaleFromUrl
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $segment = mb_strtolower($request->segment(1) ?? '');

        if (! preg_match('/^([a-z]{2})(?:-([a-z]{2}))?$/', $segment, $m)) {
            return $next($request);
        }

        $lang = $m[1];
        $country = $m[2] ?? '';

        $storedLang = LocaleCookie::value($request, 'lang');
        $storedCountry = LocaleCookie::value($request, 'country');
        $dropCountry = $country === '' && $storedCountry !== '';

        /** @var array<string, string> $cookies */
        $cookies = [];

        if ($storedLang !== $lang || ($country !== '' && $storedCountry === '')) {
            $request->cookies->set('lang', $lang);
            $cookies['lang'] = $lang;
        }

        if ($country !== '' && ($storedLang === '' || $storedCountry !== $country)) {
            $request->cookies->set('country', $country);
            $cookies['country'] = $country;
        }

        if ($dropCountry) {
            $request->cookies->remove('country');
        }

        $response = $next($request);

        if (! $response->isSuccessful()) {
            return $response;
        }

        foreach ($cookies as $name => $value) {
            $response->headers->setCookie(LocaleCookie::make($name, $value));
        }

        if ($dropCountry && LocaleCookie::value($request, 'country') === '') {
            $response->headers->setCookie(LocaleCookie::forget('country'));
        }

        return $response;
    }
}
