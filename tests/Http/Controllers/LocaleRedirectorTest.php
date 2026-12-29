<?php

declare(strict_types=1);

use Foodineers\Locale\Http\Controllers\LocaleRedirector;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/test', LocaleRedirector::class);
});

it('keeps the query string', function () {
    config(['locale.countries' => ['it'], 'locale.languages' => ['en']]);

    $this->get('/test?b=2&a=1')->assertRedirect('/en/test?b=2&a=1');
});

it('redirects using country then language', function (array $config, string $locale, array $headers, string $target, array $cookies = []) {
    config($config);
    app()->setLocale($locale);

    $response = $this->withHeaders($headers)->withUnencryptedCookies($cookies)->get('/test')->assertRedirect($target);

    [$lang, $country] = array_pad(explode('-', explode('/', mb_trim($target, '/'))[0], 2), 2, null);

    $response->assertPlainCookie('lang', $lang);

    $country ??= count($config['locale.countries']) === 1 ? $config['locale.countries'][0] : null;

    if ($country !== null) {
        $response->assertPlainCookie('country', $country);
    } else {
        $response->assertCookieMissing('country');
    }
})->with([
    'one country' => [
        ['locale.countries' => ['it'], 'locale.languages' => ['en']],
        'en',
        ['CF-IPCountry' => 'DE'],
        '/en/test',
    ],
    'cloudflare country' => [
        ['locale.countries' => ['it', 'de'], 'locale.languages' => ['en']],
        'en',
        ['CF-IPCountry' => 'DE'],
        '/en-de/test',
    ],
    'cloudflare country not allowed' => [
        ['locale.countries' => ['it', 'de'], 'locale.languages' => ['en']],
        'en',
        ['CF-IPCountry' => 'FR'],
        '/en/test',
    ],
    'no cloudflare header' => [
        ['locale.countries' => ['it', 'de'], 'locale.languages' => ['en']],
        'en',
        [],
        '/en/test',
    ],
    'no countries' => [
        ['locale.countries' => [], 'locale.languages' => ['en']],
        'en',
        ['CF-IPCountry' => 'IT'],
        '/en/test',
    ],
    'one language' => [
        ['locale.countries' => ['it'], 'locale.languages' => ['it']],
        'en',
        ['Accept-Language' => 'en,de;q=0.5'],
        '/it/test',
    ],
    'highest user language' => [
        ['locale.countries' => ['it'], 'locale.languages' => ['en', 'it', 'de']],
        'en',
        ['Accept-Language' => 'fr,it;q=0.8,en;q=0.2'],
        '/it/test',
    ],
    'first language when user matches none' => [
        ['locale.countries' => ['it'], 'locale.languages' => ['en', 'it']],
        'de',
        ['Accept-Language' => 'fr'],
        '/en/test',
    ],
    'app locale when no languages' => [
        ['locale.countries' => ['it'], 'locale.languages' => []],
        'de',
        ['Accept-Language' => 'fr'],
        '/de/test',
    ],
    'app locale drops region' => [
        ['locale.countries' => ['it'], 'locale.languages' => []],
        'en_CH',
        ['Accept-Language' => 'fr'],
        '/en/test',
    ],
    'country cookie beats cloudflare' => [
        ['locale.countries' => ['it', 'de'], 'locale.languages' => ['en']],
        'en',
        ['CF-IPCountry' => 'DE'],
        '/en-it/test',
        ['country' => 'it'],
    ],
    'country cookie not allowed falls through' => [
        ['locale.countries' => ['it', 'de'], 'locale.languages' => ['en']],
        'en',
        ['CF-IPCountry' => 'DE'],
        '/en-de/test',
        ['country' => 'fr'],
    ],
    'one country ignores cookie' => [
        ['locale.countries' => ['it'], 'locale.languages' => ['en']],
        'en',
        ['CF-IPCountry' => 'DE'],
        '/en/test',
        ['country' => 'de'],
    ],
    'lang cookie beats accept-language' => [
        ['locale.countries' => ['it'], 'locale.languages' => ['en', 'it']],
        'en',
        ['Accept-Language' => 'en'],
        '/it/test',
        ['lang' => 'it'],
    ],
    'lang cookie not allowed falls through' => [
        ['locale.countries' => ['it'], 'locale.languages' => ['en', 'it']],
        'en',
        ['Accept-Language' => 'it'],
        '/it/test',
        ['lang' => 'fr'],
    ],
    'one language ignores cookie' => [
        ['locale.countries' => ['it'], 'locale.languages' => ['en']],
        'en',
        ['Accept-Language' => 'it'],
        '/en/test',
        ['lang' => 'it'],
    ],
]);

it('redirects from the locale query before cookies', function () {
    config(['locale.countries' => ['ch', 'it'], 'locale.languages' => ['fr', 'en']]);

    $this->withUnencryptedCookies(['lang' => 'en', 'country' => 'it'])
        ->get('/test?locale=fr_CH')
        ->assertRedirect('/fr-ch/test?locale=fr_CH')
        ->assertPlainCookie('lang', 'fr')
        ->assertPlainCookie('country', 'ch');
});

it('matches uppercase config codes', function () {
    config(['locale.countries' => ['CH', 'IT'], 'locale.languages' => ['FR', 'EN']]);

    $this->withUnencryptedCookies(['lang' => 'en'])
        ->withHeaders(['CF-IPCountry' => 'CH', 'Accept-Language' => 'fr'])
        ->get('/test')
        ->assertRedirect('/en-ch/test')
        ->assertPlainCookie('lang', 'en')
        ->assertPlainCookie('country', 'ch');
});
