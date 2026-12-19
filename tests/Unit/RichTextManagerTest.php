<?php

declare(strict_types=1);

use Thehouseofel\RichText\Domain\RichTextManager;
use Thehouseofel\RichText\Domain\RichTextSanitizer;

function manager(array $overrides = []): RichTextManager
{
    return new RichTextManager(array_replace([
        'default'  => 'basic',
        'defaults' => [
            'elements'             => [
                'p'  => ['class'],
                'li' => ['class'],
                'a'  => ['href'],
            ],
            'link_schemes'         => ['https'],
            'allow_relative_links' => false,
            'force_target_blank'   => false,
            'style_properties'     => [],
        ],
        'profiles' => [
            'basic'    => [],
            'extended' => [
                'elements'           => [
                    'li'   => ['class', 'data-list'],
                    'span' => [],
                ],
                'force_target_blank' => true,
            ],
        ],
    ], $overrides));
}

describe('profile resolution', function () {
    it('returns the default profile when no name is given', function () {
        $manager = manager();

        expect($manager->profile())
            ->toBeInstanceOf(RichTextSanitizer::class)
            ->toBe($manager->profile('basic'));
    });

    it('caches sanitizer instances per profile', function () {
        $manager = manager();

        expect($manager->profile('extended'))->toBe($manager->profile('extended'))
            ->and($manager->profile('extended'))->not->toBe($manager->profile('basic'));
    });

    it('throws when the profile does not exist', function () {
        manager()->profile('missing');
    })->throws(InvalidArgumentException::class, 'Rich-text profile [missing] does not exist.');

    it('throws when the default profile does not exist', function () {
        manager(['default' => 'missing'])->profile();
    })->throws(InvalidArgumentException::class, 'Rich-text profile [missing] does not exist.');

    it('throws when no default profile is configured', function (array $config) {
        (new RichTextManager($config))->profile();
    })->with([
        'missing key' => [['profiles' => ['basic' => []]]],
        'null'        => [['default' => null, 'profiles' => ['basic' => []]]],
        'empty'       => [['default' => '', 'profiles' => ['basic' => []]]],
    ])->throws(InvalidArgumentException::class, 'No default rich-text profile is configured.');

    it('works without a defaults section', function () {
        $manager = new RichTextManager([
            'default'  => 'only',
            'profiles' => ['only' => ['elements' => ['p' => []]]],
        ]);

        expect($manager->sanitize('<p>x</p><span>y</span>'))->toBe('<p>x</p>');
    });
});

describe('merging defaults with profiles', function () {
    it('uses the defaults for a profile without overrides', function () {
        expect(manager()->profile('basic')->sanitize('<p class="a">x</p><span>y</span>'))
            ->toBe('<p class="a">x</p>');
    });

    it('adds new elements declared by the profile', function () {
        expect(manager()->profile('extended')->sanitize('<span>y</span>'))
            ->toBe('<span>y</span>');
    });

    it('replaces the attributes of an element per tag', function () {
        $html = '<li class="a" data-list="bullet">x</li>';

        expect(manager()->profile('basic')->sanitize($html))->toBe('<li class="a">x</li>')
            ->and(manager()->profile('extended')->sanitize($html))->toBe($html);
    });

    it('keeps default elements not overridden by the profile', function () {
        expect(manager()->profile('extended')->sanitize('<p class="a">x</p>'))
            ->toBe('<p class="a">x</p>');
    });

    it('overrides scalar keys from the defaults', function () {
        $html = '<a href="https://example.com">x</a>';

        expect(manager()->profile('basic')->sanitize($html))->not->toContain('target=')
            ->and(manager()->profile('extended')->sanitize($html))->toContain('target="_blank"');
    });

    it('keeps scalar keys from the defaults when not overridden', function () {
        expect(manager()->profile('extended')->sanitize('<a href="http://example.com">x</a>'))
            ->not->toContain('href=');
    });
});

describe('proxying', function () {
    it('forwards unknown method calls to the default profile', function () {
        $manager = manager();

        expect($manager->sanitize('<p>x</p><script>y</script>'))->toBe('<p>x</p>')
            ->and($manager->isBlank('<p><br></p>'))->toBeTrue()
            ->and($manager->isBlank('<p>x</p>'))->toBeFalse();
    });
});
