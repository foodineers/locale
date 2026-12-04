<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

it('compiles the flag call and a slate rectangle', function (string $countryFlag, string $args) {
    $compiled = Blade::compileString($countryFlag);

    expect($compiled)
        ->toContain("svg('flag-country-'.strtolower(\$__code), ...\$__args)")
        ->toContain("\$__args = {$args}")
        ->toContain('fill="slategray"');
})->with([
    'no attributes' => ['@countryFlag', '[]'],
    'empty parentheses' => ['@countryFlag()', '[]'],
    'class' => ["@countryFlag('w-6 h-6')", "['w-6 h-6']"],
    'class and attributes' => [
        "@countryFlag('w-6 h-6', ['id' => 'flag'])",
        "['w-6 h-6', ['id' => 'flag']]",
    ],
]);

it('renders the flag for the country cookie', function () {
    Route::get('/flag', fn (): string => Blade::render("@countryFlag('h-4')"));

    $this->withUnencryptedCookies(['country' => 'it'])
        ->get('/flag')->assertOk()->assertSeeHtml(svg('flag-country-it', 'h-4')->toHtml());
});

it('renders a slate rectangle when there is no country', function () {
    config(['locale.countries' => ['it', 'de']]);

    Route::get('/flag', fn (): string => Blade::render("@countryFlag('h-4')"));

    $this->get('/flag')->assertOk()->assertSeeHtml(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 26" class="h-4"><rect width="36" height="26" fill="slategray"/></svg>',
    );
});
