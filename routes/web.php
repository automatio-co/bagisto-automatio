<?php

use Automatio\Bagisto\Http\PanelController;
use Automatio\Bagisto\Http\SettingsController;
use Illuminate\Support\Facades\Route;

Route::post('automatio/product/{automatio_product}', [PanelController::class, 'ask'])
    ->whereNumber('automatio_product')
    ->name('admin.automatio.ask');

Route::prefix('settings/automatio')->controller(SettingsController::class)->group(function () {
    Route::get('', 'index')->name('admin.settings.automatio.index');
    Route::post('', 'store')->name('admin.settings.automatio.store');
    Route::delete('', 'destroy')->name('admin.settings.automatio.destroy');
});
