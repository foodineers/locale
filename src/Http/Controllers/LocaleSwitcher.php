<?php

declare(strict_types=1);

namespace Foodineers\Locale\Http\Controllers;

use Foodineers\Global\Country;
use Foodineers\Locale\LocaleCookie;
use Foodineers\Locale\LocaleResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class LocaleSwitcher
{
    public function __invoke(Request $request): RedirectResponse
    {
        $countries = LocaleResolver::countries();

        $request->merge(array_map(fn (mixed $v): mixed => is_string($v) ? mb_strtolower($v) : $v, $request->only('lang', 'country')));

        /** @var array{lang?: string, country?: string|null} $data */
        $data = $request->validate([
            'lang' => ['sometimes', 'required', ...self::rule('languages')],
            // one configured country is always used, so the field is not validated or read
            ...(count($countries) === 1 ? [] : ['country' => ['sometimes', 'nullable', ...self::rule('countries')]]),
        ]);

        $redirect = redirect()->to(self::previousOnSameHost($request));

        if (isset($data['lang'])) {
            $redirect->withCookie(LocaleCookie::make('lang', $data['lang']));
        }

        if (array_key_exists('country', $data)) {
            $redirect->withCookie($data['country'] === null || $data['country'] === ''
                ? LocaleCookie::forget('country')
                : LocaleCookie::make('country', $data['country']));
        }

        return $redirect;
    }

    private static function previousOnSameHost(Request $request): string
    {
        $previous = url()->previous();
        $root = $request->getSchemeAndHttpHost();

        if ($previous === $root || str_starts_with($previous, $root . '/') || str_starts_with($previous, $root . '?')) {
            return $previous;
        }

        return '/';
    }

    /** @return list<mixed> empty languages accept any two-letter code; empty countries accept every country */
    private static function rule(string $key): array
    {
        $list = $key === 'languages'
            ? LocaleResolver::languages()
            : LocaleResolver::countries();

        if ($list !== []) {
            return [Rule::in($list)];
        }

        return $key === 'countries'
            ? [Rule::in(array_map(strtolower(...), Country::all()->keys()->all()))]
            : ['regex:/^[a-z]{2}$/'];
    }
}
