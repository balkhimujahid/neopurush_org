<?php

use App\Http\Controllers\Backend\BackendController;
use App\Http\Controllers\Backend\BackupController;
use App\Http\Controllers\Backend\SettingController;
use App\Http\Controllers\Backend\UserController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RolePermission;
use App\Http\Controllers\SearchController;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Backend\MobileSettingController;
use Modules\Setting\Http\Controllers\Backend\SettingsController;
use Modules\Frontend\Http\Controllers\FrontendController;
use App\Http\Controllers\Auth\WebQrLoginController;
use Modules\Frontend\Http\Controllers\PaymentController;
use GeoIp2\Database\Reader;
use Illuminate\Support\Facades\Cache;

Route::get('/toggle-sabpaisa', function () {

    $path = storage_path('app/sabpaisa.json');

    $data = json_decode(file_get_contents($path), true);

    $next = ($data['active'] ?? 'neo') === 'neo'
        ? 'zrow'
        : 'neo';

    file_put_contents($path, json_encode([
        'active' => $next
    ]), LOCK_EX);

    return "SabPaisa Active: " . strtoupper($next);

});

  
Route::get('/test-country', function () {

    $reader = new Reader(storage_path('app/geoip/IP2LOCATION-LITE-DB1.MMDB'));

    $ip = request()->ip();

    $record = $reader->country($ip);

    return [
        'ip' => $ip,
        'country' => $record->country->name,
        'countryCode' => $record->country->isoCode,
    ];
});

//Route::get('/test-cron', function () {
//    \Artisan::call('rocketpay:billing');
//    return "Cron executed";
//});

Route::get('/clear-cache', function () {
    Artisan::call('cache:clear');
    Artisan::call('config:clear');
    Artisan::call('route:clear');
    Artisan::call('view:clear');
    Artisan::call('optimize:clear');
    cache:
    flush();
    return 'Application cache cleared successfully!';
});

Route::get('/fix-permissions', function () {
    try {


        // Try creating the storage link
        Artisan::call('storage:link');

        return 'Permissions fixed and storage link created successfully!';
    } catch (\Exception $e) {
        return 'Error: ' . $e->getMessage();
    }
});


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Auth Routes
require __DIR__ . '/auth.php';


