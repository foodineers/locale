<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

it('renders the country select', function () {
    $html = Blade::render('<x-locale::country-select name="country" value="it" />');

    expect($html)
        ->toContain('name="country"')
        ->toContain('value="it"')
        ->toContain('data-code="it"')
        ->toContain('Italy')
        ->toContain('/ Italia')
        ->toContain('country__filter')
        ->not->toContain('data-code="fr"');
});

it('lists only configured countries', function () {
    config(['locale.countries' => ['it', 'de']]);

    $html = Blade::render('<x-locale::country-select name="country" value="de" />');

    expect($html)
        ->toContain('data-code="it"')
        ->toContain('data-code="de"')
        ->toContain('Deutschland')
        ->not->toContain('data-code="fr"');
});

it('lists every country when none are configured', function () {
    config(['locale.countries' => []]);

    $html = Blade::render('<x-locale::country-select name="country" value="fr" />');

    expect($html)
        ->toContain('value="fr"')
        ->toContain('data-code="fr"')
        ->toContain('data-code="it"');
});
