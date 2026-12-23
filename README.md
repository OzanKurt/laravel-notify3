# laravel-notify3

Laravel companion for [@ozankurt/notify3](https://github.com/OzanKurt/notify3): flash toasts from PHP and show them on the next page, validation errors as a toast, toasts from Livewire events, and the assets served from your own domain (no CDN).

```bash
composer require ozankurt/laravel-notify3
```

## Assets and flashed toasts

```blade
<head>
    @notify3Scripts
    {{-- with a theme --}}
    @notify3Scripts('bootstrap5')
    {{-- with the compat layers for existing Swal.fire() and toastr calls --}}
    @notify3Scripts('bootstrap5', ['swal', 'toastr'])
</head>
```

`@notify3Scripts` prints the stylesheet, `notify3.global.js` and, when the session holds toasts, a small inline script that shows them once the page has loaded. Each toast is rendered once: the directive takes it out of the session.

- Themes: `bootstrap4`, `bootstrap5` (loaded after `notify3.css`). Without one, notify3 follows the page's `--color-*` tokens and `color-scheme`.
- Compat layers: `swal` (sets `window.Swal`) and `toastr` (sets `window.toastr`), loaded after `notify3.global.js`. Without them the script tag is `defer`. With any compat layer every tag blocks, so inline calls such as `<script>toastr.success('Hi')</script>` find the global: place `@notify3Scripts` before those calls (and after jQuery if the page uses `$.notify3`).
- The package serves the files in `resources/dist` under `/vendor/notify3` (`config/notify3.php`, `assets.route`), with a year-long cache for versioned URLs. To serve them as static files instead, run `php artisan vendor:publish --tag=notify3-assets`: they land in `public/vendor/notify3`, the same URL, and `?v=` follows the copy's modification time. Re-run it with `--force` after upgrading. `assets.url` serves them from somewhere else; `assets.route => null` drops the route.
- With a CSP nonce set through Laravel's Vite integration (`Vite::useCspNonce()`), every tag the directive prints carries it.
- Unknown theme or compat names are ignored.

## Flashing toasts

```php
use OzanKurt\Notify3\Facades\Notify3;

Notify3::success('Profile saved');
Notify3::error('Upload failed', 'Avatar', ['duration' => 0]);   // message, title, notify3 toast options
Notify3::warning('Your trial ends tomorrow')->info('New version available');
Notify3::toast(['type' => 'info', 'title' => 'Export', 'message' => 'Ready', 'position' => 'bottom-right']);

notify3('Saved');                        // success
notify3('Not allowed', 'error');
notify3()->info('Hello');                // the notifier itself

return redirect()->route('profile');
```

Toasts are flashed, so they survive the redirect, and show on the next page that renders `@notify3Scripts` (the same page when you render a view instead of redirecting). The options array takes any notify3 toast option (`title`, `message`, `type`, `duration`, `position`, `id`, `progress`, `closeButton`...). Messages and titles are shown as text. The `html` and `iconHtml` options are inserted as raw HTML: pass them only with markup you wrote, never with request data (so not `Notify3::success($m, null, $request->all())`).

The `Notify3` alias is registered by package discovery, so `Notify3::success()` also works without the `use` line.

## Validation errors

```php
// config/notify3.php
'validation_errors' => 'first',   // false (default), 'first' or 'all'
```

When a form redirects back with errors, an error toast titled "Please check the form" (in en, tr, de, fr, es; publish with `--tag=notify3-lang`) shows the first message, or every message on its own line with `'all'`. Inline field errors keep working as before.

## Livewire

The global build listens for a `notify3` browser event and shows its payload as a toast, so no Livewire-specific code is needed, and pages without Livewire are unaffected:

```php
// Livewire 3
$this->dispatch('notify3', type: 'success', message: 'Saved', title: 'Profile');
// Livewire 2
$this->dispatchBrowserEvent('notify3', ['type' => 'success', 'message' => 'Saved']);
```

Payload: `{ type?: 'success' | 'error' | 'warning' | 'info' | 'loading', message?: string, title?: string, ...any notify3 toast option }`. `html` and `iconHtml` are dropped from events, since they can carry user data. An array whose first item is that object (positional Livewire parameters) works too. From plain JavaScript: `window.dispatchEvent(new CustomEvent('notify3', { detail: { type: 'info', message: 'Hi' } }))`.

`Notify3::success()` inside a Livewire action flashes to the session like anywhere else, so it shows after a redirect (`$this->redirect(...)`); for a toast on the current page, dispatch the event.

## Defaults

```php
// config/notify3.php
'defaults' => ['position' => 'bottom-right', 'duration' => 4000, 'locale' => 'tr'],
```

Passed to `notify3.configure()` on every page with `@notify3Scripts`.

## Testing

```bash
composer install
vendor/bin/pest
```

## License

MIT
