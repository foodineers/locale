<?php

declare(strict_types=1);

return [

    /** Countries that are accepted by the application, ISO2, if only one country is provided, it will be used as default */
    'countries' => ['it'],

    'languages' => ['en', 'it'],

    /** ISO 4217. One entry is always used. Several: cookie `currency`, else the first. Empty: none. Not taken from the country. */
    'currencies' => [],
];
