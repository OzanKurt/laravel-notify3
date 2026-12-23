<?php

namespace OzanKurt\Notify3\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use OzanKurt\Notify3\Notify3ServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [Notify3ServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['Notify3' => \OzanKurt\Notify3\Facades\Notify3::class];
    }
}
