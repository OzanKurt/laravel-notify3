<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use OzanKurt\Notify3\Facades\Notify3;

it('prints the stylesheet and a deferred global script from the package route', function () {
    $html = Blade::render('@notify3Scripts');
    expect($html)
        ->toMatch('#<link rel="stylesheet" href="http://localhost/vendor/notify3/notify3\.css\?v=\d+">#')
        ->toMatch('#<script src="http://localhost/vendor/notify3/notify3\.global\.js\?v=\d+" defer></script>#')
        ->not->toContain('window.notify3');
});

it('adds a theme and compat layers after the global build, blocking when compat is used', function () {
    $html = Blade::render("@notify3Scripts('bootstrap5', ['swal', 'toastr'])");
    expect($html)->toContain('/vendor/notify3/bootstrap5.css?v=')->toContain('notify3.compat.swal.js')->toContain('notify3.compat.toastr.js')->not->toContain('defer');
    expect(strpos($html, 'notify3.global.js'))->toBeLessThan(strpos($html, 'notify3.compat.swal.js'));
    expect(Blade::render("@notify3Scripts('../x', ['../evil'])"))->not->toContain('evil')->not->toContain('../x');
    // A misspelt layer would 404 and, as a blocking tag, hold up rendering.
    expect(Blade::render("@notify3Scripts(null, ['sweetalert'])"))->not->toContain('sweetalert')->toContain('defer');
});

it('puts the Vite CSP nonce on every tag', function () {
    $vite = new \Illuminate\Foundation\Vite();
    $vite->useCspNonce('abc123');
    app()->instance(\Illuminate\Foundation\Vite::class, $vite);
    Notify3::success('Hi');
    $html = Blade::render("@notify3Scripts('bootstrap5', ['swal'])");
    expect(substr_count($html, 'nonce="abc123"'))->toBe(5);
});

it('turns flashed toasts into an inline script once, escaped for a script element', function () {
    Notify3::success('</script><script>alert(1)</script>', 'Saved "it"');
    $html = Blade::render('@notify3Scripts');
    expect($html)
        ->toContain('n.toast(t)')
        ->toContain('"type":"success"')
        ->not->toContain('</script><script>alert(1)')
        ->toContain('\u003C\/script\u003E')
        ->toContain('\u0022it\u0022');
    // Rendered once: the next render has nothing left.
    expect(Blade::render('@notify3Scripts'))->not->toContain('n.toast(t)');
});

it('passes configured defaults to notify3.configure', function () {
    config(['notify3.defaults' => ['position' => 'bottom-right', 'locale' => 'tr']]);
    expect(Blade::render('@notify3Scripts'))->toContain('"defaults":{"position":"bottom-right","locale":"tr"}');
});

it('shows validation errors as an error toast only when configured', function () {
    $errors = (new ViewErrorBag())->put('default', new MessageBag(['email' => ['The email is invalid.'], 'name' => ['The name is required.']]));
    session()->put('errors', $errors);

    expect(Blade::render('@notify3Scripts'))->not->toContain('notify3-validation');

    config(['notify3.validation_errors' => 'first']);
    $html = Blade::render('@notify3Scripts');
    expect($html)->toContain('"id":"notify3-validation"')->toContain('"title":"Please check the form"')->toContain('"message":"The email is invalid."');

    config(['notify3.validation_errors' => 'all']);
    app()->setLocale('tr');
    expect(Blade::render('@notify3Scripts'))->toContain('The email is invalid.\nThe name is required.')->toContain('Lütfen formu kontrol edin');
});

it('uses the assets url, or explains what to set when there is none', function () {
    config(['notify3.assets.url' => 'https://static.example.test/n3']);
    expect(Blade::render('@notify3Scripts'))->toContain('https://static.example.test/n3/notify3.global.js?v=');
    config(['notify3.assets.url' => null, 'notify3.assets.route' => null]);
    expect(Blade::render('@notify3Scripts'))->toContain('<!-- notify3: set notify3.assets.route or notify3.assets.url -->');
});
