<?php

declare(strict_types=1);

use Foodineers\Global\Country;
use Foodineers\Global\Currency;
use Foodineers\Locale\LocaleManager;

function country(): ?Country
{
    return resolve(LocaleManager::class)->country();
}

function language(): string
{
    return resolve(LocaleManager::class)->language();
}

function lang(): string
{
    return resolve(LocaleManager::class)->lang();
}

function currency(): ?Currency
{
    return resolve(LocaleManager::class)->currency();
}

function locale(): string
{
    return resolve(LocaleManager::class)->locale();
}
