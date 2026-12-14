<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Frontend\Http\Controllers\DashboardController;
use Modules\Frontend\Http\Controllers\PerviewPaymentController;
use Modules\Frontend\Http\Controllers\API\TransactionController;
use Modules\Frontend\Http\Controllers\TvShowController;
use Modules\Frontend\Http\Controllers\Auth\OTPController;
use Modules\Frontend\Http\Controllers\PaymentController;

/*
    |--------------------------------------------------------------------------
    | API Routes
    |--------------------------------------------------------------------------
    |
    | Here is where you can register API routes for your application. These
    | routes are loaded by the RouteServiceProvider within a group which
    | is assigned the "api" middleware group. Enjoy building your API!
    |
*/



Route::get('pay-per-view-list', [PerviewPaymentController::class, 'PayPerViewList']);
Route::get('movies-pay-per-view', [DashboardController::class, 'moviePayperview']);
Route::get('videos-pay-per-view', [DashboardController::class, 'videosPayperview']);
Route::get('episodes-pay-per-view', [DashboardController::class, 'getEpisodesPayPerView']);


Route::get('ppv/movies', [PerviewPaymentController::class, 'moviePayPerViewList']);
Route::get('ppv/videos', [PerviewPaymentController::class, 'videoPayPerViewList']);
Route::get('ppv/episodes', [PerviewPaymentController::class, 'episodePayPerViewList']);


Route::get('web-continuewatch-list', [DashboardController::class, 'ContinuewatchList']);

Route::get('get-pinpopup/{id}', [DashboardController::class, 'getPinpopup']);

Route::get('v2/web-continuewatch-list', [DashboardController::class, 'ContinuewatchListV2']);
Route::get('v2/top-10-movie', [DashboardController::class, 'Top10MoviesV2']);

Route::post('save-payment-pay-per-view', [PerviewPaymentController::class, 'savePaymentPayperview']);
Route::post('start-date', [PerviewPaymentController::class, 'setStartDate']);
Route::get('/transaction-history', [TransactionController::class, 'transactionHistory'])->name('api.transaction-history');

Route::get('/check-episode-purchase', [TvShowController::class, 'checkEpisodePurchase'])->name('check.episode.purchase');
Route::get('/check-movie-purchase', [TvShowController::class, 'checkMoviePurchase'])->name('check.movie.purchase');

Route::post('/zwitch/payment-success', [PaymentController::class, 'zwitchPaymentSuccess']);

Route::post('/send-otp', [OTPController::class, 'sendOtp2'])->name('send.otp.custom');
Route::post('/verify-otp', [OTPController::class, 'verifyOtp2'])->name('verify.otp.custom');

Route::post('/payment/webhook/zwitch', action: [PaymentController::class, 'zwitchWebhookAPI']);
Route::post('/zwitch/init-payment', [PaymentController::class, 'ZwitchPaymentAPI']);

Route::post('/create-payment', [PaymentController::class, 'createPaymentzwitch']);
Route::post('/zwitch/webhook', [PaymentController::class, 'zwitchWebhook']);

Route::post('/zwitch/payment-status', [PaymentController::class, 'checkZwitchPaymentStatus']);

Route::post('/zwitch/payment-status-check', [PaymentController::class, 'checkUserSubscriptionZwitchAPI']);
Route::post('rocketpay/webhook', [PaymentController::class, 'rocketpayWebhook']);

Route::post('/payment/payu/init', [PaymentController::class, 'PayUPaymentApi']);
Route::post('/payment/payu/callback', [PaymentController::class, 'payuCallbackApi']);
Route::post('/payment/payu/generate-hash', [PaymentController::class, 'generatePayUHash']);



Route::prefix('rocketpay')->group(function () {
    Route::post('/mandate', [PaymentController::class, 'createRocketpayPayment'])->name('rocketpay.create');
    Route::post('/confirm', [PaymentController::class, 'confirmRocketpay']);
    Route::get('/mandate/{mandate_id}', [PaymentController::class, 'getRocketpayMandate']);
    Route::get('/installments/{mandate_id}', [PaymentController::class, 'checkRocketpayStatus']);
    Route::post('/installment/{mandate_id}', [PaymentController::class, 'createRocketpayInstallment']);
    Route::post('/installment/retry/{installment_id}', [PaymentController::class, 'retryRocketpayInstallment']);
    Route::post('/mandate/cancel/{mandate_id}', [PaymentController::class, 'cancelRocketpayMandate']);
    Route::post('/webhook', [PaymentController::class, 'rocketpayWebhook']);
});

Route::post('/sabpaisa/init-payment', [PaymentController::class, 'SabPaisaPaymentApi']);
Route::match(['GET', 'POST'], '/sabpaisa/success', [PaymentController::class, 'SabPaisaSuccessApi']);

Route::middleware(['web'])->group(function () {
    Route::post('/payglocal/callback', [\Modules\Frontend\Http\Controllers\PaymentController::class, 'handlePayGlocalSuccess']);
});

Route::post('/payglocal/init-payment', [PaymentController::class, 'PayGlocalPaymentApi']);
Route::match(['get', 'post'], '/payglocal/callback-api', [PaymentController::class, 'handlePayGlocalSuccessApi']);
