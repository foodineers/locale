<?php

declare(strict_types=1);

use Foodineers\Locale\LocaleException;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['locale.url', 'locale'])->get('/{prefix}/page', fn () => app()->getLocale());
});

it('sets locale from allowed cookies or the url prefix', function (array $config, string $appLocale, string $url, int $status, string $locale, array $requestCookies, array $responseCookies) {
    config($config);
    app()->setLocale($appLocale);

    $response = $this->withUnencryptedCookies($requestCookies)->get($url);

    $response->assertStatus($status);

    if ($status === 200) {
        $response->assertContent($locale);
    }

    foreach (['lang', 'country'] as $name) {
        if (array_key_exists($name, $responseCookies)) {
            $response->assertPlainCookie($name, $responseCookies[$name]);
        } else {
            $response->assertCookieMissing($name);
        }
    }
})->with([
    'url sets cookies and locale' => [
        ['locale.countries' => ['ch', 'it'], 'locale.languages' => ['fr', 'en']],
        'en',
        '/fr-ch/page',
        200,
        'fr_CH',
        [],
        ['lang' => 'fr', 'country' => 'ch'],
    ],
    'country outside config is stored' => [
        ['locale.countries' => ['it', 'de'], 'locale.languages' => ['fr']],
        'en',
        '/fr-ch/page',
        200,
        'fr_CH',
        [],
        ['lang' => 'fr', 'country' => 'ch'],
    ],
    'url lang outside config is stored' => [
        ['locale.countries' => ['ch', 'it'], 'locale.languages' => ['en', 'it']],
        'it',
        '/fr-ch/page',
        200,
        'fr_CH',
        [],
        ['lang' => 'fr', 'country' => 'ch'],
    ],
    'lang cookie wins when no languages are configured' => [
        ['locale.countries' => ['ch', 'it'], 'locale.languages' => []],
        'de_CH',
        '/fr-ch/page',
        200,
        'fr_CH',
        [],
        ['lang' => 'fr', 'country' => 'ch'],
    ],
    'url lang beats allowed cookie' => [
        ['locale.countries' => ['ch', 'it'], 'locale.languages' => ['fr', 'it']],
        'en',
        '/fr-ch/page',
        200,
        'fr_CH',
        ['lang' => 'it', 'country' => 'it'],
        ['lang' => 'fr', 'country' => 'ch'],
    ],
    'invalid cookies take url' => [
        ['locale.countries' => ['ch', 'de'], 'locale.languages' => ['fr']],
        'en',
        '/fr-ch/page',
        200,
        'fr_CH',
        ['lang' => 'de', 'country' => 'it'],
        ['lang' => 'fr', 'country' => 'ch'],
    ],
    'lang only url' => [
        ['locale.countries' => [], 'locale.languages' => ['fr']],
        'en',
        '/fr/page',
        200,
        'fr',
        [],
        ['lang' => 'fr'],
    ],
    'missing country is kept' => [
        ['locale.countries' => ['ch', 'it'], 'locale.languages' => ['fr']],
        'en',
        '/fr/page',
        200,
        'fr',
        [],
        ['lang' => 'fr'],
    ],
    'uppercase url' => [
        ['locale.countries' => ['ch', 'de'], 'locale.languages' => ['fr']],
        'en',
        '/FR-CH/page',
        200,
        'fr_CH',
        [],
        ['lang' => 'fr', 'country' => 'ch'],
    ],
    'only lang stored is completed from the url' => [
        ['locale.countries' => ['ch', 'it'], 'locale.languages' => ['en', 'it']],
        'en',
        '/fr-ch/page',
        200,
        'fr_CH',
        ['lang' => 'it'],
        ['lang' => 'fr', 'country' => 'ch'],
    ],
    'lang-only url uses the single configured country' => [
        ['locale.countries' => ['ch'], 'locale.languages' => ['de', 'it']],
        'en',
        '/de/page',
        200,
        'de_CH',
        [],
        ['lang' => 'de', 'country' => 'ch'],
    ],
    'other lang-only url uses the single configured country' => [
        ['locale.countries' => ['ch'], 'locale.languages' => ['de', 'it']],
        'en',
        '/it/page',
        200,
        'it_CH',
        [],
        ['lang' => 'it', 'country' => 'ch'],
    ],
    'single country replaces a stale country cookie' => [
        ['locale.countries' => ['ch'], 'locale.languages' => ['de', 'it']],
        'en',
        '/de/page',
        200,
        'de_CH',
        ['lang' => 'de', 'country' => 'fr'],
        ['country' => 'ch'],
    ],
]);

