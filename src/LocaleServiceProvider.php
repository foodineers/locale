<?php

declare(strict_types=1);

namespace Foodineers\Locale;

use Foodineers\Locale\Http\Controllers\LocaleSwitcher;
use Foodineers\Locale\Http\Middleware\GetLocaleFromUrl;
use Foodineers\Locale\Http\Middleware\SetLocale;
use Foodineers\Locale\Http\Middleware\SetLocaleFromRequest;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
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

        Route::middleware('web')->post('/_locale', LocaleSwitcher::class)->name('locale.switch');

        Blade::anonymousComponentPath($this->package->basePath('/../resources/views/components'), 'locale');

        Blade::directive('countryFlag', function (string $expression): string {
            $args = $expression === '' ? '[]' : "[{$expression}]";

            return "<?php \$__args = {$args}; \$__class = \$__args[0] ?? ''; echo (\$__code = country()?->code) ? e(svg('flag-country-'.strtolower(\$__code), ...\$__args)) : '<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 36 26\"'.(\$__class === '' ? '' : ' class=\"'.e(\$__class).'\"').'><rect width=\"36\" height=\"26\" fill=\"slategray\"/></svg>'; ?>";
        });
    }
}
