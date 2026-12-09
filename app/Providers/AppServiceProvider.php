<?php

namespace App\Providers;

use App\Support\Sistema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Number;
use Illuminate\Support\Pluralizer;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Pluralizer::useLanguage('spanish');
        Number::useLocale('es');
        Number::useCurrency('USD');
        Carbon::setLocale('es');
        Paginator::useBootstrapFour();

        Model::preventLazyLoading(! app()->isProduction());
        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());

        // Sistema en el que trabaja el usuario (Inmuebles o Empresas), disponible en todas las vistas
        View::composer('*', fn ($v) => $v->with('sistemaActual', Sistema::actual()));
    }
}
