<?php

namespace OzanKurt\Notify3\Facades;

use Illuminate\Support\Facades\Facade;
use OzanKurt\Notify3\Notifier;

/**
 * @method static Notifier toast(array<string, mixed> $options)
 * @method static Notifier success(string $message, ?string $title = null, array<string, mixed> $options = [])
 * @method static Notifier error(string $message, ?string $title = null, array<string, mixed> $options = [])
 * @method static Notifier warning(string $message, ?string $title = null, array<string, mixed> $options = [])
 * @method static Notifier info(string $message, ?string $title = null, array<string, mixed> $options = [])
 * @method static list<array<string, mixed>> pending()
 *
 * @see Notifier
 */
class Notify3 extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Notifier::class;
    }
}