it('throws when a country prefix is used and one country is configured', function (string $url) {
    config(['locale.countries' => ['ch'], 'locale.languages' => ['de', 'fr']]);

    $this->withoutExceptionHandling()->get($url);
})->with([
    '/de-ch/page?b=2&a=1',
    '/FR-FR/page',
])->throws(LocaleException::class);

it('exposes the single configured country through country()', function () {
    Route::middleware(['locale.url', 'locale'])
        ->get('/{prefix}/where', fn (): string => app()->getLocale() . '-' . (country()?->code ?? ''));

    config(['locale.countries' => ['ch'], 'locale.languages' => ['de', 'it']]);

    $this->get('/it/where')->assertOk()->assertContent('it_CH-CH');
});

it('copies session cookie settings onto locale cookies', function () {
    config([
        'locale.countries' => ['ch', 'it'],
        'locale.languages' => ['fr'],
        'session.path' => '/app',
        'session.domain' => '.example.test',
        'session.secure' => true,
        'session.http_only' => false,
        'session.same_site' => 'strict',
        'session.partitioned' => true,
    ]);

    $response = $this->get('/fr-ch/page');

    foreach (['lang', 'country'] as $name) {
        $cookie = $response->getCookie($name, false);

        expect($cookie)->not->toBeNull()
            ->and($cookie?->getPath())->toBe('/app')
            ->and($cookie?->getDomain())->toBe('.example.test')
            ->and($cookie?->isSecure())->toBeTrue()
            ->and($cookie?->isHttpOnly())->toBeFalse()
            ->and($cookie?->getSameSite())->toBe('strict')
            ->and($cookie?->isPartitioned())->toBeTrue()
            ->and($cookie?->getMaxAge())->toBeGreaterThan(31449600)
            ->and($cookie?->getMaxAge())->toBeLessThanOrEqual(31536000);
    }
});

it('sets the only configured country', function () {
    Route::middleware('locale')->get('/only', fn () => app()->getLocale());

    config(['locale.countries' => ['ch']]);

    $this->withUnencryptedCookies(['lang' => 'de', 'country' => 'it'])
        ->get('/only')
        ->assertOk()
        ->assertContent('de_CH')
        ->assertCookieMissing('country');
});

it('applies the lang cookie and ignores the url', function () {
    Route::middleware('locale')->get('/plain', fn () => app()->getLocale());

    config(['locale.countries' => [], 'locale.languages' => ['en', 'it']]);

    $this->withUnencryptedCookies(['lang' => 'it'])
        ->get('/plain')
        ->assertOk()
        ->assertContent('it')
        ->assertCookieMissing('lang')
        ->assertCookieMissing('country');
});

it('leaves the locale when the lang cookie is missing', function () {
    Route::middleware('locale')->get('/bare', fn () => app()->getLocale());

    config(['locale.countries' => ['it', 'de'], 'locale.languages' => ['fr']]);
    app()->setLocale('de_CH');

    $this->get('/bare')->assertOk()->assertContent('de_CH');
});

it('stores the url lang when accept-language differs', function () {
    config(['locale.countries' => ['ch', 'it'], 'locale.languages' => ['en', 'it']]);

    $this->withHeaders(['Accept-Language' => 'it'])
        ->get('/fr-ch/page')
        ->assertOk()
        ->assertContent('fr_CH')
        ->assertPlainCookie('lang', 'fr')
        ->assertPlainCookie('country', 'ch');
});

