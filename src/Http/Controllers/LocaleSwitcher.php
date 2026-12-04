<?php

declare(strict_types=1);

namespace Foodineers\Locale\Http\Controllers;

use Foodineers\Locale\LocaleCookie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class LocaleSwitcher
{
    public function __invoke(Request $request): RedirectResponse
    {
        /** @var list<string> $countries */
        $countries = config('locale.countries', []);

        $request->merge(array_map(fn (mixed $v): mixed => is_string($v) ? mb_strtolower($v) : $v, $request->only('lang', 'country')));

        /** @var array{lang?: string, country?: string|null} $data */
        $data = $request->validate([
            'lang' => ['sometimes', 'required', ...self::rule('languages')],
            // one configured country is always used, so the field is not validated or read
            ...(count($countries) === 1 ? [] : ['country' => ['sometimes', 'nullable', ...self::rule('countries')]]),
        ]);

        $redirect = back();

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

    /** @return list<mixed> empty config list accepts any two-letter code */
    private static function rule(string $key): array
    {
        /** @var list<string> $list */
        $list = config('locale.' . $key, []);

        return $list === [] ? ['regex:/^[a-z]{2}$/'] : [Rule::in($list)];
    }
}
