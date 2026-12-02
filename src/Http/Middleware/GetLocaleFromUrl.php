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
        $segment = mb_strtolower(explode('/', $request->path())[0]);

        if (! preg_match('/^([a-z]{2})(?:-([a-z]{2}))?$/', $segment, $m)) {
            return $next($request);
        }

        $lang = $m[1];
        $country = $m[2] ?? '';

        $storedLang = LocaleCookie::value($request, 'lang');
        $storedCountry = LocaleCookie::value($request, 'country');
        $fillPair = $country !== '' && ($storedLang === '' || $storedCountry === '');
        $dropCountry = $country === '' && $storedCountry !== '';

        /** @var array<string, string> $cookies */
        $cookies = [];

        if ($fillPair || $storedLang !== $lang) {
            $cookies['lang'] = $lang;
        }

        if ($country !== '' && ($fillPair || $storedCountry !== $country)) {
            $cookies['country'] = $country;
        }

        foreach ($cookies as $name => $value) {
            $request->cookies->set($name, $value);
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
