<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

it('renders sanitized html', function () {
    $html = Blade::render('<div>@richText($body)</div>', [
        'body' => '<p style="color: red; position: fixed">Hi <script>alert(1)</script></p>',
    ]);

    expect($html)->toBe('<div><p style="color: red;">Hi </p></div>');
});

it('renders nothing for null content', function () {
    expect(Blade::render('<div>@richText($body)</div>', ['body' => null]))->toBe('<div></div>');
});

it('does not double escape allowed html', function () {
    expect(Blade::render('@richText($body)', ['body' => '<p><strong>a &amp; b</strong></p>']))
        ->toBe('<p><strong>a &amp; b</strong></p>');
});

it('supports arbitrary php expressions', function () {
    $post = (object) ['body' => '<p onclick="x()">ok</p>'];

    expect(Blade::render('@richText($post->body)', ['post' => $post]))->toBe('<p>ok</p>');
});

it('uses the configured default profile', function () {
    config()->set('rich-text.default', 'strict');
    config()->set('rich-text.profiles.strict', ['style_properties' => []]);

    expect(Blade::render('@richText($body)', ['body' => '<p style="color: red">x</p>']))
        ->toBe('<p>x</p>');
});
