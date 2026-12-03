<?php

declare(strict_types=1);

use Foodineers\Global\Country;
use Foodineers\Global\Currency;
use Foodineers\Locale\LocaleManager;

if (! function_exists('country')) {
    function country(): ?Country
    {
        return resolve(LocaleManager::class)->country();
    }
}

if (! function_exists('language')) {
    function language(): string
    {
        return resolve(LocaleManager::class)->language();
    }
}

if (! function_exists('lang')) {
    function lang(): string
    {
        return resolve(LocaleManager::class)->lang();
    }
}

if (! function_exists('currency')) {
    function currency(): ?Currency
    {
        return resolve(LocaleManager::class)->currency();
    }
}

if (! function_exists('locale')) {
    function locale(): string
    {
        return resolve(LocaleManager::class)->locale();
    }
}
