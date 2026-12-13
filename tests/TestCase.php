<?php

declare(strict_types=1);

namespace Chancelito\WhatsApp\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\LaravelData\LaravelDataServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [LaravelDataServiceProvider::class];
    }
}
