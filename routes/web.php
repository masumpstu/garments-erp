<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CrudController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// ---- Web installer (only while not installed) ----
Route::get('/install', [InstallController::class, 'index'])->name('install');
Route::post('/install/database', [InstallController::class, 'database'])->name('install.database');
Route::post('/install/run', [InstallController::class, 'run'])->name('install.run');

// Serve uploaded files when the host does not allow symlinks (storage:link).
Route::get('/storage/{path}', function (string $path) {
    $full = storage_path('app/public/'.$path);
    abort_unless(is_file($full) && ! str_contains($path, '..'), 404);

    return response()->file($full, ['Cache-Control' => 'public, max-age=604800']);
})->where('path', '.*')->name('storage.fallback');

Route::get('/lang/{locale}', [ProfileController::class, 'locale'])->name('pref.locale');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', fn () => redirect()->route(can('dashboard.view') ? 'dashboard' : 'my.home'));
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::get('/pref/numerals', [ProfileController::class, 'numerals'])->name('pref.numerals');
    Route::post('/pref/company', [ProfileController::class, 'company'])->name('pref.company');

    // Generic master-data screens (permission checked inside the controller per resource)
    Route::prefix('m/{resource}')->name('res.')->group(function () {
        Route::get('/', [CrudController::class, 'index'])->name('index');
        Route::get('/create', [CrudController::class, 'create'])->name('create');
        Route::post('/', [CrudController::class, 'store'])->name('store');
        Route::post('/import', [CrudController::class, 'import'])->name('import');
        Route::get('/{id}/edit', [CrudController::class, 'edit'])->name('edit');
        Route::put('/{id}', [CrudController::class, 'update'])->name('update');
        Route::delete('/{id}', [CrudController::class, 'destroy'])->name('destroy');
    });

    // ---- Administration ----
    Route::middleware('perm:settings.view')->group(function () {
        Route::get('/settings', [Admin\SettingsController::class, 'general'])->name('settings.general');
        Route::get('/settings/appearance', [Admin\SettingsController::class, 'appearance'])->name('settings.appearance');
    });
    Route::middleware('perm:settings.edit')->group(function () {
        Route::post('/settings', [Admin\SettingsController::class, 'save'])->name('settings.save');
        Route::post('/settings/appearance', [Admin\SettingsController::class, 'saveAppearance'])->name('settings.appearance.save');
        Route::post('/settings/appearance/reset', [Admin\SettingsController::class, 'resetAppearance'])->name('settings.appearance.reset');
        Route::post('/settings/fonts', [Admin\SettingsController::class, 'uploadFont'])->name('settings.fonts.upload');
        Route::delete('/settings/fonts/{font}', [Admin\SettingsController::class, 'deleteFont'])->name('settings.fonts.delete');
    });
    Route::middleware('perm:users.view')->group(function () {
        Route::get('/roles', [Admin\RoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [Admin\RoleController::class, 'store'])->name('roles.store')->middleware('perm:users.create');
        Route::post('/roles/matrix', [Admin\RoleController::class, 'update'])->name('roles.update')->middleware('perm:users.edit');
        Route::delete('/roles/{role}', [Admin\RoleController::class, 'destroy'])->name('roles.destroy')->middleware('perm:users.delete');
        Route::resource('users', Admin\UserController::class)->except('show');
    });
    Route::middleware('perm:audit.view')->group(function () {
        Route::get('/audit', [Admin\AuditController::class, 'index'])->name('audit.index');
        Route::get('/audit/logins', [Admin\AuditController::class, 'logins'])->name('audit.logins');
    });
    Route::middleware('perm:system.view')->prefix('system')->name('system.')->group(function () {
        Route::get('/', [Admin\SystemController::class, 'index'])->name('index');
        Route::middleware('perm:system.run')->group(function () {
            Route::post('/run/{cmd}', [Admin\SystemController::class, 'run'])->name('run');
            Route::post('/backup', [Admin\SystemController::class, 'backup'])->name('backup');
            Route::get('/backup/{file}', [Admin\SystemController::class, 'download'])->name('backup.download');
            Route::delete('/backup/{file}', [Admin\SystemController::class, 'deleteBackup'])->name('backup.delete');
        });
    });

    // ---- Modules ----
    foreach (glob(__DIR__.'/modules/*.php') as $file) {
        require $file;
    }
});
