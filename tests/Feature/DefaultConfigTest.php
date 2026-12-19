<?php

declare(strict_types=1);

use Thehouseofel\RichText\Infrastructure\Facades\RichText;

/*
 * Tests the configuration shipped in config/rich-text.php (the "quill" profile),
 * using real HTML as produced by the Quill editor.
 */

it('keeps the formatting produced by quill', function (string $html) {
    expect(RichText::sanitize($html))->toBe($html);
})->with([
    'paragraph'  => '<p>Text</p>',
    'bold'       => '<p><strong>bold</strong></p>',
    'italic'     => '<p><em>italic</em></p>',
    'underline'  => '<p><u>underline</u></p>',
    'strike'     => '<p><s>strike</s></p>',
    'headers'    => '<h1>a</h1><h2>b</h2><h3>c</h3>',
    'blockquote' => '<blockquote>quote</blockquote>',
    'code block' => '<pre class="ql-syntax">code</pre>',
    'align'      => '<p class="ql-align-center">centered</p>',
    'indent'     => '<p class="ql-indent-1">indented</p>',
    'color'      => '<p><span style="color: rgb(230, 0, 0);">red</span></p>',
    'background' => '<p><span style="background-color: #ffff00;">yellow</span></p>',
    'list'       => '<ol><li data-list="bullet">a</li><li data-list="ordered">b</li></ol>',
    'checklist'  => '<ol><li data-list="checked">done</li><li data-list="unchecked">todo</li></ol>',
    'ul'         => '<ul><li>a</li></ul>',
]);

it('keeps quill empty lines', function () {
    expect(RichText::sanitize('<p><br></p>'))->toBe('<p><br /></p>');
});

it('secures links', function () {
    expect(RichText::sanitize('<a href="https://example.com">x</a>'))
        ->toBe('<a href="https://example.com" rel="noopener noreferrer" target="_blank">x</a>');
});

it('allows relative and mailto links', function () {
    expect(RichText::sanitize('<a href="/contact">x</a>'))->toContain('href="/contact"')
        ->and(RichText::sanitize('<a href="mailto:a@b.c">x</a>'))->toContain('href="mailto:a&#64;b.c"');
});

it('drops elements not supported by the default config', function () {
    expect(RichText::sanitize('<p>ok</p><h4>x</h4><img src="https://example.com/a.png"><table><tr><td>y</td></tr></table>'))
        ->toBe('<p>ok</p>');
});

it('neutralizes common XSS payloads', function (string $payload) {
    expect(RichText::sanitize($payload))
        ->not->toContain('<script')
        ->not->toContain('javascript:')
        ->not->toContain('onerror')
        ->not->toContain('onload')
        ->not->toContain('onclick')
        ->not->toContain('<svg')
        ->not->toContain('<iframe');
})->with([
    '<script>alert(1)</script>',
    '<p onclick="alert(1)">x</p>',
    '<a href="javascript:alert(1)">x</a>',
    '<a href=" javascript:alert(1)">x</a>',
    '<a href="&#106;avascript:alert(1)">x</a>',
    '<img src=x onerror=alert(1)>',
    '<svg onload=alert(1)>',
    '<iframe src="javascript:alert(1)"></iframe>',
    '<p style="background:url(javascript:alert(1))">x</p>',
    '<span style="color: red; background-image: url(javascript:alert(1))">x</span>',
    '<<script>script>alert(1)<</script>/script>',
]);

it('does not keep data-list outside li', function () {
    expect(RichText::sanitize('<p data-list="bullet">x</p>'))->toBe('<p>x</p>');
});
