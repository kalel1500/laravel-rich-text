<?php

declare(strict_types=1);

namespace Thehouseofel\RichText\Domain;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Filtra el atributo "style": solo permite las propiedades indicadas y únicamente con valores de color seguros.
 */
class SafeStyleAttributeSanitizer implements AttributeSanitizerInterface
{
    private const COLOR_PATTERN = '/^(#[0-9a-f]{3,8}|rgba?\(\s*\d{1,3}\s*(,\s*\d{1,3}\s*){2}(,\s*(0|1|0?\.\d+)\s*)?\)|[a-z]{3,20})$/i';

    /**
     * @param string[] $allowedProperties
     */
    public function __construct(
        private readonly array $allowedProperties = ['color', 'background-color'],
    )
    {
    }

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        $safe = [];

        foreach (explode(';', $value) as $declaration) {
            [$property, $propertyValue] = array_pad(explode(':', $declaration, 2), 2, '');
            $property      = strtolower(trim($property));
            $propertyValue = trim($propertyValue);

            if (in_array($property, $this->allowedProperties, true) && preg_match(self::COLOR_PATTERN, $propertyValue)) {
                $safe[] = "$property: $propertyValue";
            }
        }

        return $safe === [] ? null : implode('; ', $safe) . ';';
    }
}
