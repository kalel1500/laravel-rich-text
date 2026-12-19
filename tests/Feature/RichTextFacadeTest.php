<?php

declare(strict_types=1);

use Thehouseofel\RichText\Domain\RichTextManager;
use Thehouseofel\RichText\Domain\RichTextSanitizer;
use Thehouseofel\RichText\Infrastructure\Facades\RichText;

it('resolves the RichTextManager singleton', function () {
    expect(RichText::getFacadeRoot())->toBe(app(RichTextManager::class));
});

it('sanitizes with the default profile', function () {
    expect(RichText::sanitize('<p>ok</p><script>alert(1)</script>'))->toBe('<p>ok</p>');
});

it('checks blank content with the default profile', function () {
    expect(RichText::isBlank('<p><br></p>'))->toBeTrue()
        ->and(RichText::isBlank('<p>text</p>'))->toBeFalse();
});

it('returns a sanitizer for a given profile', function () {
    expect(RichText::profile('quill'))
        ->toBeInstanceOf(RichTextSanitizer::class)
        ->toBe(RichText::profile());
});

it('throws for unknown profiles', function () {
    RichText::profile('unknown');
})->throws(InvalidArgumentException::class, 'Rich-text profile [unknown] does not exist.');

it('can be mocked', function () {
    RichText::shouldReceive('sanitize')->once()->with('<p>x</p>')->andReturn('mocked');

    expect(RichText::sanitize('<p>x</p>'))->toBe('mocked');
});
