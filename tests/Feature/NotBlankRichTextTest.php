<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Thehouseofel\RichText\Infrastructure\Rules\NotBlankRichText;

function validateBody(mixed $value, ?NotBlankRichText $rule = null): \Illuminate\Validation\Validator
{
    return Validator::make(['body' => $value], ['body' => [$rule ?? new NotBlankRichText()]]);
}

it('passes when the html has visible text', function (string $html) {
    expect(validateBody($html)->passes())->toBeTrue();
})->with([
    '<p>Hello</p>',
    '<p><br></p><p>0</p>',
    'plain text',
]);

it('fails when the html has no visible text', function (string $html) {
    expect(validateBody($html)->fails())->toBeTrue();
})->with([
    '<p></p>',
    '<p><br></p>',
    '<p>&nbsp;</p>',
    "<p>\u{200B}</p>",
    '<p> </p><p><br></p>',
]);

it('uses the translated required message', function () {
    $validator = validateBody('<p><br></p>');

    expect($validator->errors()->first('body'))->toBe(trans('validation.required', ['attribute' => 'body']))
        ->and($validator->errors()->first('body'))->not->toBe('validation.required');
});

it('ignores non-string values', function (mixed $value) {
    expect(validateBody($value)->passes())->toBeTrue();
})->with([
    'array'   => [['<p></p>']],
    'integer' => 0,
    'boolean' => false,
]);

it('is not implicit, so empty values must be handled by required', function () {
    expect(validateBody('')->passes())->toBeTrue()
        ->and(validateBody('   ')->passes())->toBeTrue()
        ->and(validateBody(null)->passes())->toBeTrue();
});

it('runs alongside the required rule', function () {
    $validator = Validator::make(['body' => '<p><br></p>'], ['body' => ['required', 'string', new NotBlankRichText()]]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->get('body'))->toHaveCount(1);
});

it('uses the given profile', function () {
    config()->set('rich-text.profiles.custom', ['elements' => []]);

    expect(validateBody('<p>x</p>', new NotBlankRichText('custom'))->passes())->toBeTrue()
        ->and(validateBody('<p></p>', new NotBlankRichText('custom'))->fails())->toBeTrue();
});

it('throws when the profile does not exist', function () {
    validateBody('<p>x</p>', new NotBlankRichText('missing'))->passes();
})->throws(InvalidArgumentException::class, 'Rich-text profile [missing] does not exist.');

it('works inside a form request flow', function () {
    \Illuminate\Support\Facades\Route::post('/posts', function (\Illuminate\Http\Request $request) {
        $request->validate(['body' => ['required', 'string', new NotBlankRichText()]]);

        return 'ok';
    });

    $this->postJson('/posts', ['body' => '<p><br></p>'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');

    $this->postJson('/posts', ['body' => '<p>Hello</p>'])
        ->assertOk()
        ->assertSee('ok');
});
