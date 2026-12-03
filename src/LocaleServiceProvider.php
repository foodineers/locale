<?php

declare(strict_types=1);

namespace Foodineers\Locale;

use Foodineers\Locale\Http\Middleware\GetLocaleFromUrl;
use Foodineers\Locale\Http\Middleware\SetLocale;
use Foodineers\Locale\Http\Middleware\SetLocaleFromRequest;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class LocaleServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('locale')
            ->hasConfigFile();
    }

    public function packageBooted(): void
    {
        /** @var Router $router */
        $router = $this->app->make(Router::class);

        $router->aliasMiddleware('locale.url', GetLocaleFromUrl::class);
        $router->aliasMiddleware('locale.request', SetLocaleFromRequest::class);
        $router->aliasMiddleware('locale', SetLocale::class);

        Blade::anonymousComponentPath($this->package->basePath('/../resources/views/components'), 'locale');

        Blade::directive('countryFlag', function (string $expression): string {
            $arguments = $expression === '' ? '' : ", {$expression}";

            return "<?php echo e(svg('flag-country-'.strtolower(country()?->code ?? ''){$arguments})); ?>";
        });
    }
}
