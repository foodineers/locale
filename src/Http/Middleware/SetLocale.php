<?php

declare(strict_types=1);

namespace Foodineers\Locale\Http\Middleware;

use Closure;
use Foodineers\Locale\LocaleCookie;
use Foodineers\Locale\LocaleException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetLocale
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, string $lang = ''): Response
    {
        $forced = mb_strtolower($lang);
        $write = false;

        if ($forced !== '') {
            /** @var list<string> $languages */
            $languages = config('locale.languages', []);

            throw_unless(preg_match('/^[a-z]{2}$/', $forced) === 1 && ($languages === [] || in_array($forced, $languages, true)), LocaleException::class, '"' . $forced . '" is not an allowed language.');

            $write = LocaleCookie::value($request, 'lang') !== $forced;
            $request->cookies->set('lang', $forced);
        }

        $lang = LocaleCookie::value($request, 'lang');

        /** @var list<string> $countries */
        $countries = config('locale.countries', []);
        $country = count($countries) === 1 ? $countries[0] : LocaleCookie::value($request, 'country');

        if ($lang !== '') {
            app()->setLocale(mb_strlen($country) === 2 ? $lang . '_' . mb_strtoupper($country) : $lang);
        }

        $response = $next($request);

        if ($write && $response->isSuccessful()) {
            $response->headers->setCookie(LocaleCookie::make('lang', $forced));
        }

        return $response;
    }
}