it('stores both cookies when only one is present', function (array $cookies) {
    config(['locale.countries' => ['it', 'ch'], 'locale.languages' => ['en']]);

    $this->withUnencryptedCookies($cookies)
        ->get('/fr-de/page')
        ->assertOk()
        ->assertContent('fr_DE')
        ->assertPlainCookie('lang', 'fr')
        ->assertPlainCookie('country', 'de');
})->with([
    'only country' => [['country' => 'de']],
    'only lang' => [['lang' => 'fr']],
    'neither' => [[]],
]);

it('does not rewrite cookies that already match the url', function () {
    config(['locale.countries' => ['ch', 'it'], 'locale.languages' => ['en']]);

    $this->withUnencryptedCookies(['lang' => 'fr', 'country' => 'de'])
        ->withHeaders(['Accept-Language' => 'en', 'CF-IPCountry' => 'IT'])
        ->get('/fr-de/page')
        ->assertOk()
        ->assertContent('fr_DE')
        ->assertCookieMissing('lang')
        ->assertCookieMissing('country');
});

it('does not write cookies when the response fails', function () {
    Route::middleware(['locale.url', 'locale'])->get('/{prefix}/fail', fn () => response('no', 404));

    config(['locale.countries' => ['ch', 'de'], 'locale.languages' => ['fr']]);

    $this->withUnencryptedCookies(['country' => 'it'])
        ->get('/fr-ch/fail')
        ->assertNotFound()
        ->assertCookieMissing('lang')
        ->assertCookieMissing('country');
});

it('throws when the first segment is not a locale prefix', function (string $url) {
    config(['locale.languages' => ['en'], 'locale.countries' => ['it', 'ch']]);

    $this->withoutExceptionHandling()->get($url);
})->with([
    '/about/page',
    '/fr-switzerland/page',
    '/e/page',
    '/en-i/page',
])->throws(LocaleException::class);

it('drops the country when a lang-only url follows a country url', function () {
    config(['locale.countries' => ['fr', 'it'], 'locale.languages' => ['fr', 'en']]);

    $this->withUnencryptedCookies(['lang' => 'fr', 'country' => 'fr'])
        ->get('/en/page')
        ->assertOk()
        ->assertContent('en')
        ->assertPlainCookie('lang', 'en')
        ->assertCookieExpired('country');
});

it('does not drift the country from french france to english', function () {
    Route::middleware(['locale.url', 'locale'])
        ->get('/{prefix}/where', fn (): string => app()->getLocale() . '-' . (country()?->code ?? ''));

    config(['locale.countries' => ['fr', 'it'], 'locale.languages' => ['fr', 'en']]);

    $this->get('/fr-fr/where')
        ->assertOk()
        ->assertContent('fr_FR-FR')
        ->assertPlainCookie('lang', 'fr')
        ->assertPlainCookie('country', 'fr');

    $this->withUnencryptedCookies(['lang' => 'fr', 'country' => 'fr'])
        ->get('/en/where')
        ->assertOk()
        ->assertContent('en-')
        ->assertPlainCookie('lang', 'en')
        ->assertCookieExpired('country');
});

it('fills a missing lang from the request', function () {
    Route::middleware('locale.request')->get('/open', fn () => 'ok');

    config(['locale.countries' => ['ch', 'it'], 'locale.languages' => ['fr', 'en']]);

    $this->withHeaders(['Accept-Language' => 'fr'])
        ->get('/open')
        ->assertOk()
        ->assertPlainCookie('lang', 'fr')
        ->assertCookieMissing('country');
});

it('fills a missing country from the request', function () {
    Route::middleware(['locale.request', 'locale'])->get('/open-country', fn () => app()->getLocale());

    config(['locale.countries' => ['ch', 'it'], 'locale.languages' => ['fr', 'en']]);

    $this->withUnencryptedCookies(['lang' => 'fr'])
        ->withHeaders(['CF-IPCountry' => 'IT'])
        ->get('/open-country')
        ->assertOk()
        ->assertContent('fr_IT')
        ->assertPlainCookie('country', 'it');
});

