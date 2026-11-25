<?php

namespace Modules\Frontend\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Entertainment\Models\Entertainment;
use Modules\Episode\Models\Episode;
use Modules\Frontend\Models\PayPerView;
use Modules\Season\Models\Season;
use Illuminate\Support\Facades\Http;
use Stripe\StripeClient;
use Illuminate\Support\Facades\Auth;
use Modules\Frontend\Models\PayperviewTransaction;
use Modules\Video\Models\Video;
use Modules\Entertainment\Transformers\MoviesResource;
use Modules\Entertainment\Transformers\TvshowResource;
use Modules\Video\Transformers\VideoResource;
use Modules\Entertainment\Transformers\SeasonResource;
use Modules\Entertainment\Transformers\EpisodeResource;
use Modules\Entertainment\Transformers\MoviesResourceV3;
use Modules\Entertainment\Transformers\TvshowResourceV3;
use Modules\Video\Transformers\VideoResourceV3;
use Modules\Entertainment\Transformers\SeasonResourceV3;
use Modules\Entertainment\Transformers\EpisodeResourceV3;
use Modules\Video\Transformers\Backend\VideoResourceV3 as BackendVideoResourceV3;
use Modules\Entertainment\Transformers\Backend\EpisodeResourceV3 as BackendEpisodeResourceV3;
use Carbon\Carbon;
use Modules\Entertainment\Transformers\MoviesResourceV2;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Entertainment\Models\Watchlist;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Modules\Subscriptions\Models\Subscription;
use Modules\NotificationTemplate\Jobs\SendBulkNotification;
use Modules\Entertainment\Transformers\Backend\CommonContentResourceV3;

class PerviewPaymentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('frontend::index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('frontend::create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        //
    }

    /**
     * Show the specified resource.
     */
    public function show($id)
    {
        return view('frontend::show');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        return view('frontend::edit');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id): RedirectResponse
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        //
    }

    public function PayPerViewForm(Request $request)
    {

        if (!Auth::check()) {
            return redirect()->route('login');
        }
        if ($request->type == 'video') {
            $data = Video::findOrFail($request->id);
            $data->type = 'video';
        } else if ($request->type == 'episode') {
            $data = Episode::findOrFail($request->id);
            $data->type = 'episode';
        } else if ($request->type == 'season') {
            $data = Season::findOrFail($request->id);
            $data->type = 'season';
        } else {
            $data = Entertainment::findOrFail($request->id);
        }

        return view('frontend::perviewpayment', compact('data'));
    }

    public function processPayment(Request $request)
    {
        $paymentMethod = $request->input('payment_method');
        $price = $request->input('price');
        // dd($price);
        $paymentHandlers = [
            'stripe' => 'StripePayment',
            'razorpay' => 'RazorpayPayment',
            'paystack' => 'PaystackPayment',
            'paypal' => 'PayPalPayment',
            'flutterwave' => 'FlutterwavePayment',
            'cinet' => 'CinetPayment',
            'cashfree' => 'CashfreePayment',
            'zwitch' => 'ZwitchPayment',
            'sadad' => 'SadadPayment',
            'airtel' => 'AirtelPayment',
            'phonepe' => 'PhonePePayment',
            'midtrans' => 'MidtransPayment',
        ];

        if (array_key_exists($paymentMethod, $paymentHandlers)) {
            return $this->{$paymentHandlers[$paymentMethod]}($request, $price);
        }

        return redirect()->back()->withErrors('Invalid payment method.');
    }

    protected function StripePayment(Request $request)
    {
        $baseURL = env('APP_URL');
        $stripe_secret_key = GetpaymentMethod('stripe_secretkey');
        $currency = GetcurrentCurrency();

        $stripe = new \Stripe\StripeClient($stripe_secret_key);
        $price = $request->input('price');

        $currenciesWithoutCents = ['XAF', 'XOF', 'JPY', 'KRW'];
        $priceInCents = in_array(strtoupper($currency), $currenciesWithoutCents) ? $price : (int)round($price * 100);

        try {
            $checkout_session = $stripe->checkout->sessions->create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => $currency,
                        'product_data' => [
                            'name' => 'Pay Per View',
                        ],
                        'unit_amount' => $priceInCents,
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'metadata' => [
                    'movie_id' => $request->input('movie_id'),
                    'type' => $request->input('type'),
                    'access_duration' => $request->input('access_duration'),
                    'available_for' => $request->input('available_for'),
                    'discount' => $request->input('discount'),
                ],
                'success_url' => $baseURL . '/payment/success/pay-per-view?gateway=stripe&session_id={CHECKOUT_SESSION_ID}'
            ]);

            return response()->json(['redirect' => $checkout_session->url]);
        } catch (\Stripe\Exception\InvalidRequestException $e) {
            $errorMessage = $e->getMessage();
            if (strpos($errorMessage, "must convert to at least") !== false) {
                $errorMessage = "The amount entered is too low to process a payment. Please increase the amount and try again.";
            }
            return response()->json(['error' => $errorMessage], 400);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Something went wrong. Please try again later.'], 500);
        }
    }

    protected function PaystackPayment(Request $request)
    {
        try {
            $baseURL = env('APP_URL');
            $paystackSecretKey = GetpaymentMethod('paystack_secretkey');
            $price = $request->input('price');
            $priceInKobo = $price * 100;

            $callbackUrl = $baseURL . '/payment/success/pay-per-view?' . http_build_query([
                'gateway' => 'paystack',
                'movie_id' => $request->input('movie_id'),
                'type' => $request->input('type'),
                'access_duration' => $request->input('access_duration'),
                'available_for' => $request->input('available_for'),
                'discount' => $request->input('discount'),
            ]);

            $currency=GetcurrentCurrency();
            $formattedCurrency = strtoupper($currency);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $paystackSecretKey,
                'Content-Type' => 'application/json',
            ])->post('https://api.paystack.co/transaction/initialize', [
                'email' => auth()->user()->email,
                'amount' => $priceInKobo,
                'currency' => $formattedCurrency,
                'callback_url' => $callbackUrl,
                'metadata' => [
                    'movie_id' => $request->input('movie_id'),
                    'type' => $request->input('type'),
                    'access_duration' => $request->input('access_duration'),
                    'available_for' => $request->input('available_for'),
                    'discount' => $request->input('discount'),
                ],
            ]);

            $responseBody = $response->json();

            if ($responseBody['status']) {
                return response()->json([
                    'success' => true,
                    'authorization_url' => $responseBody['data']['authorization_url']
                ]);
            }

            return response()->json([
                'success' => false,
                'error' => __('messages.something_wrong_choose_another')
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    protected function ZwitchPayment(Request $request, $price)
    {
        $zwitchAccessKey = setting('zwitch_publickey');
        $zwitchSecretKey = setting('zwitch_secretkey');

        $layerPublicKey = setting('zwitch_publickey');

        $tranId = bin2hex(random_bytes(6));
        $plan_id = $request->plan_id;
        $promotion_id = $request->promotion_id;
        $amount = round($price, 2);

        $payload = [
            "amount" => $amount,
            "currency" => "INR",
            "name" => auth()->user()->name ?? 'Customer',
            "email_id" => auth()->user()->email ?? 'test@gmail.com',
            "contact_number" => auth()->user()->phone ?? '9999999999',
            "mtx" => $tranId,
        ];

        $headers = [
            "Content-Type" => "application/json",
            "Authorization" => "Bearer {$zwitchAccessKey}:{$zwitchSecretKey}",
            "X-O-VERSION" => "2022-09-01",
        ];

        $baseUrl = "https://api.zwitch.io/v1/pg";

        $res = Http::withoutVerifying()
            ->withHeaders($headers)
            ->post($baseUrl . "/payment_token", $payload);

        Log::info("Zwitch RESPONSE", [
            "status" => $res->status(),
            "body" => $res->json()
        ]);

        if (!$res->successful()) {
            return response()->json([
                "error" => true,
                "zwitch" => $res->json()
            ], 400);
        }

        $data = $res->json();
        return response()->json([
            "token_id" => $data['id'],
            "tran_id" => $tranId,
            "amount" => $amount,
            "accesskey" => $layerPublicKey,
            "plan_id" => $plan_id,
            "promotion_id" => $promotion_id
        ]);
    }

    public function ZwitchPaymentAPI(Request $request)
    {
        $accessKey = setting('zwitch_publickey');
        $secretKey = setting('zwitch_secretkey');

        //  AMOUNT MUST BE IN PAISE
        $amountPaise = round($request->amount,2);

        $tranId = uniqid('txn_');
        $state = encrypt([
                    'user_id'       => $request->user_id,
                    'plan_id'       => $request->plan_id,
                    'promotion_id'  => $request->promotion_id,
                    'amount'        => $request->amount, // rupees, for DB only
                ]);
                $payload = [
            "amount"   => $amountPaise,
            "currency" => "INR",
            "name"     => $request->name ?? 'Customer',
            "email_id" => $request->email ?? 'test@example.com',
            "contact_number" => $request->phone ?? '9999999999',
            "mtx"      => $tranId,
            "return_url" => 'lilotv://payment-success',
        ];

        $headers = [
            "Content-Type"  => "application/json",
            "Authorization" => "Bearer {$accessKey}:{$secretKey}",
            "X-O-VERSION"   => "2022-09-01",
        ];

        //  SAME ENDPOINT AS WEBSITE FLOW
        $res = Http::withoutVerifying()
            ->withHeaders($headers)
            ->post("https://icp-api.bankopen.co/api/payment_token", $payload);

        if (!$res->successful()) {
            return response()->json([
                "success" => false,
                "zwitch_error" => $res->json()
            ], 400);
        }

        $token = $res->json()['id'];

        
        return response()->json([
            "success"      => true,
            "redirect_url" => url("/zwitch/checkout/{$token}?state={$state}")
        ]);
    }

    public function ZwithAPISuccess()
    {
           
    }

    public function zwitchPaymentSuccess(Request $request)
    {
        try {
            $data = decrypt($request->state);

            $user_id         = $data['user_id']         ?? null;
            $movie_id        = $data['movie_id']        ?? null;
            $type            = $data['type']            ?? null;
            $access_duration = $data['access_duration'] ?? null;
            $available_for   = $data['available_for']   ?? null;
            $discount        = $data['discount']        ?? null;
            $amount          = $data['amount']          ?? 0;
            $payment_id      = $request->payment_id;

            if (!$user_id || !$movie_id || !$payment_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Missing required parameters'
                ], 400);
            }

            // FIX: Auth as this user for handlePaymentSuccess
            Auth::loginUsingId($user_id);

            // FIX: PayPerView create karo, subscription nahi
            return $this->handlePaymentSuccess(
                $amount,
                'zwitch',
                $payment_id,
                $movie_id,
                $type,
                $access_duration,
                $available_for,
                $discount
            );

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error'   => $e->getMessage()
            ], 500);
        }
    }
  
    public function checkUserSubscriptionZwitchAPI(Request $request)
    {
        $userId = $request->user_id;

        $user = DB::table('users')
                    ->where('id', $userId)
                    ->where('is_subscribe', 1)
                    ->first();

        if ($user) {
            return response()->json([
                'status' => true,
                'message' => 'User is subscribed',
                'data' => $userId
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'User is not subscribed'
            ], 200);
        }
    }
  
    protected function CashfreePayment(Request $request, $price)
    {
        try {

            $clientId = GetpaymentMethod('cashfree_publickey');
            $clientSecret = GetpaymentMethod('cashfree_secretkey');
            $mode = GetpaymentMethod('cashfree_mode') ?? 'production';

            // Cashfree URLs based on mode
            $baseUrl = $mode === "production"
                ? "https://api.cashfree.com/pg/orders"
                : "https://sandbox.cashfree.com/pg/orders";

            $plan_id = $request->input('plan_id');
            $promotion_id = $request->input('promotion_id');

            $currency = GetcurrentCurrency();
            $formattedCurrency = strtoupper(strtolower($currency));
            $amount = (float) $price;

            $appOrderId = "CF_" . uniqid();

            $user = auth()->user();
            if (!$user) {
                // For testing from Postman
                $user = (object) [
                    'id' => 'guest',
                    'email' => 'guest@example.com',
                    'phone' => '9999999999',
                    'name' => 'Guest User'
                ];
            }
            $phone = $user->phone ?? '9999999999';  

            $payload = [
                "order_id" => $appOrderId,
                "order_amount" => $amount,
                "order_currency" => "INR",
                "order_note" => "Subscription Payment",

                "customer_details" => [
                    "customer_id" => (string) $user->id ?? 'guest',
                    "customer_email" => $user->email ?? 'nomail@example.com',
                    "customer_phone" => $phone,
                    "customer_name" => $user->name ?? 'No Name',
                ],

                "order_meta" => [
                    "return_url" => route('payment.success') . "?gateway=cashfree&order_id={order_id}&plan_id={$plan_id}",
                    "notify_url" => url('/payment/cashfree/webhook'),
                ],
            ];

            $response = Http::withoutVerifying()
                ->withHeaders([
                    'x-client-id' => $clientId,
                    'x-client-secret' => $clientSecret,
                    'x-api-version' => '2023-08-01',
                    'Content-Type' => 'application/json',
                ])
                ->post($baseUrl, $payload);

            $body = $response->json();

            if ($response->failed() || empty($body['payment_session_id'])) {
                throw new \Exception($body['message'] ?? "Unable to create Cashfree order");
            }

            return response()->json([
                'payment_session_id' => $body['payment_session_id'],
                'cf_order_id' => $body['cf_order_id'],
                'plan_id' => $plan_id,
                'promotion_id' => $promotion_id,
                'success_url' => route('payment.success'),
                'prefill' => [
                    'name' => $user->name ?? '',
                    'email' => $user->email ?? '',
                    'contact' => $phone,
                ],
                'mode' => $mode,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => "Cashfree Error: " . $e->getMessage()
            ], 400);
        }
    }
    
    public function createCashfreeOrder(Request $request)
    {
    try {
        Log::info("Cashfree Order Init Started");

        // MODE (sandbox / production)
         $clientId = GetpaymentMethod('cashfree_publickey');
            $clientSecret = GetpaymentMethod('cashfree_secretkey');
            $mode = GetpaymentMethod('cashfree_mode') ?? 'production';

            // Cashfree URLs based on mode
            $baseUrl = $mode === "production"
                ? "https://api.cashfree.com/pg/orders"
                : "https://sandbox.cashfree.com/pg/orders";

        Log::info("Mode & Keys", [
            "mode" => $mode,
            "clientId" => $clientId,
        ]);

        // Inputs
        $price = $request->price;
        $plan_id = $request->plan_id;
        $promotion_id = $request->promotion_id;

        Log::info("Inputs", compact('price', 'plan_id', 'promotion_id'));

        // Create unique CF Order ID
        $appOrderId = "CF_" . time();

        // User (guest fallback)
        $user = auth()->user() ?? (object) [
            "id" => "guest",
            "email" => "guest@example.com",
            "phone" => "9999999999",
            "name" => "Guest User"
        ];

        // Payload (same as Node.js)
        $payload = [
            "order_id" => $appOrderId,
            "order_amount" => $price,
            "order_currency" => "INR",

            "customer_details" => [
                "customer_id" => (string)$user->id,
                "customer_email" => $user->email,
                "customer_phone" => $user->phone,
                "customer_name" => $user->name,
            ],

            "order_meta" => [
                "return_url" => route('payment.success') . "?gateway=cashfree&order_id={$appOrderId}&plan_id={$plan_id}",
                "notify_url" => url('/payment/cashfree/webhook'),
            ],
        ];

        Log::info("Payload", $payload);

        // API Request
        $response = Http::withHeaders([
            "Content-Type"   => "application/json",
            "x-client-id"    => $clientId,
            "x-client-secret"=> $clientSecret,
            "x-api-version"  => "2025-01-01",
        ])->post($baseUrl, $payload);

        Log::info("CF Raw Response", [
            "status" => $response->status(),
            "body"   => $response->json(),
        ]);

        $body = $response->json();

        // Validation
        if (!$response->successful() || empty($body['payment_session_id'])) {
            Log::error("Cashfree Order Failed", $body);
            return response()->json([
                "error" => "Cashfree order creation failed",
                "details" => $body
            ], 500);
        }

        Log::info("Cashfree Order Success", [
            "cf_order_id" => $body['cf_order_id']
        ]);

        // Final Response (Same as Node.js)
        return response()->json([
            "payment_session_id" => $body['payment_session_id'],
            "cf_order_id" => $body['cf_order_id'],
            "plan_id" => $plan_id,
            "promotion_id" => $promotion_id,
            "mode" => $mode,
        ]);

    } catch (\Exception $e) {
        Log::error("Cashfree Exception", [
            "error" => $e->getMessage(),
            "line" => $e->getLine(),
            "file" => $e->getFile()
        ]);

        return response()->json([
            "error" => "Cashfree Error: " . $e->getMessage()
        ], 500);
    }
    }
  
    protected function RazorpayPayment(Request $request, $price)
    {
        $baseURL = env('APP_URL');
        $razorpayKey = GetpaymentMethod('razorpay_publickey');
        $razorpaySecret = GetpaymentMethod('razorpay_secretkey');
        $plan_id = $request->input('plan_id');
        $currency = GetcurrentCurrency();
        $supportedCurrencies = ['INR', 'USD', 'EUR', 'GBP', 'SGD', 'AED'];
        $formattedCurrency = strtoupper($currency);

        $api = new \Razorpay\Api\Api($razorpayKey, $razorpaySecret);

        try {
            if (!in_array($formattedCurrency, $supportedCurrencies)) {
                $formattedCurrency = 'INR';
                $price = $price;
            }
            $amount = $price * 100;

            $order = $api->order->create([
                'receipt' => 'order_' . time(),
                'amount' => $amount,
                'currency' => $formattedCurrency,
                'payment_capture' => 1
            ]);

            session(['razorpay_order_id' => $order['id']]);

            return response()->json([
                'key' => $razorpayKey,
                'amount' => $amount,
                'currency' => $formattedCurrency,
                'name' => config('app.name'),
                'description' => 'Pay Per View Payment',
                'plan_id' => $plan_id,
                'order_id' => $order['id'],
                'success_url' => route('payperview.payment.success', [
                    'movie_id' => $request->movie_id,
                    'type' => $request->type,
                    'access_duration' => $request->access_duration,
                    'available_for' => $request->available_for,
                    'discount' => $request->discount,
                    'plan_id' => $request->plan_id,
                ]),
                'prefill' => [
                    'name' => auth()->user()->name ?? '',
                    'email' => auth()->user()->email ?? '',
                    'contact' => auth()->user()->phone ?? ''
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Currency not supported. Please try with INR or contact support.',
                'details' => $e->getMessage()
            ], 400);
        }
    }

    protected function FlutterwavePayment(Request $request)
    {
        try {
            $baseURL = env('APP_URL');
            $flutterwavePublicKey = GetpaymentMethod('flutterwave_publickey');
            $price = $request->input('price');

            $txRef = 'PPV_' . uniqid() . '_' . time();

            $callbackUrl = $baseURL . '/payment/success/pay-per-view?' . http_build_query([
                'gateway' => 'flutterwave',
                'movie_id' => $request->input('movie_id'),
                'type' => $request->input('type'),
                'access_duration' => $request->input('access_duration'),
                'available_for' => $request->input('available_for'),
                'discount' => $request->input('discount'),
            ]);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'public_key' => $flutterwavePublicKey,
                    'tx_ref' => $txRef,
                    'amount' => $price,
                    'currency' => 'NGN',
                    'payment_options' => 'card,banktransfer',
                    'customer' => [
                        'email' => auth()->user()->email,
                        'name' => auth()->user()->name,
                        'phonenumber' => auth()->user()->phone ?? ''
                    ],
                    'customizations' => [
                        'title' => config('app.name') . ' - Pay Per View',
                        'description' => 'Payment for Pay Per View content',
                        'logo' => asset('images/logo.png')
                    ],
                    'redirect_url' => $callbackUrl
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    protected function PayPalPayment(Request $request)
    {
        try {
            $baseURL = env('APP_URL');
            $paypalClientId = GetpaymentMethod('paypal_clientid');

            if (!$paypalClientId) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'PayPal client ID is not configured'
                ], 400);
            }

            $price = $request->input('price');

            return response()->json([
                'status' => 'success',
                'data' => [
                    'client_id' => $paypalClientId,
                    'currency' => 'USD',
                    'amount' => $price,
                    'return_url' => $baseURL . '/payment/success/pay-per-view?' . http_build_query([
                        'gateway' => 'paypal',
                        'movie_id' => $request->input('movie_id'),
                        'type' => $request->input('type'),
                        'access_duration' => $request->input('access_duration'),
                        'discount' => $request->input('discount'),
                    ])
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function paymentSuccess(Request $request)
    {
        $gateway = $request->input('gateway');

        switch ($gateway) {
            case 'stripe':
                return $this->handleStripeSuccess($request);
            case 'razorpay':
                return $this->handleRazorpaySuccess($request);
            case 'paystack':
                return $this->handlePaystackSuccess($request);
            case 'paypal':
                return $this->handlePayPalSuccess($request);
            case 'flutterwave':
                return $this->handleFlutterwaveSuccess($request);
            case 'cashfree':
                return $this->handleCashfreeSuccess($request);
            case 'zwitch':
                return $this->handleZwitchSuccess($request);
            case 'cinet':
                return $this->handleCinetSuccess($request);
            case 'sadad':
                return $this->handleSadadSuccess($request);
            case 'airtel':
                return $this->handleAirtelSuccess($request);
            case 'phonepe':
                return $this->handlePhonePeSuccess($request);
            case 'midtrans':
                return $this->MidtransPayment($request);
            default:
                return redirect('/')->with('error', 'Invalid payment gateway.');
        }
    }

    protected function handlePaymentSuccess($amount, $payment_type, $transaction_id, $movie_id = null, $type = null, $access_duration = null, $available_for = null, $discount = null)
    {
        $user = Auth::user();

        if ($type == 'movie') {
            $movie = Entertainment::find($movie_id);
        } else if ($type == 'tvshow') {
            $movie = Entertainment::find($movie_id);
        } else if ($type == 'video') {
            $movie = Video::find($movie_id);
        } else if ($type == 'episode') {
            $movie = Episode::find($movie_id);
        } else if ($type == 'season') {
            $movie = season::find($movie_id);
        }


        $viewExpiry = now()->addDays((int)$available_for ?? 48); // default to 48 hours if not provide
        $payperview = PayPerView::create([
            'user_id' => $user->id,
            'movie_id' => $movie_id,
            'type' => $type,
            'content_price' => $movie->price,
            'price' => $amount,
            'discount_percentage' => $discount,
            'view_expiry_date' => $viewExpiry,
            'access_duration' => $access_duration,
            'available_for' => $available_for,
        ]);


        PayperviewTransaction::create([
            'user_id' => auth()->id(),
            'amount' => $amount,
            'payment_type' => $payment_type,
            'payment_status' => 'paid',
            'transaction_id' => $transaction_id,
            'pay_per_view_id' => $payperview->id,
        ]);


        // sendNotification([
        //     'notification_type' => $movie->purchase_type == 'rental' ? 'rent_video' : 'purchase_video',
        //     'user_id' => $user->id,
        //     'movie_id' => $movie_id,
        //     'id' =>$payperview->id,
        //     'user_name' => $user->full_name,
        //     'name' => $movie->name ?? 'Video',
        //     'content_type' => $type,
        //     'status' => 'success',
        //     'amount' => $amount,
        //     'notification_group' => 'pay_per_view',
        //     'start_date' => now()->toDateString(),
        //     'end_date' => $viewExpiry->toDateString(),
        // ]);

        sendNotification([
            'notification_type' => $movie->purchase_type == 'rental' ? 'rent_video' : 'purchase_video',
            'id' =>$payperview->id,
            'content_id' => $movie_id,
            'content_type' => $type,
            'name' => $movie->name ?? 'Video',
            'notification_group' => 'pay_per_view',
            'content_type' => $type,
            'user_id' => $user->id,
            'user_name' => $user->full_name,
            'start_date' => now()->toDateString(),
            'end_date' => $viewExpiry->toDateString(),
            'amount' => $amount,
            'transaction_id' => $transaction_id,
            'payment_type' => $payment_type,
            'payment_status' => 'paid',
        ]);

        return redirect('/')->with([
            'purchase_success' => 'Payment completed successfully!',
            'movie_name' => $movie->name ?? 'Video',
            'view_expiry' => $viewExpiry->format('j F, Y') // e.g., "3 March, 2024"
        ]);
    }


    protected function handleStripeSuccess(Request $request)
    {
        $sessionId = $request->input('session_id');
        $stripe_secret_key = GetpaymentMethod('stripe_secretkey');
        $stripe = new StripeClient($stripe_secret_key);

        try {
            $session = $stripe->checkout->sessions->retrieve($sessionId);
            return $this->handlePaymentSuccess($session->amount_total / 100, 'stripe', $session->payment_intent, $session->metadata->movie_id, $session->metadata->type, $session->metadata->access_duration, $session->metadata->available_for, $session->metadata->discount);
        } catch (\Exception $e) {
            return redirect('/')->with('error', 'Payment failed: ' . $e->getMessage());
        }
    }

    protected function handleRazorpaySuccess(Request $request)
    {
        $paymentId = $request->input('razorpay_payment_id');
        $razorpayKey = GetpaymentMethod('razorpay_publickey');
        $razorpaySecret = GetpaymentMethod('razorpay_secretkey');

        if (empty($razorpayKey) || empty($razorpaySecret) || empty($paymentId)) {
            return redirect('/')->with('error', 'Missing required payment information.');
        }

        try {
            $api = new \Razorpay\Api\Api($razorpayKey, $razorpaySecret);
            $payment = $api->payment->fetch($paymentId);

            // Capture payment if authorized
            if ($payment['status'] === 'authorized') {
                $payment = $payment->capture([
                    'amount' => $payment['amount'],
                    'currency' => $payment['currency'],
                ]);
            }

            if ($payment['status'] === 'captured') {
                return $this->handlePaymentSuccess(
                    $payment['amount'] / 100,
                    'razorpay',
                    $paymentId,
                    $request->input('movie_id'),
                    $request->input('type'),
                    $request->input('access_duration'),
                    $request->input('available_for'),
                    $request->input('discount')
                );
            }

            return redirect('/')->with('error', 'Payment verification failed. Status: ' . $payment['status']);
        } catch (\Exception $e) {
            return redirect('/')->with('error', 'Payment processing error: ' . $e->getMessage());
        }
    }

    protected function handleZwitchSuccess(Request $request)
    {
        $paymentId = $request->layer_payment_id;

        $headers = [
            "Content-Type"  => "application/json",
            "Authorization" => "Bearer " . GetpaymentMethod('zwitch_publickey') . ":" . GetpaymentMethod('zwitch_secretkey'),
            "X-O-VERSION"   => "2022-09-01",
        ];

        $res = Http::withoutVerifying()
            ->withHeaders($headers)
            ->get("https://api.zwitch.io/v1/pg/payment/" . $paymentId);

        if (!$res->successful()) {
            return redirect('/')->with('error', 'Zwitch verification failed');
        }

        $data   = $res->json();
        $status = strtolower($data['status'] ?? 'failed');

        if (in_array($status, ['authorized', 'captured'])) {
            return $this->handlePaymentSuccess(
                ($data['amount'] ?? 0) / 100,           // ✅ paise → rupees
                'zwitch',
                $paymentId,
                $request->input('movie_id'),             // ✅ frontend se aa raha
                $request->input('type'),
                $request->input('access_duration'),
                $request->input('available_for'),
                $request->input('discount')
            );
        }

        return redirect('/')->with('error', 'Payment failed or pending');
    }

    public function zwitchWebhookAPI(Request $request)
    {
        $payload = $request->all();
        Log::info('Zwitch Webhook', $payload);

        if (($payload['status'] ?? null) !== 'success') {
            return response()->json(['message' => 'Ignored'], 200);
        }

        $referenceId = $payload['reference_id'] ?? null;
        $plan_id = $payload['metadata']['plan_id'] ?? null;
        $promotion_id = $payload['metadata']['promotion_id'] ?? null;
        $amount = ($payload['amount'] ?? 0) / 100;

        if (!$referenceId || !$plan_id) {
            Log::error('Invalid Zwitch webhook payload', $payload);
            return response()->json(['message' => 'Invalid payload'], 400);
        }

        // 🔐 Idempotency check
        if (
            SubscriptionTransactions::where('transaction_id', $referenceId)
                ->where('payment_type', 'zwitch')
                ->exists()
        ) {
            return response()->json(['message' => 'Already processed'], 200);
        }

        $this->handlePaymentSuccess(
            $plan_id,
            $amount,
            'zwitch',
            $referenceId,
            $promotion_id
        );

        return response()->json(['message' => 'OK'], 200);
    }

    protected function handleCashfreeSuccess(Request $request)
    {
        try {
            $orderId = $request->input('order_id');
            $plan_id = $request->input('plan_id');

            if (!$orderId) {
                return redirect('/')->with('error', 'Cashfree Order ID missing.');
            }

            $clientId = GetpaymentMethod('cashfree_publickey');
            $clientSecret = GetpaymentMethod('cashfree_secretkey');
            $mode = GetpaymentMethod('cashfree_mode') ?? 'production';

            // BASE URL
            $baseUrl = $mode === "production"
                ? "https://api.cashfree.com/pg/orders/"
                : "https://sandbox.cashfree.com/pg/orders/";

            $response = Http::withoutVerifying()
                ->withHeaders([
                    "x-client-id" => $clientId,
                    "x-client-secret" => $clientSecret,
                    "x-api-version" => "2023-08-01",
                ])
                ->get($baseUrl . $orderId . "/payments");

            $data = $response->json();

            if (!isset($data[0])) {
                return redirect('/')->with('error', 'Unable to verify Cashfree payment.');
            }

            $payment = $data[0];

            // SUCCESS?
            if ($payment['payment_status'] === 'SUCCESS') {

                return $this->handlePaymentSuccess(
                    $plan_id,
                    $payment['payment_amount'],
                    'cashfree',
                    $payment['cf_payment_id']
                );
            }

            // FAILED
            return redirect('/')->with('error', 'Payment failed: ' . $payment['payment_status']);

        } catch (\Exception $e) {
            return redirect('/')->with('error', 'Cashfree Error: ' . $e->getMessage());
        }
    }
  
    protected function handlePaystackSuccess(Request $request)
    {
        $reference = $request->input('reference');
        $paystackSecretKey = GetpaymentMethod('paystack_secretkey');

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $paystackSecretKey,
            ])->get("https://api.paystack.co/transaction/verify/{$reference}");

            $responseBody = $response->json();

            if ($responseBody['status'] && isset($responseBody['data']['amount'])) {
                $movie_id = $request->query('movie_id');
                $type = $request->query('type');
                $access_duration = $request->query('access_duration');
                $available_for = $request->query('available_for');
                $discount = $request->query('discount');

                if (!$movie_id) {
                    throw new \Exception('Movie ID is required');
                }

                return $this->handlePaymentSuccess(
                    $responseBody['data']['amount'] / 100,
                    'paystack',
                    $responseBody['data']['reference'],
                    $movie_id,
                    $type,
                    $access_duration,
                    $available_for,
                    $discount
                );
            }

            return redirect('/')->with('error', __('messages.payment_verification_failed'));
        } catch (\Exception $e) {
            return redirect('/')->with('error', 'Payment verification failed: ' . $e->getMessage());
        }
    }

    protected function handleFlutterwaveSuccess(Request $request)
    {
        try {
            $flutterwaveSecretKey = GetpaymentMethod('flutterwave_secretkey');
            $transactionId = $request->input('transaction_id');

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $flutterwaveSecretKey,
            ])->get("https://api.flutterwave.com/v3/transactions/{$transactionId}/verify");

            $responseData = $response->json();

            if ($responseData['status'] === 'success' && $responseData['data']['status'] === 'successful') {
                return $this->handlePaymentSuccess(
                    $responseData['data']['amount'],
                    'flutterwave',
                    $responseData['data']['id'],
                    $request->query('movie_id'),
                    $request->query('type'),
                    $request->query('access_duration'),
                    $request->query('available_for'),
                    $request->query('discount')
                );
            }

            throw new \Exception('Payment verification failed');
        } catch (\Exception $e) {
            return redirect('/')->with('error', 'Payment verification failed: ' . $e->getMessage());
        }
    }

    protected function handlePayPalSuccess(Request $request)
    {
        try {
            $paypalClientId = GetpaymentMethod('paypal_clientid');
            $paypalSecret = GetpaymentMethod('paypal_secretkey');
            $paypalOrderId = $request->input('orderID');

            if (!$paypalClientId || !$paypalSecret || !$paypalOrderId) {
                throw new \Exception('Missing PayPal credentials or order ID.');
            }

            $apiBase = 'https://api-m.sandbox.paypal.com';

            $accessToken = Http::withBasicAuth($paypalClientId, $paypalSecret)
                ->asForm()
                ->post("$apiBase/v1/oauth2/token", ['grant_type' => 'client_credentials'])
                ->json()['access_token'] ?? null;

            if (!$accessToken) {
                throw new \Exception('Could not retrieve PayPal access token.');
            }

            $orderData = Http::withToken($accessToken)
                ->get("$apiBase/v2/checkout/orders/$paypalOrderId")
                ->json();

            if ($orderData['status'] !== 'COMPLETED') {
                throw new \Exception("Payment status is {$orderData['status']}.");
            }

            $amount = $orderData['purchase_units'][0]['amount']['value'];
            $availableFor = $request->query('available_for') ?? 48;

            return $this->handlePaymentSuccess(
                $amount,
                'paypal',
                $paypalOrderId,
                $request->query('movie_id'),
                $request->query('type'),
                $request->query('access_duration'),
                $availableFor,
                $request->query('discount')
            );
        } catch (\Exception $e) {
            $message = app()->environment('production')
                ? 'Payment verification failed. Please contact support.'
                : 'Payment verification failed: ' . $e->getMessage();

            return redirect('/')->with('error', $message);
        }
    }


    public function savePaymentPayperview(Request $request)
    {
        $userId = $request->user_id ?? auth()->user()->id;
        $user = User::find($userId);
        $accessDuration = $request->input('available_for', 48); // default to 48 hours
        $viewExpiry = now()->addDays((int) $accessDuration);

        if ($request->type == 'movie') {
            $movie = Entertainment::find($request->movie_id);
        } else if ($request->type == 'tvshow') {
            $movie = Entertainment::find($request->movie_id);
        } else if ($request->type == 'video') {
            $movie = Video::find($request->movie_id);
        } else if ($request->type == 'episode') {
            $movie = Episode::find($request->movie_id);
        } else if ($request->type == 'season') {
            $movie = season::find($request->movie_id);
        }

        // Update or create the PayPerView record
        $payperview = PayPerView::create(
            [
                'user_id' => $userId,
                'movie_id' => $request->movie_id,
                'type' => $request->type,
                'content_price' => $movie->price,
                'price' => $request->price,
                'discount_percentage' => $request->discount,
                'view_expiry_date' => $viewExpiry,
                'access_duration' => $accessDuration,
                'available_for' => $request->available_for,
            ]
        );

        // Always create a new transaction
        PayperviewTransaction::create([
            'user_id' => $userId,
            'amount' => $request->price,
            'payment_type' => $request->payment_type,
            'payment_status' => $request->payment_status,
            'transaction_id' => $request->transaction_id,
            'pay_per_view_id' => $payperview->id,
        ]);

        sendNotification([
            'notification_type' => $movie->purchase_type == 'rental' ? 'rent_video' : 'purchase_video',
            'content_id' => $request->movie_id,
            'user_id' => $userId,
            'user_name' => $user->full_name,
            'name' => $movie->name ?? 'Video',
            'content_type' => $request->type,
            'status' => 'success',
            'amount' => $request->price,
            'notification_group' => 'pay_per_view',
            'start_date' => now()->toDateString(),
            'end_date' => $viewExpiry->toDateString(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Payment successful and content rented successfully.'], 200);
    }

    public function unlockVideos()
    {
        $user =  auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }
        return view('frontend::unlockvideo');
    }

    public function allUnlockVideos(Request $request)
    {
        try {
            $user = Auth::user();

            // Get all purchased content
            $purchasedContent = [
                'movies' => MoviesResource::collection(
                    Entertainment::where('movie_access', 'pay-per-view')
                        ->where('type', 'movie')
                        ->where('status', 1)
                        ->when(request()->has('is_restricted'), function ($query) {
                            $query->where('is_restricted', request()->is_restricted);
                        })
                        ->when(getCurrentProfileSession('is_child_profile') && getCurrentProfileSession('is_child_profile') != 0, function ($query) {
                            $query->where('is_restricted', 0);
                        })
                        ->whereExists(function ($query) use ($user) {
                            $query->select('id')
                                ->from('pay_per_views')
                                ->whereColumn('movie_id', 'entertainments.id')
                                ->where('user_id', $user->id)
                                ->where('type', 'movie')
                                ->where(function ($q) {
                                    $q->whereNull('view_expiry_date')
                                        ->orWhere('view_expiry_date', '>', now());
                                })
                                ->where(function ($q) {
                                    $q->whereNull('first_play_date')
                                        ->orWhereRaw('DATE_ADD(first_play_date, INTERVAL access_duration DAY) > ?', [now()]);
                                });
                        })
                        ->get()
                )->map(function ($item) use ($user) {
                    $item->user_id = $user->id;
                    return $item;
                }),
                'tvshows' => TvshowResource::collection(
                    Entertainment::where('movie_access', 'pay-per-view')
                        ->where('type', 'tvshow')
                        ->where('status', 1)
                        ->whereExists(function ($query) use ($user) {
                            $query->select('id')
                                ->from('pay_per_views')
                                ->whereColumn('movie_id', 'entertainments.id')
                                ->where('user_id', $user->id)
                                ->where('type', 'tvshow')
                                ->where(function ($q) {
                                    $q->whereNull('view_expiry_date')
                                        ->orWhere('view_expiry_date', '>', now());
                                })
                                ->where(function ($q) {
                                    $q->whereNull('first_play_date')
                                        ->orWhereRaw('DATE_ADD(first_play_date, INTERVAL access_duration DAY) > ?', [now()]);
                                });
                        })
                        ->get()
                )->map(function ($item) use ($user) {
                    $item->user_id = $user->id;
                    return $item;
                }),
                'videos' => VideoResource::collection(
                    Video::where('access', 'pay-per-view')
                        ->where('status', 1)
                        ->when(request()->has('is_restricted'), function ($query) {
                            $query->where('is_restricted', request()->is_restricted);
                        })
                        ->when(getCurrentProfileSession('is_child_profile') && getCurrentProfileSession('is_child_profile') != 0, function ($query) {
                            $query->where('is_restricted', 0);
                        })
                        ->whereExists(function ($query) use ($user) {
                            $query->select('id')
                                ->from('pay_per_views')
                                ->whereColumn('movie_id', 'videos.id')
                                ->where('user_id', $user->id)
                                ->where('type', 'video')
                                ->where(function ($q) {
                                    $q->whereNull('view_expiry_date')
                                        ->orWhere('view_expiry_date', '>', now());
                                })
                                ->where(function ($q) {
                                    $q->whereNull('first_play_date')
                                        ->orWhereRaw('DATE_ADD(first_play_date, INTERVAL access_duration DAY) > ?', [now()]);
                                });
                        })
                        ->get()
                )->map(function ($item) use ($user) {
                    $item->user_id = $user->id;
                    return $item;
                }),
                'seasons' => SeasonResource::collection(
                    Season::where('access', 'pay-per-view')
                        ->where('status', 1)
                        ->whereExists(function ($query) use ($user) {
                            $query->select('id')
                                ->from('pay_per_views')
                                ->whereColumn('movie_id', 'seasons.id')
                                ->where('user_id', $user->id)
                                ->where('type', 'season')
                                ->where(function ($q) {
                                    $q->whereNull('view_expiry_date')
                                        ->orWhere('view_expiry_date', '>', now());
                                })
                                ->where(function ($q) {
                                    $q->whereNull('first_play_date')
                                        ->orWhereRaw('DATE_ADD(first_play_date, INTERVAL access_duration DAY) > ?', [now()]);
                                });
                        })
                        ->get()
                )->map(function ($item) use ($user) {
                    $item->user_id = $user->id;
                    return $item;
                }),
                'episodes' => EpisodeResource::collection(
                    Episode::where('access', 'pay-per-view')
                        ->where('status', 1)
                        ->when(request()->has('is_restricted'), function ($query) {
                            $query->where('is_restricted', request()->is_restricted);
                        })
                        ->when(getCurrentProfileSession('is_child_profile') && getCurrentProfileSession('is_child_profile') != 0, function ($query) {
                            $query->where('is_restricted', 0);
                        })
                        ->whereExists(function ($query) use ($user) {
                            $query->select('id')
                                ->from('pay_per_views')
                                ->whereColumn('movie_id', 'episodes.id')
                                ->where('user_id', $user->id)
                                ->where('type', 'episode')
                                ->where(function ($q) {
                                    $q->whereNull('view_expiry_date')
                                        ->orWhere('view_expiry_date', '>', now());
                                })
                                ->where(function ($q) {
                                    $q->whereNull('first_play_date')
                                        ->orWhereRaw('DATE_ADD(first_play_date, INTERVAL access_duration DAY) > ?', [now()]);
                                });
                        })
                        ->get()
                )->map(function ($item) use ($user) {
                    $item->user_id = $user->id;
                    return $item;
                })
            ];

            return response()->json([
                'status' => true,
                'data' => $purchasedContent
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

     public function allUnlockVideosV3(Request $request)
    {
        try {
            $device_type = getDeviceType($request);
            $user = Auth::user();

            // Create cache key based on user and request parameters
            $cacheKey = 'all_unlock_videos_v3_' . md5(json_encode([
                'user_id' => $user->id,
                'device_type' => $device_type,
                'is_restricted' => $request->is_restricted ?? null,
                'is_child_profile' => getCurrentProfileSession('is_child_profile')
            ]));

            // Use Redis caching with 5 minutes TTL
            $cachedResult = cacheApiResponse($cacheKey, 300, function () use ($request, $user, $device_type) {
                $userPlanId = Subscription::select('plan_id')
                ->where(['user_id' => $user->id, 'status' => 'active'])
                ->latest()
                ->first();
                $userPlanId = optional($userPlanId)->plan_id ?? 0;
                $deviceTypeResponse = Subscription::checkPlanSupportDevice($user->id, $device_type);
                $deviceTypeResponse = json_decode($deviceTypeResponse->getContent(), true);

                // Get all purchased content
                $purchasedContent = [
                'movies' => MoviesResourceV3::collection(
                    Entertainment::where('movie_access', 'pay-per-view')
                        ->where('type', 'movie')
                        ->where('status', 1)
                        ->where('deleted_at',null)
                        ->when(request()->has('is_restricted'), function ($query) {
                            $query->where('is_restricted', request()->is_restricted);
                        })
                        ->when(getCurrentProfileSession('is_child_profile') && getCurrentProfileSession('is_child_profile') != 0, function ($query) {
                            $query->where('is_restricted', 0);
                        })
                        ->whereExists(function ($query) use ($user) {
                            $query->select('id')
                                ->from('pay_per_views')
                                ->whereColumn('movie_id', 'entertainments.id')
                                ->where('user_id', $user->id)
                                ->where('type', 'movie')
                                ->where(function ($q) {
                                    $q->whereNull('view_expiry_date')
                                        ->orWhere('view_expiry_date', '>', now());
                                })
                                ->where(function ($q) {
                                    $q->whereNull('first_play_date')
                                        ->orWhereRaw('DATE_ADD(first_play_date, INTERVAL access_duration DAY) > ?', [now()]);
                                });
                        })
                        ->get()
                )->map(function ($item) use ($user, $device_type,$deviceTypeResponse,$userPlanId) {
                    $item->user_id = $user->id;
                    $item->poster_image = $device_type == 'tv' ? setBaseUrlWithFileName($item->poster_tv_url, 'image', $item->type) : setBaseUrlWithFileName($item->poster_url, 'image', $item->type);
                    $item->isDeviceSupported = $deviceTypeResponse['isDeviceSupported'] == true ? 1 : 0;
                    $item->trailer_url =  $item->trailer_url_type == 'Local' ? setBaseUrlWithFileName($item->trailer_url, 'video', $item->type) : $item->trailer_url;
                    $item['access'] = 'pay-per-view';
                    $item = setContentAccess($item, $user->id, $userPlanId);
                    return $item;
                }),
                'tvshows' => TvshowResourceV3::collection(
                    Entertainment::where('movie_access', 'pay-per-view')
                        ->where('type', 'tvshow')
                        ->where('status', 1)
                        ->where('deleted_at',null)
                        ->when(request()->has('is_restricted'), function ($query) {
                            $query->where('is_restricted', request()->is_restricted);
                        })
                        ->whereExists(function ($query) use ($user) {
                            $query->select('id')
                                ->from('pay_per_views')
                                ->whereColumn('movie_id', 'entertainments.id')
                                ->where('user_id', $user->id)
                                ->where('type', 'tvshow')
                                ->where(function ($q) {
                                    $q->whereNull('view_expiry_date')
                                        ->orWhere('view_expiry_date', '>', now());
                                })
                                ->where(function ($q) {
                                    $q->whereNull('first_play_date')
                                        ->orWhereRaw('DATE_ADD(first_play_date, INTERVAL access_duration DAY) > ?', [now()]);
                                });
                        })
                        ->get()
                )->map(function ($item) use ($user, $device_type,$deviceTypeResponse,$userPlanId) {
                    $item->user_id = $user->id;
                    $item->poster_image = $device_type == 'tv' ? setBaseUrlWithFileName($item->poster_tv_url, 'image', $item->type) : setBaseUrlWithFileName($item->poster_url, 'image', $item->type);
                    $item->trailer_url =  $item->trailer_url_type == 'Local' ? setBaseUrlWithFileName($item->trailer_url, 'video', $item->type) : $item->trailer_url;
                    $item['access'] = 'pay-per-view';
                    $item = setContentAccess($item, $user->id, $userPlanId);
                    $item->isDeviceSupported = $deviceTypeResponse['isDeviceSupported'] == true ? 1 : 0;
                    return $item;
                }),
                'videos' => VideoResourceV3::collection(
                    Video::where('access', 'pay-per-view')
                        ->where('status', 1)
                        ->where('deleted_at',null)
                        ->when(request()->has('is_restricted'), function ($query) {
                            $query->where('is_restricted', request()->is_restricted);
                        })
                        ->when(getCurrentProfileSession('is_child_profile') && getCurrentProfileSession('is_child_profile') != 0, function ($query) {
                            $query->where('is_restricted', 0);
                        })
                        ->whereExists(function ($query) use ($user) {
                            $query->select('id')
                                ->from('pay_per_views')
                                ->whereColumn('movie_id', 'videos.id')
                                ->where('user_id', $user->id)
                                ->where('type', 'video')
                                ->where(function ($q) {
                                    $q->whereNull('view_expiry_date')
                                        ->orWhere('view_expiry_date', '>', now());
                                })
                                ->where(function ($q) {
                                    $q->whereNull('first_play_date')
                                        ->orWhereRaw('DATE_ADD(first_play_date, INTERVAL access_duration DAY) > ?', [now()]);
                                });
                        })
                        ->get()
                )->map(function ($item) use ($user, $device_type,$deviceTypeResponse,$userPlanId) {
                    $item->user_id = $user->id;
                    $item->poster_image = $device_type == 'tv' ? setBaseUrlWithFileName($item->poster_tv_url, 'image', 'video') : setBaseUrlWithFileName($item->poster_url, 'image', 'video');
                    $item->trailer_url =  $item->trailer_url_type == 'Local' ? setBaseUrlWithFileName($item->trailer_url, 'video', $item->type) : $item->trailer_url;
                    $item['type'] = 'video';
                    $item = setContentAccess($item, $user->id, $userPlanId);
                    $item->isDeviceSupported = $deviceTypeResponse['isDeviceSupported'] == true ? 1 : 0;
                    return $item;
                }),
                'seasons' => SeasonResourceV3::collection(
                    Season::where('access', 'pay-per-view')
                        ->where('status', 1)
                        ->where('deleted_at',null)
                        ->whereExists(function ($query) use ($user) {
                            $query->select('id')
                                ->from('pay_per_views')
                                ->whereColumn('movie_id', 'seasons.id')
                                ->where('user_id', $user->id)
                                ->where('type', 'season')
                                ->where(function ($q) {
                                    $q->whereNull('view_expiry_date')
                                        ->orWhere('view_expiry_date', '>', now());
                                })
                                ->where(function ($q) {
                                    $q->whereNull('first_play_date')
                                        ->orWhereRaw('DATE_ADD(first_play_date, INTERVAL access_duration DAY) > ?', [now()]);
                                });
                        })
                        ->get()
                )->map(function ($item) use ($user, $device_type,$deviceTypeResponse,$userPlanId) {
                    $item->user_id = $user->id;
                    $item->poster_image = $device_type == 'tv' ? setBaseUrlWithFileName($item->poster_tv_url, 'image', 'season') : setBaseUrlWithFileName($item->poster_url, 'image', 'season');
                    $item->isDeviceSupported = $deviceTypeResponse['isDeviceSupported'] == true ? 1 : 0;
                    $item->trailer_url =  $item->trailer_url_type == 'Local' ? setBaseUrlWithFileName($item->trailer_url, 'video', $item->type) : $item->trailer_url;
                    $item->plan_id =$item->plan_id ?? 0;
                    $item['type'] = 'season';
                    $item = setContentAccess($item, $user->id, $userPlanId);
                    $item->seasonData = $item->seasons->map(function ($season) {
                        return [
                            'id'            => $season->id,
                            'name'          => $season->name,
                            'season_id'     => $season->id,
                            'total_episode' => $season->episodes()->count(),
                        ];
                    });
                    return $item;
                }),
                'episodes' => EpisodeResourceV3::collection(
                    Episode::where('access', 'pay-per-view')
                        ->where('status', 1)
                        ->where('deleted_at',null)
                        ->when(request()->has('is_restricted'), function ($query) {
                            $query->where('is_restricted', request()->is_restricted);
                        })
                        ->whereExists(function ($query) use ($user) {
                            $query->select('id')
                                ->from('pay_per_views')
                                ->whereColumn('movie_id', 'episodes.id')
                                ->where('user_id', $user->id)
                                ->where('type', 'episode')
                                ->where(function ($q) {
                                    $q->whereNull('view_expiry_date')
                                        ->orWhere('view_expiry_date', '>', now());
                                })
                                ->where(function ($q) {
                                    $q->whereNull('first_play_date')
                                        ->orWhereRaw('DATE_ADD(first_play_date, INTERVAL access_duration DAY) > ?', [now()]);
                                });
                        })
                        ->get()
                )->map(function ($item) use ($user, $device_type,$deviceTypeResponse,$userPlanId) {
                    $item->user_id = $user->id;
                    $item['type'] = 'episode';
                    $item->poster_image = $device_type == 'tv' ? setBaseUrlWithFileName($item->poster_tv_url, 'image', 'episode') : setBaseUrlWithFileName($item->poster_url, 'image', 'episode');
                    $item->trailer_url =  $item->trailer_url_type == 'Local' ? setBaseUrlWithFileName($item->trailer_url, 'video', $item->type) : $item->trailer_url;
                    $item = setContentAccess($item, $user->id, $userPlanId);
                    $item->isDeviceSupported = $deviceTypeResponse['isDeviceSupported'] == true ? 1 : 0;
                    $item->plan_id =$item->plan_id ?? 0;
                    $item->tv_show_data = [
                        'id' => $item->season_id,
                        'season_id' => $item->season_id,
                    ];
                    return $item;
                })
                ];

                return $purchasedContent;
            });

            return response()->json([
                'status' => true,
                'data' => $cachedResult['data']
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function setStartDate(Request $request)
    {
        // dd($request->all());
        $payPerView = PayPerView::where('user_id', $request->user_id)
            ->where('movie_id', $request->entertainment_id)
            ->where('type', $request->entertainment_type)
            ->where(function ($query) {
                $query->whereNull('view_expiry_date')
                    ->orWhere('view_expiry_date', '>', now());
            })
            ->whereNull('first_play_date')
            ->first();

        if ($payPerView && is_null($payPerView->first_play_date)) {
            $payPerView->first_play_date = now();
            $payPerView->save();
        }

        return response()->json(['success' => true]);
    }

    public function peyPerView()
    {
        return view('frontend::payperview');
    }

    public function PayPerViewList(Request $request)
    {
        $perPage = $request->input('per_page', 10);



        // === Get Pay-Per-View Videos ===
        $videoList = Video::with('VideoStreamContentMappings', 'plan')
            ->where('status', 1)
            ->where('access', 'pay-per-view')
            ->when(request()->has('is_restricted'), function ($query) {
                $query->where('is_restricted', request()->is_restricted);
            })
            ->when(getCurrentProfileSession('is_child_profile') && getCurrentProfileSession('is_child_profile') != 0, function ($query) {
                $query->where('is_restricted', 0);
            });

        $videoData = $videoList->orderBy('updated_at', 'desc')->get();
        $videoResponse = \Modules\Video\Transformers\Backend\VideoResourceV3::collection($videoData)->toArray($request);

        $episodeList = Episode::where('access', 'pay-per-view')
            ->where('status', 1)
            ->when(request()->has('is_restricted'), function ($query) {
                $query->where('is_restricted', request()->is_restricted);
            })
            ->when(getCurrentProfileSession('is_child_profile') && getCurrentProfileSession('is_child_profile') != 0, function ($query) {
                $query->where('is_restricted', 0);
            });

        $episodeData = $episodeList->orderBy('updated_at', 'desc')->get();
        $episodeResponse = \Modules\Entertainment\Transformers\Backend\EpisodeResourceV3::collection($episodeData)->toArray($request);

        // === Get Pay-Per-View Movies ===
        $movieList = Entertainment::select([
            'id','name','type','price','slug','purchase_type','type','access_duration','discount','available_for',
            'plan_id','description','trailer_url_type','is_restricted','language','imdb_rating',
            'content_rating','duration','video_upload_type','release_date','trailer_url','video_url_input',
            'poster_url','thumbnail_url','movie_access'
        ])
            ->with(['plan:id,level','genresdata:id,name'])
            ->where('movie_access', 'pay-per-view')
            ->where('status', 1)
            ->orderBy('id', 'desc');

        $movieData = $movieList->when(request()->has('is_restricted'), function ($query) {
                $query->where('is_restricted', request()->is_restricted);
            })
            ->when(getCurrentProfileSession('is_child_profile') && getCurrentProfileSession('is_child_profile') != 0, function ($query) {
                $query->where('is_restricted', 0);
            })
            ->get()
            ->map(function ($item) {
                // Preserve aliases expected by MoviesResourceV2/templates
                $item->e_id = $item->id;
                $item->poster_image = $item->poster_url;
                $item->thumbnail_image = $item->thumbnail_url;
                $item->base_url = $item->trailer_url;
                $item->plan_level = optional($item->plan)->level;
                return $item;
            });
        $movieResponse = CommonContentResourceV3::collection($movieData)->toArray($request);



        // === Merge Video + Movie Data ===
        $combinedData = array_merge($videoResponse, $movieResponse, $episodeResponse);

        // Optional: sort combined data by release date (descending)
        usort($combinedData, function ($a, $b) {
            $aDate = isset($a['release_date']) && !empty($a['release_date']) ? strtotime($a['release_date']) : 0;
            $bDate = isset($b['release_date']) && !empty($b['release_date']) ? strtotime($b['release_date']) : 0;
            return $bDate <=> $aDate;
        });

        // === Pagination manually since we're merging two lists ===
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $items = collect($combinedData);
        $paginated = new LengthAwarePaginator(
            $items->forPage($currentPage, $perPage),
            $items->count(),
            $perPage,
            $currentPage,
            ['path' => url()->current()]
        );

        // === Handle AJAX response ===
        if ($request->has('is_ajax') && $request->is_ajax == 1) {
            $html = $this->renderCardComponents($paginated->items());

            return response()->json([
                'status' => true,
                'html' => $html,
                'message' => 'Pay-per-view list loaded',
                'hasMore' => $paginated->hasMorePages(),
            ]);
        }

        // === JSON response for API (non-AJAX) ===
        return response()->json([
            'status' => true,
            'data' => $paginated,
            'message' => 'Pay-per-view list loaded',
        ]);
    }

    public function videoPayPerViewList(Request $request)
    {
        $perPage = (int) $request->input('per_page', 12);
        $page = (int) $request->input('page', 1);

        $videoList = Video::with('VideoStreamContentMappings', 'plan')
            ->where('status', 1)
            ->where('access', 'pay-per-view')
            ->when(request()->has('is_restricted'), function ($query) {
                $query->where('is_restricted', request()->is_restricted);
            })
            ->when(getCurrentProfileSession('is_child_profile') && getCurrentProfileSession('is_child_profile') != 0, function ($query) {
                $query->where('is_restricted', 0);
            })
            ->orderBy('updated_at', 'desc')
            ->get();

        $collection = collect(BackendVideoResourceV3::collection($videoList)->toArray($request));

        $paginator = new LengthAwarePaginator(
            $collection->forPage($page, $perPage)->values(),
            $collection->count(),
            $perPage,
            $page,
            ['path' => url()->current()]
        );

        $html = '';

        if ($paginator && $paginator->items())
        {
            $html .= view('frontend::components.card.card_video', ['values' => $paginator->items()])->render();
        }


        return response()->json([
            'status' => true,
            'html' => $html,
            'hasMore' => $paginator->hasMorePages(),
            'message' => 'Pay-per-view video list loaded',
        ]);
    }

    /**
     * Render card components efficiently
     */
    private function renderCardComponents($items)
    {
        $html = '';
        $userId = auth()->id();


        if (!is_array($items) && !is_object($items)) {
            return $html;
        }

    if (is_object($items) && method_exists($items, 'toArray')) {
            $items = $items->toArray();
        }



        // Pre-fetch watch list items for better performance
        $watchListItems = [];
        if ($userId) {
            $watchListItems = WatchList::where('user_id', $userId)
                ->pluck('entertainment_id', 'entertainment_id')
                ->toArray();
        }

        foreach ($items as $item) {

            if (!is_array($item)) {
                continue;
            }

            if (!isset($item['id']) && !isset($item['name'])) {
                continue;
            }

            $type = $item['type'] ?? (isset($item['season_id']) ? 'episode' : (isset($item['access']) ? 'video' : 'movie'));

            // Add watch list status efficiently
            if ($userId && in_array($type, ['movie', 'tvshow', 'video']) && isset($item['id'])) {
                $item['is_watch_list'] = isset($watchListItems[$item['id']]);
            }

            // Render appropriate card component
            $html .= $this->getCardComponent($type, $item);
        }

        return $html;
    }

    /**
     * Get the appropriate card component based on type
     */
    private function getCardComponent($type, $item)
    {
        // Wrap single item in array for card templates that expect multiple items
        $values = [$item];

        switch ($type) {
            case 'movie':
                return view('frontend::components.card.card_movie', ['values' => $values])->render();

            case 'tvshow':
                return view('frontend::components.card.card_tvshow', ['values' => $values])->render();

            case 'video':
                return view('frontend::components.card.card_video', ['values' => $values])->render();

            case 'episode':
                // Debug: Log the item structure for episodes
                if (!isset($item['slug'])) {
                    $item['slug'] = 'unknown';
                }
                if (!isset($item['poster_image'])) {
                    $item['poster_image'] = asset('default-image/default-movie.jpg');
                }

                return view('frontend::components.card.card_pay_per_view', ['value' => $item])->render();

            default:
                return '';
        }
    }

    public function moviePayPerViewList(Request $request)
    {
        $perPage = (int) $request->input('per_page', 12);
        $page = (int) $request->input('page', 1);

        $movieList = Entertainment::select([
            'id','name','slug','type','release_date','trailer_url','plan_id','description',
            'trailer_url_type','is_restricted','language','imdb_rating','content_rating',
            'duration','video_upload_type','poster_url','thumbnail_url','poster_tv_url',
            'video_url_input','movie_access','price','purchase_type','access_duration',
            'discount','available_for'
        ])
        ->with([
            'plan:id,level',
            'genresdata:id,name'
        ])
        ->where('movie_access', 'pay-per-view')
        ->where('status', 1)
        ->when(request()->has('is_restricted'), function ($query) {
            $query->where('is_restricted', request()->is_restricted);
        })
        ->when(getCurrentProfileSession('is_child_profile') && getCurrentProfileSession('is_child_profile') != 0, function ($query) {
            $query->where('is_restricted', 0);
        })
        ->orderBy('updated_at', 'desc')
        ->get();

        $collection = collect(CommonContentResourceV3::collection($movieList)->toArray($request));

        $paginator = new LengthAwarePaginator(
            $collection->forPage($page, $perPage)->values(),
            $collection->count(),
            $perPage,
            $page,
            ['path' => url()->current()]
        );

        $html = '';

        if ($paginator)
        {
            $html .= view('frontend::components.card.card_movie', ['values' => $paginator->items()])->render();
        }


        return response()->json([
            'status' => true,
            'html' => $html,
            'hasMore' => $paginator->hasMorePages(),
            'message' => 'Pay-per-view movie list loaded',
        ]);
    }

    public function episodePayPerViewList(Request $request)
    {
        $perPage = (int) $request->input('per_page', 12);
        $page = (int) $request->input('page', 1);

        $episodeList = Episode::where('access', 'pay-per-view')
            ->where('status', 1)
            ->when(request()->has('is_restricted'), function ($query) {
                $query->where('is_restricted', request()->is_restricted);
            })
            ->when(getCurrentProfileSession('is_child_profile') && getCurrentProfileSession('is_child_profile') != 0, function ($query) {
                $query->where('is_restricted', 0);
            })
            ->orderBy('updated_at', 'desc')
            ->get();

        $collection = collect(BackendEpisodeResourceV3::collection($episodeList)->toArray($request));

        $paginator = new LengthAwarePaginator(
            $collection->forPage($page, $perPage)->values(),
            $collection->count(),
            $perPage,
            $page,
            ['path' => url()->current()]
        );

        $html = '';
        foreach ($paginator->items() as $item) {
            $html .= view('frontend::components.card.card_pay_per_view', ['value' => $item])->render();
        }

        return response()->json([
            'status' => true,
            'html' => $html,
            'hasMore' => $paginator->hasMorePages(),
            'message' => 'Pay-per-view episode list loaded',
        ]);
    }
  
  public function createPaymentzwitch(Request $request)
    {
        $paymentType = $request->payment_type; // UPI | CARD
        $amount = number_format($request->amount, 2, '.', '');
        $mtx = 'TXN_' . time();

        $accessKey = setting('zwitch_publickey');
        $secretKey = setting('zwitch_secretkey');

        
        if ($paymentType === 'UPI') {

            $payload = [
                "amount" => $amount,
                "currency" => "INR",
                "email_id" => $request->email ?? "test@gmail.com",
                "contact_number" => $request->phone ?? "9999999999",
                "mtx" => $mtx
            ];

            $res = Http::withHeaders([
                "Access-Key" => $accessKey,
                "Authorization" => "Bearer {$accessKey}:{$secretKey}",
                "Accept" => "application/json",
                "Content-Type" => "application/json",
            ])->post("https://api.zwitch.io/icp/upi/intent", $payload);

            if (!$res->successful()) {
                return response()->json([
                    "success" => false,
                    "error" => $res->json()
                ], 400);
            }

            $data = $res->json()['data'];

            return response()->json([
                "success" => true,
                "type" => "UPI",
                "transaction_id" => $data['transaction_id'],
                "upi_apps" => $data['upi_intent_links']['intent']['intent_apps'],
                "upi_generic" => $data['upi_intent_links']['intent']['qr_string'],
            ]);
        }

        $payload = [
            "amount" => $amount,
            "currency" => "INR",
            "name" => $request->name ?? "Customer",
            "email_id" => $request->email ?? "test@gmail.com",
            "contact_number" => $request->phone ?? "9999999999",
            "mtx" => $mtx,
        ];

        $res = Http::withHeaders([
            "Authorization" => "Bearer {$accessKey}:{$secretKey}",
            "X-O-VERSION" => "2022-09-01",
        ])->post("https://api.zwitch.io/v1/pg/payment_token", $payload);

        if (!$res->successful()) {
            return response()->json([
                "success" => false,
                "error" => $res->json()
            ], 400);
        }

        return response()->json([
            "success" => true,
            "type" => "CARD",
            "token_id" => $res->json()['id'],
            "accesskey" => $accessKey
        ]);
    }

  
    public function zwitchWebhook(Request $request)
    {
        try {

            $payload = $request->all();
          
			$transactionId  = $payload['id'] ?? null;
            $event          = $payload['event'] ?? null;
            $tokenId        = $payload['id'] ?? null;
            $tokenStatus    = $payload['status'] ?? null;
			
            $payment        = $payload['payment'] ?? [];

            $paymentId      = $payment['id'] ?? null;
            $paymentStatus  = $payment['status'] ?? null;
            $amount         = $payment['amount'] ?? null;
            $currency       = $payment['currency'] ?? null;

            $customer       = $payment['customer'] ?? [];
            $email          = $customer['email_id'] ?? null;
            $phone          = $customer['contact_number'] ?? null;

            // Save only useful data
            DB::table('zwitch_webhooks')->insert([
                'transaction_id' => $transactionId,
                'event'           => $event,
                'token_id'        => $tokenId,
                'token_status'    => $tokenStatus,
                'payment_id'      => $paymentId,
                'payment_status'  => $paymentStatus,
                'amount'          => $amount,
                'currency'        => $currency,
                'customer_email'  => $email,
                'customer_phone'  => $phone,
                'raw_payload'     => json_encode($payload),
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            // SUCCESS / FAILED response based on payment status
            if ($paymentStatus === 'captured') {
                return response()->json([
                    'success' => true,
                    'message' => 'Payment captured'
                ], 200);
            }

            if ($paymentStatus === 'failed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment failed'
                ], 200);
            }

            return response()->json([
                'success' => true,
                'message' => 'Webhook received'
            ], 200);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error'   => $e->getMessage()
            ], 500);
        }
    }
	
  	public function checkZwitchPaymentStatus(Request $request)
    {
        try {

            $transaction_id = $request->transaction_id;

            if (!$transaction_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'transaction_id is required'
                ], 400);
            }

            $payment = DB::table('zwitch_webhooks')
                ->where('transaction_id', $transaction_id)
                ->orderBy('id', 'desc')
                ->first();

            if (!$payment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Transaction not found'
                ], 404);
            }

            // payment status logic
            if ($payment->payment_status === 'captured') {
                return response()->json([
                    'success' => true,
                    'status'  => 'success',
                    'data'    => $payment
                ]);
            }

            if ($payment->payment_status === 'failed') {
                return response()->json([
                    'success' => false,
                    'status'  => 'failed',
                    'data'    => $payment
                ]);
            }

            // pending / paid / others
            return response()->json([
                'success' => false,
                'status'  => 'pending',
                'data'    => $payment
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error'   => $e->getMessage()
            ], 500);
        }
    }
}
