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
        if (! defined('RICHTEXT_PATH')) {
            define('RICHTEXT_PATH', realpath(__DIR__ . '/../'));
        }

        // Configuración - Mergear la configuración del paquete con la configuración de la aplicación, solo hará falta publicar si queremos sobreescribir alguna configuración.
        $this->mergeConfigFrom(RICHTEXT_PATH . '/config/rich-text.php', 'rich-text');

        $this->app->singleton(RichTextManager::class, function ($app) {
            return new RichTextManager($app['config']->get('rich-text', []));
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                RICHTEXT_PATH . '/config/rich-text.php' => config_path('rich-text.php'),
            ], 'rich-text-config');
        }

        // @richText($html) imprime el HTML saneado con el perfil por defecto
        Blade::directive('richText', fn (string $expression) => "<?php echo \Thehouseofel\RichText\Infrastructure\Facades\RichText::sanitize($expression); ?>");
    }
}
