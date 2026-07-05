<?php

use App\Http\Controllers\Components;
use Illuminate\Support\Facades\Route;

// Components
Route::group(['prefix' => 'components', 'middleware' => ['auth']], function () {
    Route::get(
        '{componentID}/checkout',
        [Components\ComponentCheckoutController::class, 'create']
    )->name('components.checkout.show');

    Route::post(
        '{componentID}/checkout',
        [Components\ComponentCheckoutController::class, 'store']
    )->name('components.checkout.store');

    Route::get(
        '{componentID}/checkin/{backto?}',
        [Components\ComponentCheckinController::class, 'create']
    )->name('components.checkin.show');

    Route::post(
        '{componentID}/checkin/{backto?}',
        [Components\ComponentCheckinController::class, 'store']
    )->name('components.checkin.store');

    Route::get('{component}/clone',
        [Components\ComponentsController::class, 'getClone']
    )->name('components.clone.create');

    Route::get('{component}/bulk-barcode',
        [Components\ComponentsController::class, 'showBulkBarcode']
    )->name('components.bulk-barcode.show');

    Route::post('{component}/bulk-barcode',
        [Components\ComponentsController::class, 'storeBulkBarcode']
    )->name('components.bulk-barcode-save');

    Route::put('{component}/serials/{component_serial}',
        [Components\ComponentSerialsController::class, 'update']
    )->name('components.serials.update');

    Route::delete('{component}/serials/{component_serial}',
        [Components\ComponentSerialsController::class, 'destroy']
    )->name('components.serials.destroy');



});

Route::resource('components', Components\ComponentsController::class, [
    'middleware' => ['auth'],
    'parameters' => ['component' => 'component_id'],
]);
