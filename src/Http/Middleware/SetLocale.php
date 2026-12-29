<?php

declare(strict_types=1);

namespace Foodineers\Locale\Http\Middleware;

use Closure;
use Foodineers\Locale\LocaleCookie;
use Foodineers\Locale\LocaleException;
use Foodineers\Locale\LocaleResolver;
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
            $languages = LocaleResolver::languages();

            throw_unless(preg_match('/^[a-z]{2}$/', $forced) === 1 && ($languages === [] || in_array($forced, $languages, true)), LocaleException::class, '"' . $forced . '" is not an allowed language.');

            $write = LocaleCookie::value($request, 'lang') !== $forced;
            $request->cookies->set('lang', $forced);
        }

        $lang = LocaleCookie::value($request, 'lang');

        $countries = LocaleResolver::countries();
        $country = count($countries) === 1 ? $countries[0] : LocaleCookie::value($request, 'country');

        if (preg_match('/^[a-z]{2}$/', $lang) === 1) {
            app()->setLocale(preg_match('/^[a-z]{2}$/', $country) === 1 ? $lang . '_' . mb_strtoupper($country) : $lang);
        }

        $response = $next($request);

        if ($write && $response->isSuccessful()) {
            $response->headers->setCookie(LocaleCookie::make('lang', $forced));
        }

        return $response;
    }
}
