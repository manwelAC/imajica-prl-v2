<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class FFmpegServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__.'/../../config/ffmpeg.php', 'ffmpeg'
        );

        $this->app->singleton('ffmpeg.binary', function ($app) {
            $binary = $app['config']->get('ffmpeg.binary_path');
            
            // Add .exe extension on Windows
            if (PHP_OS_FAMILY === 'Windows' && !str_ends_with($binary, '.exe')) {
                $binary .= '.exe';
            }

            return $binary;
        });
    }

    public function boot()
    {
        $this->publishes([
            __DIR__.'/../../config/ffmpeg.php' => config_path('ffmpeg.php'),
        ], 'config');
    }
}
