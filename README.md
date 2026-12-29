# Locale

Laravel package for multicountry, multilanguage sites. URLs look like `/en-it/about` or `/en/about`. `locale.url` reads that prefix, `locale` sets the app locale, and `locale.request` fills cookies on unprefixed paths such as `/start` from `?locale=de_DE`, then the cookie, then Cloudflare and the browser. `LocaleRedirector` sends other unprefixed requests to a prefix.

## Installation

```bash
composer require foodineers/locale
php artisan vendor:publish --tag=locale-config
```

## Usage

`config/locale.php`:

```php
return [
    'countries' => ['it'], // ISO 3166-1 alpha-2. One entry is the default country: left out of the URL (`/en`, locale `en_IT`). `/en-it` throws. The `country` cookie is always `it`.
    'languages' => ['en', 'it'],
];
```

Register prefixed routes before the redirector. The redirector appends `/{lang}` or `/{lang}-{country}` to the current path, so it must not match an already-prefixed URL.

```php
use Foodineers\Locale\Http\Controllers\LocaleRedirector;
use Illuminate\Support\Facades\Route;

Route::middleware(['locale.url', 'locale'])
    ->prefix('{locale}')
    ->where(['locale' => '[a-z]{2}(-[a-z]{2})?'])
    ->group(function () {
        Route::get('/about', AboutController::class);
    });

Route::middleware(['locale.request', 'locale'])->group(function () {
    Route::get('/start', StartController::class);
});

Route::get('/{path?}', LocaleRedirector::class)
    ->where('path', '^(?![a-z]{2}(-[a-z]{2})?(/|$)).*');
```

`locale` is `SetLocale`. It sets `de` or `de_CH` from the `lang` and `country` cookies.

One country can keep its main language unprefixed. Other languages stay on `locale.url`. Leave the main language out of the prefix pattern, and do not register `LocaleRedirector` for those paths. `locale:it` forces Italian and writes the `lang` cookie. One configured country, or a `country` cookie, is appended (`it_IT`, `it_DE`). Otherwise the locale is `it`. Do not add `locale.url` or `locale.request` on that group.

```php
Route::middleware(['locale.url', 'locale'])
    ->prefix('{locale}')
    ->where(['locale' => 'en|de'])
    ->group(function () {
        Route::get('/about', AboutController::class);
    });

Route::middleware('locale:it')->group(function () {
    Route::get('/about', AboutController::class);
});
```

```php
country();  // Foodineers\Global\Country|null
language(); lang(); // Foodineers\Global\Language|null, language of the current locale (de_CH → de)
currency(); // Foodineers\Global\Currency|null
locale();   // app locale, e.g. "de_CH"
```

`config locale.currencies` is ISO 4217. Empty means no currency. One entry is always used. Several use the `currency` cookie, then the first entry. Currency is not taken from the country.

## Agent skill

Apps that sync skills with [`llm/skills`](https://github.com/roxblnfk/skills) get `foodineers-locale`. The instructions live in [`resources/skills/foodineers-locale/SKILL.md`](resources/skills/foodineers-locale/SKILL.md).

## Testing

```bash
composer test
```

## Changelog

See [CHANGELOG](CHANGELOG.md).

## Audits

This package was reviewed with the skills below.

| Skill | Version | Timestamp |
| --- | --- | --- |
| ponytail-audit | 5.4.0 | 2026-12-29 16:35 UTC+1 |
| security-audit | 2.13.2 | 2026-12-29 16:34 UTC+1 |
