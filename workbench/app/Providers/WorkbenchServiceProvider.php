<?php

namespace App\Providers;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class WorkbenchServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        Config::set([
            // Laravel refuses to serve two disks from the same address.
            'filesystems.disks.local.serve' => false,
            'filesystems.disks.export' => [
                'driver' => 'local',
                'root' => database_path('data/exports'),
                'serve' => true,
                'throw' => false,
            ],
        ]);

        Config::set([
            'features.fake_source_provider' => env('WORKBENCH_FAKE_SOURCE_PROVIDER', false),
            'features.hide_retired_source_provider' => env('WORKBENCH_HIDE_RETIRED_SOURCE_PROVIDER', true),
        ]);

        URL::defaults([
            'defaultDomain' => 'tim.macdonald',
        ]);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Config::set('wayfinder.generate.global_types', ['App\\Data\\*']);
    }
}
