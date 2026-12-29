<?php

declare(strict_types=1);

beforeEach(function () {
    config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
    config(['locale.countries' => ['it', 'de'], 'locale.languages' => ['en', 'it']]);
});

it('sets both cookies and goes back', function () {
    $this->from('/page')->post('/_locale', ['lang' => 'IT', 'country' => 'de'])
        ->assertRedirect('/page')
        ->assertCookie('lang', 'it')
        ->assertCookie('country', 'de');
});

it('switches only the language when country is not posted', function () {
    $this->post('/_locale', ['lang' => 'en'])
        ->assertCookie('lang', 'en')
        ->assertCookieMissing('country');
});

it('forgets the country when it is posted empty', function () {
    $this->post('/_locale', ['country' => ''])
        ->assertCookieExpired('country')
        ->assertCookieMissing('lang');
});

it('rejects values outside a non-empty list', function (array $input) {
    $this->post('/_locale', $input)->assertSessionHasErrors()->assertCookieMissing('lang')->assertCookieMissing('country');
})->with([
    'lang' => [['lang' => 'fr']],
    'country' => [['country' => 'fr']],
    'empty lang' => [['lang' => '']],
]);

it('accepts any two-letter code when the lists are empty', function () {
    config(['locale.countries' => [], 'locale.languages' => []]);

    $this->post('/_locale', ['lang' => 'fr', 'country' => 'ch'])
        ->assertCookie('lang', 'fr')
        ->assertCookie('country', 'ch');

    $this->post('/_locale', ['lang' => 'french'])->assertSessionHasErrors('lang');
});

it('accepts any country when none are configured', function () {
    config(['locale.countries' => []]);

    $this->post('/_locale', ['country' => 'fr'])
        ->assertCookie('country', 'fr');

    $this->post('/_locale', ['country' => 'zz'])->assertSessionHasErrors('country')->assertCookieMissing('country');
});

it('ignores country when one is configured', function () {
    config(['locale.countries' => ['it']]);

    $this->post('/_locale', ['lang' => 'en', 'country' => 'de'])
        ->assertCookie('lang', 'en')
        ->assertCookieMissing('country');
});

it('accepts values that match uppercase config lists', function () {
    config(['locale.countries' => ['IT', 'DE'], 'locale.languages' => ['EN', 'IT']]);

    $this->post('/_locale', ['lang' => 'en', 'country' => 'de'])
        ->assertCookie('lang', 'en')
        ->assertCookie('country', 'de');
});

it('does not redirect to another host', function (string $referer) {
    $this->from('/page')->withHeader('Referer', $referer)->post('/_locale', ['lang' => 'en'])
        ->assertRedirect('/')
        ->assertCookie('lang', 'en');
})->with([
    'https://evil.example/phish',
    '//evil.example/phish',
]);
