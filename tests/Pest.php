<?php

declare(strict_types=1);

use Thehouseofel\RichText\Domain\RichTextConfig;
use Thehouseofel\RichText\Domain\RichTextSanitizer;
use Thehouseofel\RichText\Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Unit tests run without booting Laravel. Feature tests boot a Testbench
| application with the package service provider registered.
|
*/

pest()->extend(TestCase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

/**
 * Builds a sanitizer with sensible defaults, overriding only the given keys.
 */
function sanitizer(array $overrides = []): RichTextSanitizer
{
    return new RichTextSanitizer(RichTextConfig::from(array_merge([
        'elements'             => [
            'p'    => ['class', 'style'],
            'br'   => [],
            'span' => ['class', 'style'],
            'a'    => ['href', 'class', 'style'],
        ],
        'link_schemes'         => ['http', 'https', 'mailto'],
        'allow_relative_links' => true,
        'force_target_blank'   => true,
        'style_properties'     => ['color', 'background-color'],
    ], $overrides)));
}
