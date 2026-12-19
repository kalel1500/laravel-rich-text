<?php

declare(strict_types=1);

use Thehouseofel\RichText\Domain\RichTextConfig;

it('maps every config key to its property', function () {
    $config = RichTextConfig::from([
        'elements'             => ['p' => ['class']],
        'link_schemes'         => ['https'],
        'allow_relative_links' => true,
        'force_target_blank'   => true,
        'style_properties'     => ['color'],
    ]);

    expect($config)
        ->elements->toBe(['p' => ['class']])
        ->linkSchemes->toBe(['https'])
        ->allowRelativeLinks->toBeTrue()
        ->forceTargetBlank->toBeTrue()
        ->styleProperties->toBe(['color']);
});

it('applies safe fallbacks for missing optional keys', function () {
    $config = RichTextConfig::from(['elements' => ['p' => []]]);

    expect($config)
        ->linkSchemes->toBe(['http', 'https', 'mailto'])
        ->allowRelativeLinks->toBeFalse()
        ->forceTargetBlank->toBeFalse()
        ->styleProperties->toBe([]);
});
