<?php

declare(strict_types=1);

namespace Thehouseofel\RichText\Infrastructure\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Thehouseofel\RichText\Infrastructure\Facades\RichText;

/**
 * Falla si el HTML no contiene texto visible (p.ej. "<p></p>" o "<p><br></p>").
 */
class NotBlankRichText implements ValidationRule
{
    public function __construct(
        private readonly ?string $profile = null,
    )
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && RichText::profile($this->profile)->isBlank($value)) {
            $fail('validation.required')->translate();
        }
    }
}
