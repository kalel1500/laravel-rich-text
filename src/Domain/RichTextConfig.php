<?php

declare(strict_types=1);

namespace Thehouseofel\RichText\Domain;

readonly class RichTextConfig
{
    /**
     * @param array<string, string[]> $elements Lista blanca: etiqueta => atributos permitidos
     * @param string[]                $linkSchemes
     * @param string[]                $styleProperties Propiedades CSS permitidas dentro de "style" (vacío = se elimina el atributo)
     */
    public function __construct(
        public array $elements,
        public array $linkSchemes,
        public bool  $allowRelativeLinks,
        public bool  $forceTargetBlank,
        public array $styleProperties,
    )
    {
    }

    public static function from(array $data): self
    {
        return new self(
            $data['elements'],
            $data['link_schemes'] ?? ['http', 'https', 'mailto'],
            $data['allow_relative_links'] ?? false,
            $data['force_target_blank'] ?? false,
            $data['style_properties'] ?? [],
        );
    }
}
