<?php

declare(strict_types=1);

namespace Thehouseofel\RichText\Domain;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Sanea el HTML de un editor de texto enriquecido aplicando la lista blanca definida en un RichTextConfig.
 */
class RichTextSanitizer
{
    private readonly HtmlSanitizer $sanitizer;

    public function __construct(
        private readonly RichTextConfig $config,
    )
    {
        $this->sanitizer = new HtmlSanitizer($this->buildConfig());
    }

    public function sanitize(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        return $this->sanitizer->sanitize($html);
    }

    /**
     * Indica si el HTML no contiene texto visible (p.ej. "<p></p>" o "<p><br></p>").
     */
    public function isBlank(?string $html): bool
    {
        $text = html_entity_decode(strip_tags($html ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace('/[\s\x{00A0}\x{200B}]+/u', '', $text) === '';
    }

    private function buildConfig(): HtmlSanitizerConfig
    {
        $config = new HtmlSanitizerConfig();

        foreach ($this->config->elements as $tag => $attributes) {
            $config = $config->allowElement($tag, $attributes);
        }

        $config = $config
            ->allowLinkSchemes($this->config->linkSchemes)
            ->allowRelativeLinks($this->config->allowRelativeLinks)
            ->forceAttribute('a', 'rel', 'noopener noreferrer');

        if ($this->config->forceTargetBlank) {
            $config = $config->forceAttribute('a', 'target', '_blank');
        }

        return $config->withAttributeSanitizer(new SafeStyleAttributeSanitizer($this->config->styleProperties));
    }
}
