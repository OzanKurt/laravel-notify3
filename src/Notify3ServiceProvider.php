<?php

namespace OzanKurt\Notify3;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\ViewErrorBag;
use OzanKurt\Notify3\Http\AssetController;

class Notify3ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/notify3.php', 'notify3');
        $this->app->scoped(Notifier::class, fn ($app) => new Notifier($app['session.store']));
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'notify3');

        // A route prefix of "/" would turn this into a catch-all, so it needs a real segment.
        if (($route = trim((string) config('notify3.assets.route'), '/')) !== '') {
            Route::get($route.'/{path}', AssetController::class)->where('path', '.*')->name('notify3.asset');
        }
        Blade::directive('notify3Scripts', fn ($args) => '<?php echo \\OzanKurt\\Notify3\\Notify3ServiceProvider::scripts('.$args.'); ?>');

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/notify3.php' => $this->app->configPath('notify3.php')], 'notify3-config');
            $this->publishes([__DIR__.'/../lang' => $this->app->langPath('vendor/notify3')], 'notify3-lang');
            $this->publishes([__DIR__.'/../resources/dist' => $this->app->publicPath('vendor/notify3')], 'notify3-assets');
        }
    }

    /**
     * Stylesheet and script tags, then the flashed toasts: @notify3Scripts, @notify3Scripts('bootstrap5'),
     * @notify3Scripts('bootstrap5', ['swal', 'toastr']). Compat layers load after the global build, and with any
     * compat layer every script tag blocks instead of deferring, so inline Swal.fire() / toastr calls find them.
     * ?v= is the mtime of the file actually served: the published copy in public/vendor/notify3 when it exists
     * (the web server serves it ahead of the route), else the package's own.
     *
     * @param  list<string>  $compat  swal, toastr
     */
    public static function scripts(?string $theme = null, array $compat = []): string
    {
        $route = trim((string) config('notify3.assets.route'), '/');
        $base = config('notify3.assets.url') ?: ($route !== '' ? url($route) : null);
        if (! $base) {
            return '<!-- notify3: set notify3.assets.route or notify3.assets.url -->';
        }
        $url = static function (string $file) use ($base): string {
            $published = public_path('vendor/notify3/'.$file);
            $v = @filemtime(is_file($published) ? $published : __DIR__.'/../resources/dist/'.$file) ?: '0';

            return e(rtrim($base, '/').'/'.$file.'?v='.$v);
        };
        // A nonce-based CSP ('strict-dynamic') ignores 'self', so every tag carries the nonce, not only the inline script.
        $nonce = static::nonce();
        $n = $nonce ? ' nonce="'.e($nonce).'"' : '';
        $html = '<link rel="stylesheet" href="'.$url('notify3.css').'"'.$n.'>';
        if ($theme !== null && in_array($theme, ['bootstrap4', 'bootstrap5'], true)) {
            $html .= '<link rel="stylesheet" href="'.$url($theme.'.css').'"'.$n.'>';
        }
        // Unknown names would print a script tag that 404s and, without defer, blocks rendering.
        $compat = array_values(array_intersect(['swal', 'toastr'], $compat));
        $defer = $compat === [] ? ' defer' : '';
        foreach (['notify3.global', ...array_map(fn ($c) => 'notify3.compat.'.$c, $compat)] as $file) {
            $html .= '<script src="'.$url($file.'.js').'"'.$defer.$n.'></script>';
        }

        return $html.static::flashed();
    }

    /** The inline script that shows the session's toasts once the (deferred) global build has run. */
    protected static function flashed(): string
    {
        $toasts = app()->bound('session.store') ? [...app(Notifier::class)->pull(), ...static::validationToasts()] : [];
        $defaults = (array) config('notify3.defaults', []);
        if ($toasts === [] && $defaults === []) {
            return '';
        }
        // JSON_HEX_* keeps "</script>" and quotes in a message from ending the script element.
        $json = json_encode(['defaults' => (object) $defaults, 'toasts' => $toasts], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        $nonce = static::nonce();

        return '<script'.($nonce ? ' nonce="'.e($nonce).'"' : '').'>(function(d){var run=function(){var n=window.notify3;if(!n)return;n.configure(d.defaults);d.toasts.forEach(function(t){n.toast(t)})};'
            .'if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",run);else run()})('.$json.');</script>';
    }

    /** @return list<array<string, mixed>> */
    protected static function validationToasts(): array
    {
        $mode = config('notify3.validation_errors');
        $errors = session('errors');
        if (! $mode || ! $errors instanceof ViewErrorBag || ! $errors->any()) {
            return [];
        }
        $messages = $errors->getBag('default')->all();

        return [[
            'type' => 'error',
            'id' => 'notify3-validation',
            'title' => trans('notify3::messages.validation_title'),
            'message' => $mode === 'all' ? implode("\n", $messages) : ($messages[0] ?? ''),
        ]];
    }

    /** The CSP nonce Laravel's Vite integration uses, when the app has one. */
    protected static function nonce(): ?string
    {
        $vite = 'Illuminate\Foundation\Vite';

        return class_exists($vite) && app()->bound($vite) ? app($vite)->cspNonce() : null;
    }
}
