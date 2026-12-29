<?php

declare(strict_types=1);

namespace Foodineers\Locale;

use Foodineers\Global\Country;
use Foodineers\Global\Currency;
use Foodineers\Global\Language;

final class LocaleManager
{
    public function country(): ?Country
    {
        /** @var list<string> $countries */
        $countries = config('locale.countries', []);
        $cookie = LocaleCookie::value(request(), 'country');
        $code = count($countries) !== 1 && in_array($cookie, $countries, true)
            ? $cookie
            : LocaleResolver::country(request());

        return $code === null ? null : Country::find($code);
    }

    public function language(): ?Language
    {
        return $this->lang();
    }

    public function lang(): ?Language
    {
        return Language::find(explode('_', app()->getLocale())[0]);
    }

    public function currency(): ?Currency
    {
        $code = LocaleResolver::currency(request());

        return $code === null ? null : Currency::find($code);
    }

    public function locale(): string
    {
        return app()->getLocale();
    }
}
