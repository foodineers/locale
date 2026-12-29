<?php

declare(strict_types=1);

namespace Foodineers\Locale;

use Illuminate\Http\Request;

final class LocaleResolver
{
    /** @return list<string> */
    public static function languages(): array
    {
        /** @var list<string> $languages */
        $languages = config('locale.languages', []);

        return array_map(mb_strtolower(...), $languages);
    }

    /** @return list<string> */
    public static function countries(): array
    {
        /** @var list<string> $countries */
        $countries = config('locale.countries', []);

        return array_map(mb_strtolower(...), $countries);
    }

    public static function language(Request $request): string
    {
        $languages = self::languages();

        if (count($languages) === 1) {
            return $languages[0];
        }

        $query = self::queryLocale($request)[0];

        if ($languages === []) {
            return preg_match('/^[a-z]{2}$/', $query) === 1 ? $query : explode('_', app()->getLocale())[0];
        }

        if (in_array($query, $languages, true)) {
            return $query;
        }

        $cookie = $request->cookie('lang');
        $code = is_string($cookie) ? mb_strtolower($cookie) : '';

        return in_array($code, $languages, true) ? $code : ($request->getPreferredLanguage($languages) ?? $languages[0]);
    }

    public static function country(Request $request): ?string
    {
        $countries = self::countries();

        if (count($countries) === 1) {
            return $countries[0];
        }

        if (count($countries) === 0) {
            return null;
        }

        foreach ([self::queryLocale($request)[1], $request->cookie('country'), $request->header('CF-IPCountry')] as $raw) {
            $code = is_string($raw) ? mb_strtolower($raw) : '';
            if (in_array($code, $countries, true)) {
                return $code;
            }
        }

        return null;
    }

    public static function currency(Request $request): ?string
    {
        /** @var list<string> $configured */
        $configured = config('locale.currencies', []);
        $currencies = [];

        foreach ($configured as $currency) {
            $currencies[] = mb_strtoupper($currency);
        }

        if (count($currencies) === 1) {
            return $currencies[0];
        }

        if ($currencies === []) {
            return null;
        }

        $cookie = $request->cookie('currency');
        $code = is_string($cookie) ? mb_strtoupper($cookie) : '';

        return in_array($code, $currencies, true) ? $code : $currencies[0];
    }

    /** Query `locale` is `de_DE`, same shape as `app()->getLocale()`. Route `{locale}` is not read. */
    /** @return array{0: string, 1: string} */
    private static function queryLocale(Request $request): array
    {
        $raw = $request->query('locale');

        if (! is_string($raw) || $raw === '') {
            return ['', ''];
        }

        $parts = explode('_', mb_strtolower($raw), 2);

        return [$parts[0], $parts[1] ?? ''];
    }
}
