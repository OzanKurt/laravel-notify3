<?php

return [
    'assets' => [
        // URL prefix the package serves its JS and CSS from (no CDN). Files published with
        // `php artisan vendor:publish --tag=notify3-assets` land in public/vendor/notify3, the same URL, so the
        // web server serves the copy directly. Set to null to turn the route off and use "url".
        'route' => 'vendor/notify3',
        // Full base URL of the assets, e.g. asset('vendor/notify3'); overrides "route".
        'url' => null,
    ],

    // Validation errors as an error toast on the page the form redirects back to:
    // false (off), 'first' (the first message) or 'all' (every message, one per line).
    'validation_errors' => false,

    // Options passed to notify3.configure() on every page that has @notify3Scripts,
    // e.g. ['position' => 'bottom-right', 'duration' => 4000, 'locale' => 'tr'].
    'defaults' => [],
];
