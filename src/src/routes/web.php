<?php

use App\Http\Controllers\UserController;

use App\Http\Controllers\RoleController;
use App\Http\Controllers\DailyReportController;
use App\Http\Controllers\SoftwareController;
use App\Http\Controllers\DeviceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});




Route::middleware(['auth'])->group(function () {

    Route::get('/users', [UserController::class, 'index'])
        ->middleware('can:users.view')
        ->name('users.index');

    Route::get('/users/{user}/edit', [UserController::class, 'edit'])
        ->middleware('can:users.edit')
        ->name('users.edit');

    Route::put('/users/{user}', [UserController::class, 'update'])
        ->middleware('can:users.edit')
        ->name('users.update');

    Route::delete('/users/{user}', [UserController::class, 'destroy'])
        ->name('users.destroy');

});




/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->middleware('permission:dashboard.view')
      ->name('dashboard');

});


/*
|--------------------------------------------------------------------------
| Super Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:Super Admin'])
    ->prefix('admin')
    ->group(function () {

        Route::get('/', function () {
            return 'Welcome Super Admin';
        })->name('admin.dashboard');

    });


/*
|--------------------------------------------------------------------------
| Users Permissions
|--------------------------------------------------------------------------
*/


Route::middleware('auth')->prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [DailyReportController::class, 'index'])->middleware('can:reports.view')->name('index');
    Route::post('/', [DailyReportController::class, 'store'])->middleware('can:reports.create')->name('store');
    Route::put('/{report}', [DailyReportController::class, 'update'])->middleware('can:reports.edit')->name('update');
    Route::delete('/{report}', [DailyReportController::class, 'destroy'])->middleware('can:reports.delete')->name('destroy');
});



/*
|--------------------------------------------------------------------------
| Users Management
|--------------------------------------------------------------------------
*/


Route::middleware(['auth'])->prefix('admin')->group(function () {

    Route::get('/users', [UserController::class, 'index'])
        ->middleware('permission:users.view')
        ->name('users.index');

    Route::get('/users/{user}/permissions', [UserController::class, 'edit'])
        ->middleware('role:Super Admin')
        ->name('users.permissions.edit');

    Route::put('/users/{user}/permissions', [UserController::class, 'update'])
        ->middleware('role:Super Admin')
        ->name('users.permissions.update');

});

/*
|--------------------------------------------------------------------------
| Public Software Routes
|--------------------------------------------------------------------------
*/

Route::get('/programs', [SoftwareController::class, 'index'])
    ->name('softwares.index');

Route::get('/programs/{software:slug}', [SoftwareController::class, 'show'])
    ->name('softwares.show');

Route::get('/download/{software}', [SoftwareController::class, 'download'])
    ->name('softwares.download');


/*
|--------------------------------------------------------------------------
| Admin Software Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:Super Admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/softwares', [SoftwareController::class, 'adminIndex'])
            ->name('softwares.index');

        Route::get('/softwares/create', [SoftwareController::class, 'create'])
            ->name('softwares.create');

        Route::post('/softwares', [SoftwareController::class, 'store'])
            ->name('softwares.store');

        Route::get('/softwares/{software}/edit', [SoftwareController::class, 'edit'])
            ->name('softwares.edit');

        Route::put('/softwares/{software}', [SoftwareController::class, 'update'])
            ->name('softwares.update');

        Route::delete('/softwares/{software}', [SoftwareController::class, 'destroy'])
            ->name('softwares.destroy');
    });



/*
|--------------------------------------------------------------------------
| device
|--------------------------------------------------------------------------
*/


Route::middleware('auth')->prefix('devices')->name('devices.')->group(function () {
    Route::get('/', [DeviceController::class, 'index'])->middleware('can:devices.view')->name('index');
    Route::get('/create', [DeviceController::class, 'create'])->middleware('can:devices.create')->name('create');
    Route::post('/', [DeviceController::class, 'store'])->middleware('can:devices.create')->name('store');
    Route::get('/{device}/edit', [DeviceController::class, 'edit'])->middleware('can:devices.edit')->name('edit');
    Route::put('/{device}', [DeviceController::class, 'update'])->middleware('can:devices.edit')->name('update');
    Route::delete('/{device}', [DeviceController::class, 'destroy'])->middleware('can:devices.delete')->name('destroy');
});



/*
|--------------------------------------------------------------------------
| device
|--------------------------------------------------------------------------
*/




Route::middleware(['auth', 'permission:roles.view'])
    ->get('/admin/roles', function () {

        return 'Roles Management';

    })->name('admin.roles');
