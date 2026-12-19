<?php

declare(strict_types=1);

describe('sanitize', function () {
    it('returns an empty string for null or empty input', function (?string $html) {
        expect(sanitizer()->sanitize($html))->toBe('');
    })->with([null, '']);

    it('keeps allowed elements and attributes', function () {
        expect(sanitizer()->sanitize('<p class="intro">Hello <span class="x">world</span></p>'))
            ->toBe('<p class="intro">Hello <span class="x">world</span></p>');
    });

    it('removes disallowed attributes', function () {
        expect(sanitizer()->sanitize('<p id="x" onclick="alert(1)" data-foo="bar">Hi</p>'))
            ->toBe('<p>Hi</p>');
    });

    it('drops disallowed elements together with their content', function () {
        expect(sanitizer()->sanitize('<p><b>bold</b> text</p><h1>title</h1>'))
            ->toBe('<p> text</p>');
    });

    it('removes dangerous elements together with their content', function (string $html) {
        expect(sanitizer()->sanitize($html))->toBe('<p>ok</p>');
    })->with([
        'script' => '<p>ok</p><script>alert(1)</script>',
        'style'  => '<p>ok</p><style>body{display:none}</style>',
        'iframe' => '<p>ok</p><iframe src="https://evil.test"></iframe>',
    ]);

    it('strips event handlers and dangerous markup', function () {
        expect(sanitizer()->sanitize('<p>ok<img src=x onerror="alert(1)"></p>'))
            ->toBe('<p>ok</p>');
    });

    it('filters inline styles through SafeStyleAttributeSanitizer', function () {
        expect(sanitizer()->sanitize('<span style="color: red; position: fixed">x</span>'))
            ->toBe('<span style="color: red;">x</span>');
    });

    it('removes the style attribute when nothing safe remains', function () {
        expect(sanitizer()->sanitize('<span style="background: url(javascript:alert(1))">x</span>'))
            ->toBe('<span>x</span>');
    });

    it('removes the style attribute when no style properties are allowed', function () {
        expect(sanitizer(['style_properties' => []])->sanitize('<span style="color: red">x</span>'))
            ->toBe('<span>x</span>');
    });

    it('does not keep style on elements that do not allow it', function () {
        expect(sanitizer(['elements' => ['p' => []]])->sanitize('<p style="color: red">x</p>'))
            ->toBe('<p>x</p>');
    });
});

describe('links', function () {
    it('forces rel="noopener noreferrer" and target="_blank"', function () {
        $html = sanitizer()->sanitize('<a href="https://example.com" rel="opener" target="_self">x</a>');

        expect($html)
            ->toContain('href="https://example.com"')
            ->toContain('rel="noopener noreferrer"')
            ->toContain('target="_blank"')
            ->not->toContain('opener"')
            ->not->toContain('_self');
    });

    it('does not force target when force_target_blank is disabled', function () {
        $html = sanitizer(['force_target_blank' => false])->sanitize('<a href="https://example.com">x</a>');

        expect($html)
            ->toContain('rel="noopener noreferrer"')
            ->not->toContain('target=');
    });

    it('keeps links with allowed schemes', function (string $href, string $encoded) {
        expect(sanitizer()->sanitize("<a href=\"$href\">x</a>"))->toContain("href=\"$encoded\"");
    })->with([
        'http'   => ['http://example.com', 'http://example.com'],
        'https'  => ['https://example.com/path?q=1', 'https://example.com/path?q&#61;1'],
        'mailto' => ['mailto:user@example.com', 'mailto:user&#64;example.com'],
    ]);

    it('removes href with disallowed schemes', function (string $href) {
        expect(sanitizer()->sanitize("<a href=\"$href\">x</a>"))->not->toContain('href=');
    })->with([
        'javascript:alert(1)',
        'JaVaScRiPt:alert(1)',
        'data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==',
        'vbscript:msgbox(1)',
        'ftp://example.com',
    ]);

    it('respects a custom list of link schemes', function () {
        $sanitizer = sanitizer(['link_schemes' => ['https']]);

        expect($sanitizer->sanitize('<a href="https://example.com">x</a>'))->toContain('href="https://example.com"')
            ->and($sanitizer->sanitize('<a href="mailto:a@b.c">x</a>'))->not->toContain('href=');
    });

    it('allows relative links when enabled', function () {
        expect(sanitizer(['allow_relative_links' => true])->sanitize('<a href="/contact">x</a>'))
            ->toContain('href="/contact"');
    });

    it('removes relative links when disabled', function () {
        expect(sanitizer(['allow_relative_links' => false])->sanitize('<a href="/contact">x</a>'))
            ->not->toContain('href=');
    });
});

describe('isBlank', function () {
    it('is blank for content without visible text', function (?string $html) {
        expect(sanitizer()->isBlank($html))->toBeTrue();
    })->with([
        'null'               => null,
        'empty string'       => '',
        'whitespace'         => "  \n\t ",
        'empty paragraph'    => '<p></p>',
        'quill empty'        => '<p><br></p>',
        'many empty blocks'  => '<p><br></p><p> </p><h1></h1>',
        'nbsp entity'        => '<p>&nbsp;</p>',
        'nbsp char'          => "<p>\u{00A0}</p>",
        'zero width space'   => "<p>\u{200B}</p>",
        'zero width entity'  => '<p>&#8203;</p>',
        'only an image'      => '<p><img src="x.png"></p>',
    ]);

    it('is not blank when there is visible text', function (string $html) {
        expect(sanitizer()->isBlank($html))->toBeFalse();
    })->with([
        'plain text'         => 'hello',
        'paragraph'          => '<p>hello</p>',
        'zero'               => '<p>0</p>',
        'entity'             => '<p>&amp;</p>',
        'text after breaks'  => '<p><br></p><p>x</p>',
        'unicode'            => '<p>ñ</p>',
    ]);
});
