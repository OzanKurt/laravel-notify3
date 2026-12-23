<?php

it('serves the bundled script and stylesheet with long caching for versioned URLs', function () {
    $this->get('/vendor/notify3/notify3.global.js?v=1')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/javascript; charset=utf-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($this->get('/vendor/notify3/notify3.global.js?v=1')->headers->get('Cache-Control'))->toContain('max-age=31536000');
    $this->get('/vendor/notify3/notify3.css')->assertOk()->assertHeader('Content-Type', 'text/css; charset=utf-8');
});

it('refuses traversal, unknown types and missing files', function () {
    $this->get('/vendor/notify3/../composer.json')->assertNotFound();
    $this->get('/vendor/notify3/..%2F..%2Fcomposer.json')->assertNotFound();
    $this->get('/vendor/notify3/missing.js')->assertNotFound();
});
