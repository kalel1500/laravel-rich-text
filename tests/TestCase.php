<?php

declare(strict_types=1);

namespace Thehouseofel\RichText\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Thehouseofel\RichText\RichTextServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [RichTextServiceProvider::class];
    }
}
