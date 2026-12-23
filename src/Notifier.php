<?php

namespace OzanKurt\Notify3;

use Illuminate\Contracts\Session\Session;

/**
 * Collects toasts in the session; @notify3Scripts shows them on the next page that renders it.
 * Options are notify3's toast options (title, message, duration, position, id...). Messages are shown as text.
 */
class Notifier
{
    public const SESSION_KEY = 'notify3';

    public function __construct(protected Session $session) {}

    /** @param  array<string, mixed>  $options */
    public function toast(array $options): static
    {
        // Flash, so a redirect keeps it; pull() removes it once it is rendered, so it never shows twice.
        $this->session->flash(self::SESSION_KEY, [...$this->pending(), $options]);

        return $this;
    }

    /** @param  array<string, mixed>  $options */
    public function success(string $message, ?string $title = null, array $options = []): static
    {
        return $this->add('success', $message, $title, $options);
    }

    /** @param  array<string, mixed>  $options */
    public function error(string $message, ?string $title = null, array $options = []): static
    {
        return $this->add('error', $message, $title, $options);
    }

    /** @param  array<string, mixed>  $options */
    public function warning(string $message, ?string $title = null, array $options = []): static
    {
        return $this->add('warning', $message, $title, $options);
    }

    /** @param  array<string, mixed>  $options */
    public function info(string $message, ?string $title = null, array $options = []): static
    {
        return $this->add('info', $message, $title, $options);
    }

    /** @return list<array<string, mixed>> */
    public function pending(): array
    {
        $items = $this->session->get(self::SESSION_KEY, []);

        return is_array($items) ? array_values($items) : [];
    }

    /** @return list<array<string, mixed>> */
    public function pull(): array
    {
        $items = $this->pending();
        $this->session->forget(self::SESSION_KEY);

        return $items;
    }

    /** @param  array<string, mixed>  $options */
    protected function add(string $type, string $message, ?string $title, array $options): static
    {
        return $this->toast(array_filter(['type' => $type, 'message' => $message, 'title' => $title], fn ($v) => $v !== null) + $options);
    }
}
