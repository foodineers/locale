<?php

declare(strict_types=1);

namespace Foodineers\Locale\Http\Middleware;

use Closure;
use Foodineers\Locale\LocaleCookie;
use Foodineers\Locale\LocaleException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class GetLocaleFromUrl
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $segment = mb_strtolower($request->segment(1) ?? '');

        throw_unless(preg_match('/^([a-z]{2})(?:-([a-z]{2}))?$/', $segment, $m), LocaleException::class, 'URL must start with /xx or /xx-yy, got "/' . $segment . '".');

        $lang = $m[1];
        $country = $m[2] ?? '';

        /** @var list<string> $countries */
        $countries = config('locale.countries', []);
        $fixedCountry = count($countries) === 1;

        throw_if($fixedCountry && $country !== '', LocaleException::class, 'One country is configured; use /' . $lang . ' instead of /' . $segment . '.');

        $storedLang = LocaleCookie::value($request, 'lang');
        $storedCountry = LocaleCookie::value($request, 'country');
        $dropCountry = $country === '' && $storedCountry !== '' && ! $fixedCountry;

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

        if ($fixedCountry && $storedCountry !== $countries[0]) {
            $request->cookies->set('country', $countries[0]);
            $cookies['country'] = $countries[0];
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
