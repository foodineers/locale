---
name: foodineers-locale
description: >-
  Wires foodineers/locale for /{lang} and /{lang}-{country} URLs: config
  locale.countries and locale.languages, the locale middleware, and
  LocaleRedirector. Use when adding or changing country or language prefixes,
  lang or country cookies, SetLocale, SetLocaleFromUrl, SetLocaleFromRequest, LocaleRedirector, LocaleManager, CF-IPCountry,
  Accept-Language, or config/locale.php in an app that requires foodineers/locale.
---

# foodineers/locale

Prefix is `{lang}` or `{lang}-{country}`, one hyphen, lowercase. `en-it` is English for Italy. `zh-hans` is not a valid prefix.

There is no `Foodineers\Locale` class and no migrations. Publish only `locale-config`. `<x-locale::country-select>` is the country select (`name`, `value`). A click opens the list, typing filters it, arrows move through the matches, and Enter or a click sets the country and closes the list. The hidden field is a lowercase country code. The list is `locale.countries`; an empty list shows every country.

## Wire-up

1. Set `config/locale.php`. `countries` is ISO 3166-1 alpha-2. One country is always used. `languages` is the allow-list; the first entry is the fallback.
2. Put `locale.url` and `locale` on routes whose first segment is that prefix, in that order. The aliases are already registered. Do not put `locale.request` on those routes.
3. Point unprefixed routes at `Foodineers\Locale\Http\Controllers\LocaleRedirector`. Register those routes after the prefixed ones.
4. Paths that stay unprefixed, such as `/start` or `/open`, use `locale.request` and `locale`. `locale.request` does not read the URL.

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
    Route::get('/open', OpenController::class);
});

Route::get('/{path?}', LocaleRedirector::class)
    ->where('path', '^(?![a-z]{2}(-[a-z]{2})?(/|$)).*');
```

The `where` keeps `/en-it/about` off the redirector. Without it the redirector nests the prefix (`/en-it/en-it/about`). Do not put `locale` middleware on the redirector route.

`/` redirects to `/{prefix}//`. Browsers collapse that to `/{prefix}/`. The query string is kept, in the original order.

## Main language without a prefix

One country, one language with no prefix (`/about` is Italian), other languages on `/{lang}` (`/en/about`). Do not register `LocaleRedirector` for those paths. Leave the main language out of the prefix pattern. Put only `locale:it` on the unprefixed routes. `it` must be in `locale.languages`, or any two-letter code when that list is empty. Do not add `locale.url` or `locale.request` there. `locale.request` would queue a second `lang` cookie.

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

## Switching on unprefixed routes

Routes with no prefix (`locale.request` and `locale`, not `locale.url`) use this order: query `locale` (`de_DE`), then the cookies, then `CF-IPCountry` and `Accept-Language`. To let the user change them, the package registers `POST /_locale` (route name `locale.switch`, `web` middleware, so CSRF applies). Do not register it again and do not put it under the `{locale}` group.

Fields, both optional. It lowercases them, writes the cookies, and redirects to the previous URL only when that URL is on the same host; otherwise it redirects to `/`:

- `lang`: must be in `locale.languages`. Absent leaves the language alone. Empty is a 422.
- `country`: must be in `locale.countries`. Absent leaves the country alone. Empty forgets the cookie. Ignored when one country is configured. An empty `locale.countries` accepts every country.

An empty `locale.languages` accepts any two-letter code. Invalid input is a 422 and writes nothing.

On a prefixed page (`/en-it/about`) this has no effect: `SetLocaleFromUrl` rewrites the cookies from the prefix. Use prefix links there.

## Resolution

Prefixed routes run two middlewares, in order. Do not put them on the redirector route. Do not put `locale.request` on a prefixed route.

| Middleware | Alias |
| --- | --- |
| `SetLocaleFromUrl` | `locale.url` |
| `SetLocale` | `locale` |

Unprefixed paths such as `/start` run `locale.request` then `locale`.