Route::group(['middleware' => ['checkInstallation']], function () {

    Route::get('/', [FrontendController::class, 'index'])->name('user.login');
    Route::get('/web-qr-status/{id}', [WebQrLoginController::class, 'checkStatus'])->name('web-qr-status');


    Route::group(['prefix' => 'app', ['middleware' => ['auth', 'admin']]], function () {
        // Language Switch
        Route::get('language/{language}', [LanguageController::class, 'switch'])->name('language.switch');
        Route::post('set-user-setting', [BackendController::class, 'setUserSetting'])->name('backend.setUserSetting');
        Route::post('check-in-trash', [SearchController::class, 'check_in_trash'])->name('check-in-trash');
        Route::group(['as' => 'backend.', 'middleware' => ['auth', 'admin']], function () {
            Route::post('update-player-id', [UserController::class, 'update_player_id'])->name('update-player-id');
            Route::get('get_search_data', [SearchController::class, 'get_search_data'])->name('get_search_data');

            // Sync Role & Permission
            Route::get('/permission-role', [RolePermission::class, 'index'])->name('permission-role.list')->middleware('password.confirm');
            Route::post('/permission-role/store/{role_id}', [RolePermission::class, 'store'])->name('permission-role.store');
            Route::get('/permission-role/reset/{role_id}', [RolePermission::class, 'reset_permission'])->name('permission-role.reset');
            // Role & Permissions Crud
            Route::resource('permission', PermissionController::class);
            Route::resource('role', RoleController::class);

            Route::group(['prefix' => 'module', 'as' => 'module.'], function () {
                Route::get('index_data', [ModuleController::class, 'index_data'])->name('index_data');
                Route::post('update-status/{id}', [ModuleController::class, 'update_status'])->name('update_status');
            });

            Route::resource('module', ModuleController::class);

            /*
          *
          *  Settings Routes
          *
          * ---------------------------------------------------------------------
          */
            Route::group(['middleware' => ['admin']], function () {
                Route::get('settings/{vue_capture?}', [SettingController::class, 'index'])->name('settings')->where('vue_capture', '^(?!storage).*$');
                Route::get('settings-data', [SettingController::class, 'index_data']);
                Route::post('settings', [SettingController::class, 'store'])->name('settings.store');
                // Route::post('setting-update', [SettingController::class, 'update'])->name('setting.update');
                Route::get('clear-cache', [SettingController::class, 'clear_cache'])->name('clear-cache');
                Route::post('verify-email', [SettingController::class, 'verify_email'])->name('verify-email');
            });

            /*
        *
        *  Notification Routes
        *
        * ---------------------------------------------------------------------
        */

            /*
        *
        *  Backup Routes
        *
        * ---------------------------------------------------------------------
        */
            Route::group(['prefix' => 'backups', 'as' => 'backups.'], function () {
                Route::get('/', [BackupController::class, 'index'])->name('index');
                Route::get('/create', [BackupController::class, 'create'])->name('create');
                Route::get('/download/{file_name}', [BackupController::class, 'download'])->name('download');
                Route::get('/delete/{file_name}', [BackupController::class, 'delete'])->name('delete');
            });
        });

        /*
    *
    * Backend Routes
    * These routes need view-backend permission
    * --------------------------------------------------------------------
    */
        Route::group(['as' => 'backend.', 'middleware' => ['auth', 'admin']], function () {

            Route::get('/dashboard', [BackendController::class, 'index'])->name('home');
            Route::get('/daterange', [BackendController::class, 'daterange'])->name('daterange');
            Route::get('google-auth', [BackendController::class, 'googleAuth'])->name('google-auth');
            Route::get('/get_revnue_chart_data/{type}', [BackendController::class, 'getRevenuechartData']);
            Route::get('/get_subscriber_chart_data/{type}', [BackendController::class, 'getSubscriberChartData']);
            Route::get('/get_genre_chart_data', [BackendController::class, 'getGenreChartData']);
            Route::get('/get_mostwatch_chart_data/{type}', [BackendController::class, 'getMostwatchChartData']);
            Route::get('/get_toprated_chart_data', [BackendController::class, 'getTopRatedChartData']);

            Route::group(['prefix' => ''], function () {

                /*
            *
            *  Users Routes
            *
            * ---------------------------------------------------------------------
            */
                Route::group(['prefix' => 'users', 'as' => 'users.'], function () {
                    Route::get('user-list', [UserController::class, 'user_list'])->name('user_list');
                    Route::get('emailConfirmationResend/{id}', [UserController::class, 'emailConfirmationResend'])->name('emailConfirmationResend');
                    Route::post('create-customer', [UserController::class, 'create_customer'])->name('create_customer');
                    Route::post('information', [UserController::class, 'update'])->name('information');
                    Route::post('change-password', [UserController::class, 'change_password'])->name('change_password');
                    Route::post('import', [UserController::class, 'import'])->name('import');
                    Route::get('download-sample', [UserController::class, 'downloadSample'])->name('download_sample');
                });
            });
            Route::get('my-profile/{vue_capture?}', [UserController::class, 'myProfile'])->name('my-profile')->where('vue_capture', '^(?!storage).*$');
            Route::get('my-info', [UserController::class, 'authData'])->name('authData');
            Route::post('my-profile/change-password', [UserController::class, 'change_password'])->name('change_password');
            Route::get('app-configuration', [App\Http\Controllers\Backend\API\SettingController::class, 'appConfiguraton']);
            Route::get('data-configuration', [App\Http\Controllers\Backend\API\SettingController::class, 'Configuraton']);


            Route::resource("mobile-setting", MobileSettingController::class);
            Route::group(['prefix' => 'mobile-setting', 'as' => 'mobile-setting.'], function () {
                Route::get('get-dropdown-value/{id}', [MobileSettingController::class, 'getDropdownValue'])->name('get-dropdown-value');

                Route::post('/mobile-setting/store', [MobileSettingController::class, 'store'])->name('storedata');
                Route::post('/mobile-setting/addnewrequest', [MobileSettingController::class, 'addNewRequest'])->name('addNewRequest');
                Route::post('/mobile-setting/addnewrequestsection', [MobileSettingController::class, 'addNewRequestSection'])->name('addNewRequestSection');
                Route::post('update-position', [MobileSettingController::class, 'updatePosition'])->name('update-position');
                Route::get('get-type-value/{slug}', [MobileSettingController::class, 'getTypeValue'])->name('get-type-value');
            });
        });

        Route::post('/auth/google', [SettingController::class, 'googleId']);
        Route::get('callback', [SettingController::class, 'handleGoogleCallback']);
        Route::post('/store-access-token', [SettingController::class, 'storeToken']);
        Route::get('google-key', [SettingController::class, 'googleKey']);
        Route::get('currencies_data', [SettingsController::class, 'getCurrencyData'])->name('backend.currencies.getCurrencyData');


        Route::group(['as' => 'backend.'], function () {
            Route::post('/clear-cache-config', function () {
                \Artisan::call('config:clear');
                \Artisan::call('cache:clear');
                return response()->json(['message' => 'Cache and Config cleared']);
            })->name('config_clear');
        });
    });

    Route::middleware(['web'])->group(function () {
        // Public routes
        Route::get('login', 'Auth\LoginController@showLoginForm')->name('login');
        Route::post('login', 'Auth\LoginController@login');

        // Protected routes with auth
        Route::middleware(['auth'])->group(function () {
            Route::post('logout', 'Auth\LoginController@logout')->name('logout');
            // Other protected routes...
        });
    });
});

Route::get('/zwitch/checkout/{token}', function ($token) {
    return view('zwitch.checkout', [
        'token' => $token,
        'accessKey' => setting('zwitch_publickey'),
        'state' => request('state')
    ]);
});

Route::get(
    '/zwitch/payment-success',
    [PaymentController::class, 'zwitchPaymentSuccess']
);

Route::get('/payment-success', [PaymentController::class, 'ZwithAPISuccess']);

Route::get('/redirect/zwitch', function () {
    return view('zwitch.zwitch-success-redirect');
})->name('zredirect');
