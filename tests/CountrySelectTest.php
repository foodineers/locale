<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

it('renders the country select', function () {
    $html = Blade::render('<x-locale::country-select name="country" value="it" />');

    expect($html)
        ->toContain('name="country"')
        ->toContain('value="IT"')
        ->toContain('Italy')
        ->not->toContain('role="combobox"');
});

it('locks the country select until it is cleared', function () {
    $html = Blade::render('<x-locale::country-select name="country" value="it" lock />');

    expect($html)
        ->toContain('role="combobox"')
        ->toContain('country__clear')
        ->toContain('value="IT"');
});
