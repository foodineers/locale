<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

it('renders the country select', function () {
    $html = Blade::render('<x-locale::country-select name="country" value="it" />');

    expect($html)
        ->toContain('name="country"')
        ->toContain('value="it"')
        ->toContain('data-code="it"')
        ->toContain('Italy');
});
