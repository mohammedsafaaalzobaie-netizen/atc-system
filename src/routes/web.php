<?php

use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\DailyReportController;
use App\Http\Controllers\SoftwareController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DeviceOutageController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WifiController;
use App\Http\Controllers\BlockWifiController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ExternalWifiController;
use App\Http\Controllers\CompanyWifiController;
use App\Http\Controllers\DashboardController;




/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

// الصفحة الرئيسية: البرامج مقسمة حسب التصنيف
Route::get('/', [SoftwareController::class, 'home'])->name('home');
Route::get('/home', [SoftwareController::class, 'home']);








/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {

    Route::get('/dashboard', DashboardController::class)
      ->middleware('can:dashboard.view')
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

        Route::view('/', 'auth.admin.dashboard')->name('admin.dashboard');

        Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [\App\Http\Controllers\SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/test-alert', [\App\Http\Controllers\SettingsController::class, 'testAlert'])->name('settings.test-alert');

    });


/*
|--------------------------------------------------------------------------
| Users Permissions
|--------------------------------------------------------------------------
*/


Route::middleware('auth')->prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [DailyReportController::class, 'index'])->middleware('can:reports.view')->name('index');
    Route::get('/pdf', [DailyReportController::class, 'pdf'])->middleware('can:reports.view')->name('pdf');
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
        ->middleware('can:users.view')
        ->name('users.index');

    // Changing someone's roles / permissions or deleting an account is
    // Super Admin only, so nobody can grant themselves more access.
    Route::middleware('role:Super Admin')->group(function () {
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'editInfo'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'updateInfo'])->name('users.update');
        Route::get('/users/{user}/permissions', [UserController::class, 'edit'])->name('users.permissions.edit');
        Route::put('/users/{user}/permissions', [UserController::class, 'update'])->name('users.permissions.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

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

// Each action needs its own permission: softwares.view / .create / .edit / .delete.
Route::middleware('auth')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/softwares', [SoftwareController::class, 'adminIndex'])
            ->middleware('can:softwares.view')
            ->name('softwares.index');

        Route::get('/softwares/create', [SoftwareController::class, 'create'])
            ->middleware('can:softwares.create')
            ->name('softwares.create');

        Route::post('/softwares', [SoftwareController::class, 'store'])
            ->middleware('can:softwares.create')
            ->name('softwares.store');

        Route::get('/softwares/{software}/edit', [SoftwareController::class, 'edit'])
            ->middleware('can:softwares.edit')
            ->name('softwares.edit');

        Route::put('/softwares/{software}', [SoftwareController::class, 'update'])
            ->middleware('can:softwares.edit')
            ->name('softwares.update');

        Route::delete('/softwares/{software}', [SoftwareController::class, 'destroy'])
            ->middleware('can:softwares.delete')
            ->name('softwares.destroy');
    });



/*
|--------------------------------------------------------------------------
| device
|--------------------------------------------------------------------------
*/


Route::middleware('auth')->prefix('devices')->name('devices.')->group(function () {
    Route::get('/', [DeviceController::class, 'index'])->middleware('can:devices.view')->name('index');
    Route::get('/outages', [DeviceOutageController::class, 'index'])->middleware('can:devices.view')->name('outages');
    Route::get('/outages/pdf', [DeviceOutageController::class, 'pdf'])->middleware('can:devices.view')->name('outages.pdf');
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




Route::middleware(['auth'])->group(function () {

    // Every action needs its own permission: <area>.view / .create / .edit / .delete.
    // Rooms and a block's Wi-Fi networks belong to the block, so they use blocks.*.
    $guard = function ($resource, string $area) {
        return $resource
            ->middlewareFor(['index', 'show'], "can:{$area}.view")
            ->middlewareFor(['create', 'store'], "can:{$area}.create")
            ->middlewareFor(['edit', 'update'], "can:{$area}.edit")
            ->middlewareFor('destroy', "can:{$area}.delete");
    };

    $guard(Route::resource('blocks', BlockController::class), 'blocks');

    // Rooms are listed and shown on their block's page.
    $guard(Route::resource('rooms', RoomController::class)->except(['index', 'show']), 'blocks');

    $guard(Route::resource('companies', CompanyController::class), 'companies');

    // Wi-Fi networks (routers) inside a room (model: Wifi), shown as cards on the block page.
    $guard(Route::resource('wifis', BlockWifiController::class)->except(['index', 'show']), 'blocks');

    // Routers that belong to a company (model: Wifi, type = company), shown on the company page.
    $guard(Route::resource('company-wifis', CompanyWifiController::class)
        ->except(['index', 'show'])
        ->parameters(['company-wifis' => 'company_wifi']), 'companies');

    // Camp-wide external Wi-Fi (model: Wifi, type = external; no block or room).
    // Listing needs wifi.view (front desk); changes use blocks.* until wifis.* permissions exist.
    Route::resource('external-wifis', ExternalWifiController::class)
        ->except('show')
        ->parameters(['external-wifis' => 'external_wifi'])
        ->middlewareFor('index', 'can:wifi.view')
        ->middlewareFor(['create', 'store'], 'can:blocks.create')
        ->middlewareFor(['edit', 'update'], 'can:blocks.edit')
        ->middlewareFor('destroy', 'can:blocks.delete');

});






/*
|--------------------------------------------------------------------------
| wifi
|--------------------------------------------------------------------------
*/



/*
|--------------------------------------------------------------------------
| Roles & permissions
|--------------------------------------------------------------------------
| Viewing needs roles.view (checked through the Gate, so Super Admin passes);
| creating, editing and deleting roles is for Super Admin only.
*/
Route::middleware('auth')->prefix('admin/roles')->name('roles.')->group(function () {
    Route::get('/', [RoleController::class, 'index'])->middleware('can:roles.view')->name('index');

    Route::middleware('role:Super Admin')->group(function () {
        Route::get('/create', [RoleController::class, 'create'])->name('create');
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::get('/{role}/edit', [RoleController::class, 'edit'])->name('edit');
        Route::put('/{role}', [RoleController::class, 'update'])->name('update');
        Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
    });
});


/*
|--------------------------------------------------------------------------
| Wi-Fi information (read-only overview of blocks, companies and outdoor networks)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'can:wifi.view'])->prefix('wifi')->name('wifi.')->group(function () {
    Route::get('/', [WifiController::class, 'index'])->name('index');
    Route::get('/blocks/{block}', [WifiController::class, 'block'])->name('block');
    Route::get('/companies/{company}', [WifiController::class, 'company'])->name('company');
});

// Printable Wi-Fi card (PDF) for one router. The controller checks wifi.view, or blocks.view / companies.view.
Route::get('/wifi-card/{wifi}', [\App\Http\Controllers\WifiCardController::class, 'show'])
    ->middleware('auth')->name('wifi.card');

/*
| Interface language (Arabic / English), stored in the session.
*/
Route::get('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, \App\Http\Middleware\SetLocale::SUPPORTED, true), 404);
    session(['locale' => $locale]);

    return redirect()->back(fallback: url('/'));
})->name('locale.switch');

/*
| My profile: name, email, profile photo and password (every signed-in user).
*/
Route::middleware('auth')->prefix('profile')->name('profile.')->group(function () {
    Route::get('/', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('edit');
    Route::put('/', [\App\Http\Controllers\ProfileController::class, 'update'])->name('update');
    Route::delete('/avatar', [\App\Http\Controllers\ProfileController::class, 'destroyAvatar'])->name('avatar.destroy');
    Route::put('/password', [\App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('password');
});
