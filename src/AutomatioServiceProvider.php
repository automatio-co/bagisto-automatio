<?php

namespace Automatio\Bagisto;

use Automatio\Bagisto\Agent\Client;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AutomatioServiceProvider extends ServiceProvider
{
    public const AGENT = 'bagisto-automatio/1.0.0';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/acl.php', 'acl');
        $this->mergeConfigFrom(__DIR__.'/../config/menu.php', 'menu.admin');

        $this->app->bind(Client::class, fn () => new Client(Settings::key(), null, self::AGENT));
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'automatio');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'automatio');

        Route::middleware(['web', 'admin'])
            ->prefix(config('app.admin_url'))
            ->group(__DIR__.'/../routes/web.php');

        // Before the fields of the product form.
        Event::listen('bagisto.admin.catalog.product.edit.form.before', function ($page) {
            $product = $page->getParam('product');

            if ($product && bouncer()->hasPermission('automatio')) {
                $page->addTemplate(view('automatio::panel', Panel::data($product))->render());
            }
        });
    }
}
