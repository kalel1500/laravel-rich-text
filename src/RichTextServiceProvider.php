<?php

declare(strict_types=1);

namespace Thehouseofel\RichText;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Thehouseofel\RichText\Domain\RichTextManager;

final class RichTextServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RichTextManager::class, function ($app) {
            return new RichTextManager($app['config']->get('rich-text', []));
        });
    }

    public function boot(): void
    {
        // @richText($html) imprime el HTML saneado con el perfil por defecto
        Blade::directive('richText', fn (string $expression) => "<?php echo \Thehouseofel\RichText\Infrastructure\Facades\RichText::sanitize($expression); ?>");
    }
}
