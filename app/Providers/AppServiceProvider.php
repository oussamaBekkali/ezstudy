<?php

namespace App\Providers;

use App\Services\PdfRenderer\PdfRendererInterface;
use App\Services\PdfRenderer\PdftoppmRenderer;
use App\Services\PdfRenderer\PyPdfiumRenderer;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PdfRendererInterface::class, function () {
            $pypdfium = new PyPdfiumRenderer;
            if ($pypdfium->isAvailable()) {
                return $pypdfium;
            }

            $pdftoppm = new PdftoppmRenderer;
            if ($pdftoppm->isAvailable()) {
                return $pdftoppm;
            }

            return $pypdfium;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
