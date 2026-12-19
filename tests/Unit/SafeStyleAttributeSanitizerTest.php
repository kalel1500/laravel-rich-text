<?php

declare(strict_types=1);

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Thehouseofel\RichText\Domain\SafeStyleAttributeSanitizer;

function sanitizeStyle(string $value, array $allowed = ['color', 'background-color']): ?string
{
    return (new SafeStyleAttributeSanitizer($allowed))->sanitizeAttribute('span', 'style', $value, new HtmlSanitizerConfig());
}

it('only supports the style attribute on any element', function () {
    $sanitizer = new SafeStyleAttributeSanitizer();

    expect($sanitizer->getSupportedElements())->toBeNull()
        ->and($sanitizer->getSupportedAttributes())->toBe(['style']);
});

it('defaults to color and background-color', function () {
    expect((new SafeStyleAttributeSanitizer())->sanitizeAttribute('span', 'style', 'color: red; background-color: blue; font-size: 10px', new HtmlSanitizerConfig()))
        ->toBe('color: red; background-color: blue;');
});

it('keeps safe color values', function (string $value) {
    expect(sanitizeStyle("color: $value"))->toBe("color: $value;");
})->with([
    'hex #rgb'        => '#f00',
    'hex #rgba'       => '#f00a',
    'hex #rrggbb'     => '#FF0000',
    'hex #rrggbbaa'   => '#ff000080',
    'rgb'             => 'rgb(255, 0, 0)',
    'rgb no spaces'   => 'rgb(255,0,0)',
    'rgba decimal'    => 'rgba(255, 0, 0, 0.5)',
    'rgba no leading' => 'rgba(255, 0, 0, .5)',
    'rgba 0'          => 'rgba(255, 0, 0, 0)',
    'rgba 1'          => 'rgba(255, 0, 0, 1)',
    'named short'     => 'red',
    'named long'      => 'rebeccapurple',
    'named uppercase' => 'RED',
]);

it('rejects unsafe or non-color values', function (string $value) {
    expect(sanitizeStyle("color: $value"))->toBeNull();
})->with([
    'url()'            => 'url(javascript:alert(1))',
    'expression()'     => 'expression(alert(1))',
    'hex too short'    => '#ff',
    'hex too long'     => '#ff0000000',
    'hex invalid char' => '#gggggg',
    'rgb missing arg'  => 'rgb(255, 0)',
    'rgb 4 digits'     => 'rgb(2550, 0, 0)',
    'rgba alpha > 1'   => 'rgba(0, 0, 0, 2)',
    'percent'          => 'rgb(100%, 0%, 0%)',
    'hsl'              => 'hsl(0, 100%, 50%)',
    'important'        => 'red !important',
    'named too short'  => 'ab',
    'named too long'   => str_repeat('a', 21),
    'empty'            => '',
    'var()'            => 'var(--x)',
    'css escape'       => 're\\64',
    'comment'          => 'red/**/',
]);

it('treats each declaration independently', function () {
    expect(sanitizeStyle('color: red; position: fixed'))->toBe('color: red;');
});

it('drops properties that are not allowed', function () {
    expect(sanitizeStyle('position: fixed; color: red; top: 0'))->toBe('color: red;');
});

it('returns null when no declaration survives', function () {
    expect(sanitizeStyle('position: fixed; font-size: 99px'))->toBeNull();
});

it('returns null when no properties are allowed', function () {
    expect(sanitizeStyle('color: red', []))->toBeNull();
});

it('normalizes property names and whitespace', function () {
    expect(sanitizeStyle('  COLOR :   red  ;;  Background-Color:#000 ;'))
        ->toBe('color: red; background-color: #000;');
});

it('ignores declarations without a colon', function () {
    expect(sanitizeStyle('color; color: red'))->toBe('color: red;');
});

it('respects a custom allowlist', function () {
    expect(sanitizeStyle('color: red; background-color: blue', ['background-color']))
        ->toBe('background-color: blue;');
});
