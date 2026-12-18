<?php

declare(strict_types=1);

namespace Thehouseofel\RichText\Domain;

use InvalidArgumentException;

/**
 * @mixin \Thehouseofel\RichText\Domain\RichTextSanitizer
 */
class RichTextManager
{
    /** @var array<string, RichTextSanitizer> */
    private array $profiles = [];

    /**
     * @param array $config Config esperada: ['default' => 'quill', 'defaults' => [...], 'profiles' => ['quill' => [...], ...]]
     */
    public function __construct(
        private readonly array $config,
    )
    {
    }

    /**
     * Devuelve el sanitizer del perfil dado (o el por defecto).
     */
    public function profile(?string $name = null): RichTextSanitizer
    {
        $name ??= $this->config['default'] ?? null;

        if (! $name) {
            throw new InvalidArgumentException('No default rich-text profile is configured.');
        }

        if (! isset($this->config['profiles'][$name])) {
            throw new InvalidArgumentException("Rich-text profile [$name] does not exist.");
        }

        return $this->profiles[$name] ??= new RichTextSanitizer(RichTextConfig::from($this->resolve($this->config['profiles'][$name])));
    }

    /**
     * Fusiona el perfil sobre la base común: los 'elements' se fusionan por etiqueta y el resto de claves se sobrescriben.
     */
    private function resolve(array $profile): array
    {
        $defaults = $this->config['defaults'] ?? [];

        return array_merge($defaults, $profile, [
            'elements' => array_merge($defaults['elements'] ?? [], $profile['elements'] ?? []),
        ]);
    }

    public function __call(string $method, array $args)
    {
        return $this->profile()->{$method}(...$args);
    }
}