`SetLocaleFromUrl` reads `{lang}` or `{lang}-{country}` and does not check the configured lists. Any other first segment throws `LocaleException`. With exactly one configured country, a `{lang}-{country}` prefix throws `LocaleException` and does not redirect. Otherwise it updates the request cookies from the prefix. On a successful response it writes each cookie that changed. A `{lang}-{country}` prefix writes both cookies when either was missing. A prefix with no country updates `lang` and, unless one country is configured, clears a stored `country`, so a language-only URL does not keep the previous country. One configured country is always written to the `country` cookie. A failed response writes nothing.

`SetLocaleFromRequest` uses the same choice as `LocaleRedirector`. It does not read the URL. It reads `$request->query('locale')` first (`de_DE`, same shape as `app()->getLocale()`), then the cookies, then `CF-IPCountry` and `Accept-Language`. It writes a cookie only when that choice differs from the cookie already on the request. It writes `country` whenever one was chosen, so a single configured country is always stored. A successful response writes each cookie that changed. A failed response writes nothing.

`SetLocale` reads the `lang` cookie and calls `app()->setLocale()` only when that cookie is two letters `a-z`. An argument (`locale:it`) forces that language first. The code must be in `locale.languages`, or any two-letter code when that list is empty, otherwise `LocaleException`. It sets the request `lang` cookie, then resolves as usual. A successful response writes `lang` when it changed. A failed response writes nothing. With exactly one configured country it appends that country and ignores the `country` cookie. Otherwise it appends a `country` cookie only when that cookie is two letters `a-z`, and does not read config. It does not read the URL. Other middleware writes the cookies. The country is appended as `_{COUNTRY}` (`de` and `ch` become `de_CH`). No country means the language only. A missing or invalid `lang` cookie leaves the app locale unchanged.

`LocaleRedirector` picks the target. It does not set the app locale.

| | Country | Language |
| --- | --- | --- |
| One configured | Omit it from the prefix (`/de`, not `/de-ch`). Query, cookie, and `CF-IPCountry` are ignored. | That one. Query, cookie, and `Accept-Language` are ignored. |
| Several | Query `locale` country if allowed (`de_DE` → `de`), else cookie `country` if allowed, else `CF-IPCountry` if allowed, else omit it from the prefix. | Query `locale` language if allowed (`de_DE` → `de`), else cookie `lang` if allowed, else `Accept-Language` via `getPreferredLanguage()`, else the first configured language. |
| None | Omit it. | Query `locale` language when it is two letters, else `app()->getLocale()` with the region stripped (`de_CH` → `de`). |

The redirector always queues a one-year `lang` cookie. It queues `country` whenever one was chosen, including a single configured country that is left out of the prefix.

Cookies `lang` and `country` last one year and copy `session.path`, `session.domain`, `session.secure`, `session.http_only`, `session.same_site`, and `session.partitioned`. Read them with `$request->cookie()`, not `$_COOKIE`.

`LocaleManager` (`country()`, `language()`, `lang()`, `currency()`, `locale()`). Country reads an allowed `country` cookie first, then the same choice as the redirector. An empty `locale.countries` allows every country, so a two-letter `country` cookie is used. Currency reads the same cookies and config. `language()` and `lang()` are the language subtag of the current app locale, which `SetLocale` wrote from the `lang` cookie.

`country()` returns `Foodineers\Global\Country` or null. `language()` and `lang()` return `Foodineers\Global\Language` or null (`de_CH` is `de`). `currency()` returns `Foodineers\Global\Currency` or null: the `currency` cookie when it is in `locale.currencies`, otherwise the first configured currency, otherwise null. A country's tender currency is not used. `locale()` returns `app()->getLocale()`. Helpers of the same names call the manager. No authenticated-user override.

`@countryFlag` renders `svg('flag-country-'.strtolower(country()->code), ...)`. Further arguments are passed through, so `@countryFlag('w-6 h-6')` sets the class on the `outhebox/blade-flags` icon. No country renders a slate rectangle (`fill="slategray"`, same 36×26 viewBox) with that class.
