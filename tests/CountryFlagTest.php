<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

it('compiles to the svg directive for the country cookie', function (string $countryFlag, string $svg) {
    expect(Blade::compileString($countryFlag))->toBe(Blade::compileString($svg));
})->with([
    'no attributes' => ['@countryFlag', "@svg('flag-country-'.strtolower(country()?->code ?? ''))"],
    'empty parentheses' => ['@countryFlag()', "@svg('flag-country-'.strtolower(country()?->code ?? ''))"],
    'class' => ["@countryFlag('w-6 h-6')", "@svg('flag-country-'.strtolower(country()?->code ?? ''), 'w-6 h-6')"],
    'class and attributes' => [
        "@countryFlag('w-6 h-6', ['id' => 'flag'])",
        "@svg('flag-country-'.strtolower(country()?->code ?? ''), 'w-6 h-6', ['id' => 'flag'])",
    ],
]);

it('renders the flag for the country cookie', function () {
    Route::get('/flag', fn (): string => Blade::render("@countryFlag('h-4')"));

    $this->withUnencryptedCookies(['country' => 'it'])
        ->get('/flag')->assertOk()->assertSeeHtml(svg('flag-country-it', 'h-4')->toHtml());
});
