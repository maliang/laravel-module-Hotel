<?php

namespace Modules\Hotel\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Commerce\Services\BusinessRegistry;
use Modules\Hotel\Services\HotelPriceCalculator;
use Modules\Hotel\Services\HotelFulfillment;
use Modules\Hotel\Extensions\HotelMemberExtension;

class HotelServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Hotel';
    protected string $moduleNameLower = 'hotel';

    public function boot(): void
    {
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));

        // 注册业务类型
        if (class_exists(BusinessRegistry::class)) {
            $registry = app(BusinessRegistry::class);
            $registry->register('hotel', [
                'name' => '酒店预订',
                'price_calculator' => HotelPriceCalculator::class,
                'fulfillment' => HotelFulfillment::class,
            ]);
        }

        // 注册会员扩展
        if (class_exists(\Modules\Member\Services\MemberExtensionManager::class)) {
            app(\Modules\Member\Services\MemberExtensionManager::class)
                ->register(new HotelMemberExtension());
        }
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }

    protected function registerConfig(): void
    {
        $this->publishes([
            module_path($this->moduleName, 'config/config.php') => config_path($this->moduleNameLower . '.php'),
        ], 'config');

        $this->mergeConfigFrom(
            module_path($this->moduleName, 'config/config.php'),
            $this->moduleNameLower
        );
    }

    protected function registerViews(): void
    {
        $viewPath = resource_path('views/modules/' . $this->moduleNameLower);
        $sourcePath = module_path($this->moduleName, 'resources/views');

        $this->publishes([
            $sourcePath => $viewPath,
        ], ['views', $this->moduleNameLower . '-module-views']);

        $this->loadViewsFrom(array_merge($this->getPublishableViewPaths(), [$sourcePath]), $this->moduleNameLower);
    }

    private function getPublishableViewPaths(): array
    {
        $paths = [];
        foreach (config('view.paths') as $path) {
            if (is_dir($path . '/modules/' . $this->moduleNameLower)) {
                $paths[] = $path . '/modules/' . $this->moduleNameLower;
            }
        }
        return $paths;
    }
}
