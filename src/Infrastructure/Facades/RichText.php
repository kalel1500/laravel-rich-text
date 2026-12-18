<?php

declare(strict_types=1);

namespace Thehouseofel\RichText\Infrastructure\Facades;

use Illuminate\Support\Facades\Facade;
use Thehouseofel\RichText\Domain\RichTextManager;

/**
 * @method static \Thehouseofel\RichText\Domain\RichTextSanitizer profile(?string $name = null)
 * @method static string sanitize(?string $html)
 * @method static bool isBlank(?string $html)
 *
 * @see RichTextManager
 */
class RichText extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return RichTextManager::class;
    }
}
