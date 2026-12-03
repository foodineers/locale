<?php

declare(strict_types=1);

namespace Foodineers\Locale;

use Foodineers\Global\Country;
use Foodineers\Global\Currency;

final class LocaleManager
{
    public function country(): ?Country
    {
        $code = LocaleResolver::country(request());

        return $code === null ? null : Country::find($code);
    }

    public function language(): string
    {
        return $this->lang();
    }

    public function lang(): string
    {
        return LocaleResolver::lang(request());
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
