<?php

namespace Aseeb\DbDocs;

use Illuminate\Support\ServiceProvider;
use Aseeb\DbDocs\Commands\GenerateDocsCommand;

class DbDocsServiceProvider extends ServiceProvider
{
    public function register()
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                GenerateDocsCommand::class,
            ]);
        }
    }

    public function boot()
    {
        // Config publishing can be added here if needed
    }
}
