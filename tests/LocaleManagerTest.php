<?php

declare(strict_types=1);

use Foodineers\Locale\LocaleManager;
use Illuminate\Support\Facades\Route;

it('resolves country, language, currency, and locale separately', function () {
    config([
        'locale.countries' => ['ch', 'it'],
        'locale.languages' => ['de', 'en'],
        'locale.currencies' => ['EUR', 'CHF'],
    ]);

    app()->setLocale('en');

    Route::middleware('locale')->get('/ctx', fn (): string => implode('|', [
        country()?->code ?? '',
        language()?->code ?? '',
        lang()?->code ?? '',
        resolve(LocaleManager::class)->lang()?->code ?? '',
        currency()?->code ?? '',
        locale(),
        resolve(LocaleManager::class)->country()?->code ?? '',
    ]));

    $this->withUnencryptedCookies([
        'country' => 'ch',
        'lang' => 'de',
        'currency' => 'eur',
    ])->get('/ctx')->assertOk()->assertContent('CH|de|de|de|EUR|de_CH|CH');
});

it('keeps currency off the country tender', function () {
    config([
        'locale.countries' => ['ch'],
        'locale.languages' => ['de'],
        'locale.currencies' => ['EUR', 'CHF'],
    ]);

    Route::get('/money', fn (): string => (country()?->code ?? '') . ':' . (currency()?->code ?? ''));

    $this->withUnencryptedCookies(['currency' => 'EUR'])
        ->get('/money')
        ->assertOk()
        ->assertContent('CH:EUR');
});

it('uses the only configured currency', function () {
    config(['locale.currencies' => ['usd']]);

    Route::get('/one', fn (): string => currency()?->code ?? '');

    $this->withUnencryptedCookies(['currency' => 'EUR'])->get('/one')->assertOk()->assertContent('USD');
});

it('returns null currency when none are configured', function () {
    config(['locale.currencies' => []]);

    Route::get('/none', fn (): string => currency()?->code ?? 'none');

    $this->get('/none')->assertOk()->assertContent('none');
});

it('falls back to the first currency when the cookie is not allowed', function () {
    config(['locale.currencies' => ['EUR', 'CHF']]);

    Route::get('/fallback', fn (): string => currency()?->code ?? '');

    $this->withUnencryptedCookies(['currency' => 'USD'])->get('/fallback')->assertOk()->assertContent('EUR');
});

it('returns the cookie language written into the current locale', function () {
    config(['locale.countries' => ['ch', 'it'], 'locale.languages' => ['en']]);

    Route::middleware('locale')->get('/lang', fn (): string => (language()?->code ?? 'none') . ':' . locale());

    $this->withUnencryptedCookies(['lang' => 'de', 'country' => 'ch'])
        ->get('/lang')
        ->assertOk()
        ->assertContent('de:de_CH');
});

it('returns null when the configured country is unknown', function () {
    config(['locale.countries' => ['zz'], 'locale.languages' => ['en']]);

    Route::get('/missing', fn (): string => country()?->code ?? 'none');

    $this->get('/missing')->assertOk()->assertContent('none');
});

it('does not derive locale from the country cookie', function () {
    config([
        'locale.countries' => ['ch', 'it'],
        'locale.languages' => ['de'],
        'locale.currencies' => [],
    ]);

    app()->setLocale('fr');

    Route::get('/plain', fn (): string => locale() . ':' . (country()?->code ?? ''));

    $this->withUnencryptedCookies(['country' => 'ch', 'lang' => 'de'])
        ->get('/plain')
        ->assertOk()
        ->assertContent('fr:CH');
});

it('does not redeclare helpers', function () {
    require __DIR__ . '/../src/helpers.php';

    expect(function_exists('locale'))->toBeTrue();
});

it('reads country from an uppercase config list', function () {
    config(['locale.countries' => ['CH', 'IT'], 'locale.languages' => ['en']]);

    Route::get('/upper', fn (): string => country()?->code ?? 'none');

    $this->withUnencryptedCookies(['country' => 'ch'])
        ->get('/upper')
        ->assertOk()
        ->assertContent('CH');
});

it('reads the country cookie when no countries are configured', function () {
    config(['locale.countries' => [], 'locale.languages' => ['en']]);

    Route::get('/any', fn (): string => country()?->code ?? 'none');

    $this->withUnencryptedCookies(['country' => 'ch'])
        ->get('/any')
        ->assertOk()
        ->assertContent('CH');
});

it('returns null country when none are configured and there is no cookie', function () {
    config(['locale.countries' => [], 'locale.languages' => ['en']]);

    Route::get('/any-none', fn (): string => country()?->code ?? 'none');

    $this->get('/any-none')->assertOk()->assertContent('none');
});
