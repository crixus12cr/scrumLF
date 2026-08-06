<?php

namespace App\Providers;

use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->allowServeCommandOnWindows();
    }

    /**
     * Keeps the Windows "SystemRoot" variable available to the development server.
     *
     * The framework only whitelists the uppercase "SYSTEMROOT" key, and the
     * comparison is case sensitive, so Windows loses the variable and the PHP
     * built-in server fails to open a socket.
     */
    private function allowServeCommandOnWindows(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return;
        }

        ServeCommand::$passthroughVariables[] = 'SystemRoot';
    }
}
