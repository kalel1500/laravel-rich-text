<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Thehouseofel\RichText\Domain\RichTextManager;
use Thehouseofel\RichText\RichTextServiceProvider;

it('merges the package config', function () {
    expect(config('rich-text.default'))->toBe('quill')
        ->and(config('rich-text.defaults.elements'))->toHaveKeys(['p', 'a', 'span'])
        ->and(config('rich-text.profiles'))->toHaveKey('quill');
});

it('lets the application override the package config', function () {
    config()->set('rich-text.default', 'custom');
    config()->set('rich-text.profiles.custom', ['elements' => ['p' => []]]);
    app()->forgetInstance(RichTextManager::class);

    expect(app(RichTextManager::class)->sanitize('<p class="x">a</p>'))->toBe('<p>a</p>');
});

it('binds RichTextManager as a singleton', function () {
    expect(app(RichTextManager::class))
        ->toBeInstanceOf(RichTextManager::class)
        ->toBe(app(RichTextManager::class));
});

it('registers the config file for publishing', function () {
    $paths = ServiceProvider::pathsToPublish(RichTextServiceProvider::class, 'rich-text-config');

    expect($paths)->toHaveCount(1)
        ->and(array_key_first($paths))->toBe(RICHTEXT_PATH . '/config/rich-text.php')
        ->and(array_key_first($paths))->toBeFile()
        ->and(reset($paths))->toBe(config_path('rich-text.php'));
});

it('registers the @richText blade directive', function () {
    expect(Blade::getCustomDirectives())->toHaveKey('richText')
        ->and(Blade::compileString('@richText($body)'))
        ->toBe('<?php echo \Thehouseofel\RichText\Infrastructure\Facades\RichText::sanitize($body); ?>');
});
