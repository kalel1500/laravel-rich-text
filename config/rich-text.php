<?php

$common = ['class', 'style'];

return [
    // Default profile (injected RichTextSanitizer, @richText, validation rule)
    'default' => 'quill',

    // Common base for all profiles. Each profile only declares what changes ('elements' are merged per tag)
    'defaults' => [
        // Allowlist: tag => allowed attributes
        'elements' => [
            'p'          => $common,
            'br'         => $common,
            'strong'     => $common,
            'em'         => $common,
            'u'          => $common,
            's'          => $common,
            'ol'         => $common,
            'ul'         => $common,
            'li'         => $common,
            'h1'         => $common,
            'h2'         => $common,
            'h3'         => $common,
            'blockquote' => $common,
            'pre'        => $common,
            'span'       => $common,
            'a'          => ['href', ...$common],
        ],
        'link_schemes'         => ['http', 'https', 'mailto'],
        'allow_relative_links' => true,
        'force_target_blank'   => true,
        // Allowed CSS properties inside "style" (empty = attribute is removed)
        'style_properties'     => ['color', 'background-color'],
    ],

    'profiles' => [
        'quill' => [
            'elements' => [
                'li' => [...$common, 'data-list'], // Quill task/bullet lists
            ],
        ],
    ],
];
