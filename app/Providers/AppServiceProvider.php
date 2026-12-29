<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;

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
        if(config('database.default')==='sqlite'){
            try{
                DB::statement('PRAGMA journal_mode=WAL');
                DB::statement('PRAGMA busy_timeout=30000');
                DB::statement('PRAGMA synchronous=NORMAL');
            }catch(\Throwable $e){
                report($e);
            }
        }
    }
}