it('forces the middleware language on an unprefixed route', function () {
    Route::middleware('locale:it')->get('/bare', fn () => app()->getLocale());

    config(['locale.countries' => ['it'], 'locale.languages' => ['it', 'en']]);

    $this->withUnencryptedCookies(['lang' => 'en'])
        ->get('/bare')
        ->assertOk()
        ->assertContent('it_IT')
        ->assertPlainCookie('lang', 'it');
});

it('appends a country to a forced language only when one is set', function () {
    Route::middleware('locale:it')->get('/bare-it', fn () => app()->getLocale());

    config(['locale.countries' => [], 'locale.languages' => ['it', 'en']]);

    $this->get('/bare-it')->assertOk()->assertContent('it');

    config(['locale.countries' => ['ch', 'de']]);

    $this->withUnencryptedCookies(['country' => 'de'])->get('/bare-it')->assertOk()->assertContent('it_DE');
});

it('reads the locale query before cookies and headers', function () {
    Route::middleware(['locale.request', 'locale'])->get('/open-locale', fn () => app()->getLocale());

    config(['locale.countries' => ['ch', 'it'], 'locale.languages' => ['fr', 'en']]);

    $this->withUnencryptedCookies(['lang' => 'en', 'country' => 'it'])
        ->withHeaders(['Accept-Language' => 'en', 'CF-IPCountry' => 'IT'])
        ->get('/open-locale?locale=fr_CH')
        ->assertOk()
        ->assertContent('fr_CH')
        ->assertPlainCookie('lang', 'fr')
        ->assertPlainCookie('country', 'ch');
});

it('ignores a locale query that is not allowed', function () {
    Route::middleware(['locale.request', 'locale'])->get('/open-locale', fn () => app()->getLocale());

    config(['locale.countries' => ['ch', 'it'], 'locale.languages' => ['fr', 'en']]);

    $this->withUnencryptedCookies(['lang' => 'en', 'country' => 'it'])
        ->get('/open-locale?locale=zz_ZZ')
        ->assertOk()
        ->assertContent('en_IT')
        ->assertCookieMissing('lang')
        ->assertCookieMissing('country');
});

it('keeps the url prefix when the locale query differs', function () {
    Route::middleware(['locale.url', 'locale'])
        ->prefix('{locale}')
        ->where(['locale' => '[a-z]{2}(-[a-z]{2})?'])
        ->get('/where', fn (): string => app()->getLocale() . '-' . (country()?->code ?? ''));

    config(['locale.countries' => ['ch', 'it'], 'locale.languages' => ['fr', 'en']]);

    $this->get('/fr-ch/where?locale=en_IT')
        ->assertOk()
        ->assertContent('fr_CH-CH')
        ->assertPlainCookie('lang', 'fr')
        ->assertPlainCookie('country', 'ch');
});

it('ignores a country cookie that is not two letters', function () {
    Route::middleware('locale')->get('/plain-locale', fn () => app()->getLocale());

    config(['locale.countries' => ['ch', 'it'], 'locale.languages' => ['en']]);

    $this->withUnencryptedCookies(['lang' => 'en', 'country' => '..'])
        ->get('/plain-locale')
        ->assertOk()
        ->assertContent('en');
});

it('leaves the locale when the lang cookie is not two letters', function () {
    Route::middleware('locale')->get('/plain-locale', fn () => app()->getLocale());

    config(['locale.countries' => ['ch', 'it'], 'locale.languages' => ['en']]);
    app()->setLocale('it');

    $this->withUnencryptedCookies(['lang' => '../', 'country' => 'ch'])
        ->get('/plain-locale')
        ->assertOk()
        ->assertContent('it');
});

it('does not write request cookies when the response fails', function () {
    Route::middleware('locale.request')->get('/open-fail', fn () => response('no', 404));

    config(['locale.countries' => ['ch', 'it'], 'locale.languages' => ['fr', 'en']]);

    $this->withHeaders(['Accept-Language' => 'fr'])
        ->get('/open-fail')
        ->assertNotFound()
        ->assertCookieMissing('lang')
        ->assertCookieMissing('country');
});
