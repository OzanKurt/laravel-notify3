<?php

use OzanKurt\Notify3\Notifier;

if (! function_exists('notify3')) {
    /**
     * notify3() returns the notifier; notify3('Saved') flashes a success toast, notify3('Failed', 'error') another type.
     *
     * @param  array<string, mixed>  $options
     */
    function notify3(?string $message = null, string $type = 'success', array $options = []): Notifier
    {
        $notifier = app(Notifier::class);

        return $message === null ? $notifier : $notifier->toast(['type' => $type, 'message' => $message] + $options);
    }
}
