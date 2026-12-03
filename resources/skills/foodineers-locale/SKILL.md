---
name: foodineers-locale
description: >-
  Wires foodineers/locale for /{lang} and /{lang}-{country} URLs: config
  locale.countries and locale.languages, the locale middleware, and
  LocaleRedirector. Use when adding or changing country or language prefixes,
  lang or country cookies, SetLocale, GetLocaleFromUrl, SetLocaleFromRequest, LocaleRedirector, LocaleManager, CF-IPCountry,
  Accept-Language, or config/locale.php in an app that requires foodineers/locale.
---

# foodineers/locale

Prefix is `{lang}` or `{lang}-{country}`, one hyphen, lowercase. `en-it` is English for Italy. `zh-hans` is not a valid prefix.

There is no `Foodineers\Locale` class and no migrations. Publish only `locale-config`. `<x-locale::country-select>` is the country combobox (`name`, `value`).

## Wire-up

1. Set `config/locale.php`. `countries` is ISO 3166-1 alpha-2. One country is always used. `languages` is the allow-list; the first entry is the fallback.
2. Put `locale.url`, `locale.request`, and `locale` on routes whose first segment is that prefix, in that order. The aliases are already registered.
3. Point unprefixed routes at `Foodineers\Locale\Http\Controllers\LocaleRedirector`. Register those routes after the prefixed ones.

```php
use Foodineers\Locale\Http\Controllers\LocaleRedirector;
use Illuminate\Support\Facades\Route;

Route::middleware(['locale.url', 'locale.request', 'locale'])
    ->prefix('{locale}')
    ->where(['locale' => '[a-z]{2}(-[a-z]{2})?'])
    ->group(function () {
        Route::get('/about', AboutController::class);
    });

Route::get('/{path?}', LocaleRedirector::class)
    ->where('path', '^(?![a-z]{2}(-[a-z]{2})?(/|$)).*');
```

The `where` keeps `/en-it/about` off the redirector. Without it the redirector nests the prefix (`/en-it/en-it/about`). Do not put `locale` middleware on the redirector route.

`/` redirects to `/{prefix}//`. Browsers collapse that to `/{prefix}/`. The query string is kept, in the original order.

## Resolution

Prefixed routes run three middlewares, in order. Do not put them on the redirector route.

| Middleware | Alias |
| --- | --- |
| `GetLocaleFromUrl` | `locale.url` |
| `SetLocaleFromRequest` | `locale.request` |
| `SetLocale` | `locale` |

`GetLocaleFromUrl` reads `{lang}` or `{lang}-{country}` and does not check the configured lists. Any other first segment throws `LocaleException`. With exactly one configured country, a `{lang}-{country}` prefix throws `LocaleException` and does not redirect. Otherwise it updates the request cookies from the prefix. On a successful response it writes each cookie that changed. A `{lang}-{country}` prefix writes both cookies when either was missing. A prefix with no country updates `lang` and, unless one country is configured, clears a stored `country`, so a language-only URL does not keep the previous country. A failed response writes nothing.

`SetLocaleFromRequest` uses the same choice as `LocaleRedirector`. It writes a cookie only when that choice differs from the cookie already on the request, and it does not replace a cookie that already matches the URL prefix. It writes `country` whenever one was chosen, so a single configured country is always stored. That is what fills a missing cookie from `CF-IPCountry` or `Accept-Language`.

`SetLocale` reads the `lang` and `country` cookies and calls `app()->setLocale()`. It does not read config or the URL. Other middleware writes the cookies. A two-letter `country` cookie is appended as `_{COUNTRY}` (`de` and `ch` become `de_CH`, so `/de` on a `['ch']` site is `de_CH`). No country cookie means the language only. A missing `lang` cookie leaves the app locale unchanged.

`LocaleRedirector` picks the target. It does not set the app locale.

| | Country | Language |
| --- | --- | --- |
| One configured | Omit it from the prefix (`/de`, not `/de-ch`). Cookie and `CF-IPCountry` are ignored. | That one. Cookie and `Accept-Language` are ignored. |
| Several | Cookie `country` if allowed, else `CF-IPCountry` if allowed, else omit it from the prefix. | Cookie `lang` if allowed, else `Accept-Language` via `getPreferredLanguage()`, else the first configured language. |
| None | Omit it. | `app()->getLocale()` with the region stripped (`de_CH` → `de`). |

The redirector always queues a one-year `lang` cookie. It queues `country` whenever one was chosen, including a single configured country that is left out of the prefix.

Cookies `lang` and `country` last one year and copy `session.path`, `session.domain`, `session.secure`, `session.http_only`, `session.same_site`, and `session.partitioned`. Read them with `$request->cookie()`, not `$_COOKIE`.

<<<<<<< HEAD
`LocaleManager` (`country()`, `language()`, `lang()`, `currency()`, `locale()`) reads the same cookies and config. Country, language, currency, and locale are resolved separately.

`country()` returns `Foodineers\Global\Country` or null. `language()` and `lang()` return the language code; global-data has no Language type. `currency()` returns `Foodineers\Global\Currency` or null: the `currency` cookie when it is in `locale.currencies`, otherwise the first configured currency, otherwise null. A country's tender currency is not used. `locale()` returns `app()->getLocale()`. Helpers of the same names call the manager. No authenticated-user override.
=======
`country()` returns that cookie as two lowercase letters, or null when it is missing or not two letters.

`@countryFlag` compiles to `@svg('flag-country-'.country(), ...)`. Further arguments are passed through, so `@countryFlag('w-6 h-6')` sets the class on the `outhebox/blade-flags` icon.
>>>>>>> 4298db832e5052f795ab36bb3d04565b9a1af601
