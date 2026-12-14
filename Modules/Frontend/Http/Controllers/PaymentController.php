<?php

namespace Modules\Frontend\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Modules\Subscriptions\Models\Plan;
use Modules\Subscriptions\Models\SubscriptionTransactions;
use Modules\Subscriptions\Models\Subscription;
use Modules\Subscriptions\Trait\SubscriptionTrait;
use Modules\Tax\Models\Tax;
use Modules\Coupon\Models\Coupon;
use GuzzleHttp\Client;
use Stripe\StripeClient;
use Midtrans\Snap;
use Midtrans\Config;
use  Modules\Subscriptions\Transformers\SubscriptionResource;
use Modules\Subscriptions\Transformers\PlanResource;
use Modules\Subscriptions\Transformers\PlanlimitationMappingResource;
use App\Mail\SubscriptionDetail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Currency;
use Carbon\Carbon;
use PayPal\Api\Payment;
use PayPal\Api\PaymentExecution;
use PayPal\Rest\ApiContext;
use PayPal\Auth\OAuthTokenCredential;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    use SubscriptionTrait;
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('frontend::index');
    }

    public function selectPlan(Request $request)
    {
        $planId = $request->input('plan_id');
        $promotionId = $request->input('promotionId');
        $planName = $request->input('plan_name');
        $plan = Plan::where('status', 1)->with('planLimitation')->get();

        $plans = PlanResource::collection($plan);

        $activeSubscriptions = Subscription::where('user_id', auth()->id())->where('status', 'active')->where('end_date', '>', now())->orderBy('id', 'desc')->first();
        $currentPlanId = $activeSubscriptions ? $activeSubscriptions->plan_id : null;

        $userProfiles = \App\Models\UserMultiProfile::where('user_id', auth()->id())->get();
        $userProfileCount = $userProfiles->count();


        $planId = $planId ?? $currentPlanId ?? Plan::first()->id ?? null;

        $promotions = Coupon::where('status', 1)
            ->where('start_date', '<=', now())
            ->where('expire_date', '>=', now())
            ->get();

        $clientKey = GetpaymentMethod('midtrans_client_id');
        $view = view('frontend::subscriptionPayment', compact('plans', 'planId', 'currentPlanId', 'promotions', 'clientKey', 'userProfileCount', 'userProfiles'))->render();
        return response()->json(['success' => true, 'view' => $view]);
    }

    public function processPayment(Request $request)
    {
        \Log::info('processPayment called', $request->all()); // Debug log
        $paymentMethod = $request->input('payment_method');
        $price = $request->input('price');
        $promotionId = $request->input('promotion_id');
        $paymentHandlers = [
            'stripe' => 'StripePayment',
            'razorpay' => 'RazorpayPayment',
            'paystack' => 'PaystackPayment',
            'paypal' => 'PayPalPayment',
            'payu' => 'PayUPayment',
            'sabpaisa' => 'SabPaisaPayment',
            'payglocal' => 'PayGlocalPayment',
            'zwitch' => 'ZwitchPayment',
            'flutterwave' => 'FlutterwavePayment',
            'rocketpay' => 'createRocketpayPayment',
            'cashfree' => 'CashfreePayment',
            'cinet' => 'CinetPayment',
            'sadad' => 'SadadPayment',
            'airtel' => 'AirtelPayment',
            'phonepe' => 'PhonePePayment',
            'midtrans' => 'MidtransPayment',
        ];

        if (array_key_exists($paymentMethod, $paymentHandlers)) {
            return $this->{$paymentHandlers[$paymentMethod]}($request, $price, $promotionId);
        }

        \Log::warning('Invalid payment method', ['payment_method' => $paymentMethod]);
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['error' => 'Invalid payment method.'], 400);
        }
        return redirect()->back()->withErrors('Invalid payment method.');
    }


    protected function StripePayment(Request $request)
    {
        $baseURL = url('/');
        $stripe_secret_key = GetpaymentMethod('stripe_secretkey');
        $currency = GetcurrentCurrency();

        $stripe = new \Stripe\StripeClient($stripe_secret_key);
        $price = $request->input('price');
        $plan_id = $request->input('plan_id');

        $currenciesWithoutCents = ['XAF', 'XOF', 'JPY', 'KRW'];
        $priceInCents = in_array(strtoupper($currency), $currenciesWithoutCents) ? $price : $price * 100;

        $promotion_id = $request->input('promotion_id');
        // Validate and sanitize the pricedd
        if (!is_numeric($price) || $price <= 0) {
            return response()->json(['error' => 'Invalid price value.'], 400);
        }

        // Convert price to the smallest currency unit (e.g., cents for USD)
        $currenciesWithoutCents = ['XAF', 'XOF', 'JPY', 'KRW'];
        $priceInCents = in_array(strtoupper($currency), $currenciesWithoutCents)
            ? intval($price) // No conversion for currencies without cents
            : intval($price * 100); // Convert to cents for other currencies

        try {
            $checkout_session = $stripe->checkout->sessions->create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => $currency,
                        'product_data' => [
                            'name' => 'Subscription Plan',
                        ],
                        'unit_amount' => $priceInCents, // Ensure this is an integer
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'metadata' => [
                    'plan_id' => $plan_id,
                    'promotion_id' => $promotion_id,
                ],
                'success_url' => $baseURL . '/payment/success?gateway=stripe&session_id={CHECKOUT_SESSION_ID}'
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

    protected function PayGlocalPayment(Request $request, $price)
    {
        try {
            $publicKeyPath  = storage_path('app/payglocal/Publickey/') . '8cc91c8d-8030-4660-a9c7-33de886fb495_payglocal_mid.pem';
            $privateKeyPath = storage_path('app/payglocal/Privatekey/') . 'kId-GteFlP6EwRp3uqy3_ptplvaibhavp5240.pem';

            $isSandbox = false;

            $publicKid      = setting('payglocal_api_key');
            $merchantId  = setting('payglocal_merchant');
            $privateKid   = setting('payglocal_secret_key');

            // dd($publicKid, $merchantId, $privateKid, $publicKeyPath, $privateKeyPath);

            if (!$merchantId || !$publicKeyPath || !$privateKeyPath) {
                return response()->json(['error' => 'PayGlocal credentials not configured.'], 400);
            }

            $plan_id = $request->input('plan_id');
            $user = auth()->user();
            $merchantTxnId = 'PGL_' . time() . rand(1000, 9999);

            // --- 1. JWE Encryption  ---
            $keyEncryptionAlgorithmManager = new AlgorithmManager([new RSAOAEP256()]);
            $contentEncryptionAlgorithmManager = new AlgorithmManager([new A128CBCHS256()]);
            $compressionMethodManager = new CompressionMethodManager([new Deflate()]);

            $jweBuilder = new JWEBuilder(
                $keyEncryptionAlgorithmManager,
                $contentEncryptionAlgorithmManager,
                $compressionMethodManager
            );

            $jweKey = JWKFactory::createFromKeyFile(
                $publicKeyPath,
                null,
                [
                    'kid' => $publicKid,
                    'use' => 'enc',
                    'alg' => 'RSA-OAEP-256',
                ]
            );

            $jweHeader = [
                'issued-by' => $merchantId,
                'enc' => 'A128CBC-HS256',
                'exp' => 30000,
                'iat' => (string) round(microtime(true) * 1000),
                'alg' => 'RSA-OAEP-256',
                'kid' => $publicKid,
            ];

            $payload = json_encode([
                "merchantTxnId" => $merchantTxnId,
                "merchantUniqueId" => $this->generateRandomString(16),
                "paymentData" => [
                    "totalAmount" => (string) $price,
                    "txnCurrency" => "INR",
                    "billingData" => [
                        "firstName" => $user->first_name ?? $user->name ?? 'Customer',
                        "lastName" => $user->last_name ?? ' ',
                        "emailId" => $user->email,
                    ]
                ],
                "merchantCallbackURL" => url('/api/payglocal/callback') . '?plan_id=' . $plan_id . '&user_id=' . $user->id,
            ]);

            $jwe = $jweBuilder
                ->create()
                ->withPayload($payload)
                ->withSharedProtectedHeader($jweHeader)
                ->addRecipient($jweKey)
                ->build();

            $jweSerializer = new CompactSerializer();
            $jweToken = $jweSerializer->serialize($jwe, 0);

            // --- 2. JWS Signing  ---
            $jwsAlgorithmManager = new AlgorithmManager([new RS256()]);
            $jwsBuilder = new JWSBuilder($jwsAlgorithmManager);

            $jwsKey = JWKFactory::createFromKeyFile(
                $privateKeyPath,
                null,
                [
                    'kid' => $privateKid,
                    'use' => 'sig',
                ]
            );

            $jwsHeader = [
                'issued-by' => $merchantId,
                'is-digested' => 'true',
                'alg' => 'RS256',
                'x-gl-enc' => 'true',
                'x-gl-merchantId' => $merchantId,
                'kid' => $privateKid,
            ];

            $hashedPayload = base64_encode(hash('sha256', $jweToken, true));
            $jwsPayload = json_encode([
                'digest' => $hashedPayload,
                'digestAlgorithm' => "SHA-256",
                'exp' => 300000,
                'iat' => (string) round(microtime(true) * 1000),
            ]);

            $jws = $jwsBuilder
                ->create()
                ->withPayload($jwsPayload)
                ->addSignature($jwsKey, $jwsHeader)
                ->build();

            $jwsSerializer = new JwsCompactSerializer();
            $jwsToken = $jwsSerializer->serialize($jws, 0);

            // --- 3. API Call ---
            $endpoint = $isSandbox
                ? 'https://api.uat.payglocal.in/gl/v1/payments/initiate/paycollect'
                : 'https://api.prod.payglocal.in/gl/v1/payments/initiate/paycollect';

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $endpoint,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $jweToken,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: text/plain',
                    'x-gl-token-external: ' . $jwsToken,
                ],
                CURLOPT_TIMEOUT => 60,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $result = json_decode($response, true);

            if ($httpCode === 200 && isset($result['data']['redirectUrl'])) {
                session(['payglocal_merchant_txn_id' => $merchantTxnId]);
                return response()->json(['redirect' => $result['data']['redirectUrl']]);
            }

            Log::error('PayGlocal Initiation Failed', ['response' => $result, 'http' => $httpCode]);
            return response()->json(['error' => $result['message'] ?? 'Unable to initiate PayGlocal payment.'], 400);
        } catch (\Exception $e) {
            Log::error('PayGlocal Exception: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong with PayGlocal.'], 500);
        }
    }

    public function PayGlocalPaymentApi(Request $request)
    {
        try {
            $request->validate([
                'plan_id' => 'required',
                'price' => 'required',
                'user_id' => 'required',
                'promotion_id' => 'nullable'
            ]);

            $publicKeyPath  = storage_path('app/payglocal/Publickey/') . '8cc91c8d-8030-4660-a9c7-33de886fb495_payglocal_mid.pem';
            $privateKeyPath = storage_path('app/payglocal/Privatekey/') . 'kId-GteFlP6EwRp3uqy3_ptplvaibhavp5240.pem';

            $isSandbox = false;

            $publicKid      = setting('payglocal_api_key');
            $merchantId     = setting('payglocal_merchant');
            $privateKid     = setting('payglocal_secret_key');

            if (!$merchantId || !$publicKeyPath || !$privateKeyPath) {
                return response()->json(['success' => false, 'message' => 'PayGlocal credentials not configured.'], 400);
            }

            $user = User::find($request->user_id);
            if (!$user) {
                return response()->json(['success' => false, 'message' => 'User not found.'], 404);
            }

            $plan_id = $request->plan_id;
            $price = $request->price;
            $promotion_id = $request->promotion_id;
            $merchantTxnId = 'PGL_' . time() . rand(1000, 9999);

            // --- 1. JWE Encryption ---
            $keyEncryptionAlgorithmManager = new AlgorithmManager([new RSAOAEP256()]);
            $contentEncryptionAlgorithmManager = new AlgorithmManager([new A128CBCHS256()]);
            $compressionMethodManager = new CompressionMethodManager([new Deflate()]);

            $jweBuilder = new JWEBuilder(
                $keyEncryptionAlgorithmManager,
                $contentEncryptionAlgorithmManager,
                $compressionMethodManager
            );

            $jweKey = JWKFactory::createFromKeyFile(
                $publicKeyPath,
                null,
                [
                    'kid' => $publicKid,
                    'use' => 'enc',
                    'alg' => 'RSA-OAEP-256',
                ]
            );

            $jweHeader = [
                'issued-by' => $merchantId,
                'enc' => 'A128CBC-HS256',
                'exp' => 30000,
                'iat' => (string) round(microtime(true) * 1000),
                'alg' => 'RSA-OAEP-256',
                'kid' => $publicKid,
            ];

            $payload = json_encode([
                "merchantTxnId" => $merchantTxnId,
                "merchantUniqueId" => $this->generateRandomString(16),
                "paymentData" => [
                    "totalAmount" => (string) $price,
                    "txnCurrency" => "INR",
                    "billingData" => [
                        "firstName" => $user->first_name ?? $user->name ?? 'Customer',
                        "lastName" => $user->last_name ?? ' ',
                        "emailId" => $user->email,
                    ]
                ],
                "merchantCallbackURL" => url('/api/payglocal/callback-api') . '?plan_id=' . $plan_id . '&user_id=' . $user->id . '&promotion_id=' . $promotion_id,
            ]);

            $jwe = $jweBuilder->create()->withPayload($payload)->withSharedProtectedHeader($jweHeader)->addRecipient($jweKey)->build();
            $jweSerializer = new CompactSerializer();
            $jweToken = $jweSerializer->serialize($jwe, 0);

            // --- 2. JWS Signing ---
            $jwsAlgorithmManager = new AlgorithmManager([new RS256()]);
            $jwsBuilder = new JWSBuilder($jwsAlgorithmManager);

            $jwsKey = JWKFactory::createFromKeyFile(
                $privateKeyPath,
                null,
                [
                    'kid' => $privateKid,
                    'use' => 'sig',
                ]
            );

            $jwsHeader = [
                'issued-by' => $merchantId,
                'is-digested' => 'true',
                'alg' => 'RS256',
                'x-gl-enc' => 'true',
                'x-gl-merchantId' => $merchantId,
                'kid' => $privateKid,
            ];

            $hashedPayload = base64_encode(hash('sha256', $jweToken, true));
            $jwsPayload = json_encode([
                'digest' => $hashedPayload,
                'digestAlgorithm' => "SHA-256",
                'exp' => 300000,
                'iat' => (string) round(microtime(true) * 1000),
            ]);

            $jws = $jwsBuilder->create()->withPayload($jwsPayload)->addSignature($jwsKey, $jwsHeader)->build();
            $jwsSerializer = new JwsCompactSerializer();
            $jwsToken = $jwsSerializer->serialize($jws, 0);

            // --- 3. API Call ---
            $endpoint = $isSandbox
                ? 'https://api.uat.payglocal.in/gl/v1/payments/initiate/paycollect'
                : 'https://api.prod.payglocal.in/gl/v1/payments/initiate/paycollect';

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $endpoint,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $jweToken,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: text/plain',
                    'x-gl-token-external: ' . $jwsToken,
                ],
                CURLOPT_TIMEOUT => 60,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $result = json_decode($response, true);

            if ($httpCode === 200 && isset($result['data']['redirectUrl'])) {
                return response()->json([
                    'success' => true,
                    'redirect_url' => $result['data']['redirectUrl'],
                    'merchant_txn_id' => $merchantTxnId
                ]);
            }

            Log::error('PayGlocal API Initiation Failed', ['response' => $result, 'http' => $httpCode]);
            return response()->json(['success' => false, 'message' => $result['message'] ?? 'Unable to initiate payment.'], 400);
        } catch (\Exception $e) {
            Log::error('PayGlocal API Exception: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Something went wrong.'], 500);
        }
    }

    public function handlePayGlocalSuccessApi(Request $request)
    {
        try {
            Log::info('===== PayGlocal Success API Called =====');
            Log::info('Request Data', $request->all());
            Log::info('Query Params', $request->query());

            // Token get karein
            $glToken = $request->input('x-gl-token');
            if (!$glToken) {
                Log::error('PayGlocal API: Token missing');
                return redirect()->away('neopurush://payment-failed?message=' . urlencode('Token missing'));
            }

            // JWT decode
            $tokenParts = explode('.', $glToken);
            if (count($tokenParts) !== 3) {
                Log::error('PayGlocal API: Invalid token format');
                return redirect()->away('neopurush://payment-failed?message=' . urlencode('Invalid token format'));
            }

            $base64Payload = strtr($tokenParts[1], '-_', '+/');
            $decodedString = base64_decode($base64Payload);
            $paymentData = json_decode($decodedString, true);

            if (!$paymentData) {
                Log::error('PayGlocal API: Invalid payload');
                return redirect()->away('neopurush://payment-failed?message=' . urlencode('Invalid payload'));
            }

            // Amount check
            $amount = $paymentData['Amount'] ?? $paymentData['amount'] ?? null;
            if (!$amount) {
                Log::error('PayGlocal API: Amount missing');
                return redirect()->away('neopurush://payment-failed?message=' . urlencode('Amount missing'));
            }

            // Status check
            if (($paymentData['status'] ?? '') !== 'SENT_FOR_CAPTURE') {
                Log::warning('PayGlocal API Payment Not Successful', ['status' => $paymentData['status']]);
                return redirect()->away('neopurush://payment-failed?message=' . urlencode('Payment not successful. Status: ' . ($paymentData['status'] ?? 'Unknown')));
            }

            $user_id = $request->query('user_id');
            $plan_id = $request->query('plan_id');
            $promotion_id = $request->query('promotion_id');
            $transaction_id = $paymentData['gid'] ?? $paymentData['x-gl-gid'] ?? null;

            if (!$user_id || !$plan_id || !$transaction_id) {
                Log::error('PayGlocal API: Missing required params', ['user_id' => $user_id, 'plan_id' => $plan_id, 'txn' => $transaction_id]);
                return redirect()->away('neopurush://payment-failed?message=' . urlencode('Missing required parameters'));
            }

            $user = User::find($user_id);
            $plan = Plan::find($plan_id);

            if (!$user) {
                Log::error("PayGlocal API: User not found for ID {$user_id}");
                return redirect()->away('neopurush://payment-failed?message=' . urlencode('User not found'));
            }

            if (!$plan) {
                Log::error("PayGlocal API: Plan not found for ID {$plan_id}");
                return redirect()->away('neopurush://payment-failed?message=' . urlencode('Plan not found'));
            }

            Subscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->update(['status' => 'inactive']);

            $start = now();
            $end = $this->get_plan_expiration_date(
                $start,
                $plan->duration,
                $plan->duration_value
            );

            $subscription = Subscription::create([
                'plan_id'      => $plan->id,
                'user_id'      => $user->id,
                'start_date'   => $start,
                'end_date'     => $end,
                'status'       => 'active',
                'amount'       => $amount,
                'payment_id'   => $transaction_id,
            ]);

            SubscriptionTransactions::create([
                'user_id'           => $user->id,
                'amount'            => $amount,
                'payment_type'      => 'payglocal',
                'payment_status'    => 'paid',
                'transaction_id'    => $transaction_id,
                'subscriptions_id'  => $subscription->id,
            ]);

            $user->update(['is_subscribe' => 1]);

            Log::info("PayGlocal API: Subscription Activated successfully for User ID {$user_id}, Plan ID {$plan_id}");

            return redirect()->away('neopurush://payment-success');
        } catch (\Exception $e) {
            Log::error('PayGlocal API Callback Exception: ' . $e->getMessage(), [
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);
            return redirect()->away('neopurush://payment-failed?message=' . urlencode('Server error'));
        }
    }

    public function SabPaisaPayment(Request $request)
    {
        // dd($request->all());
        try {

            // Gateway Credentials
            $apiKey      = setting('sabpaisa_api_key');
            $merchantId  = setting('sabpaisa_merchant');
            $secretKey   = setting('sabpaisa_secret_key');


            // Transaction Details
            $merchantTxnId = 'ORD_' . time() . rand(1000, 9999);
            $amount = (int)($request->price * 100);
            $timestamp     = time();

            $returnUrl = route('payment.success', [
                'gateway'      => 'sabpaisa',
                'plan_id'      => $request->plan_id,
                'user_id'      => auth()->id(),
            ]);

            // Generate Checksum
            $input = "{$merchantId}|{$merchantTxnId}|{$amount}|INR|{$timestamp}";
            $checksum = hash_hmac('sha256', $input, $secretKey);

            $payload = [
                "merchantId"      => $merchantId,
                "merchantTxnId"   => $merchantTxnId,
                "amount"          => $amount,
                "currency"        => "INR",
                "customerName"    => auth()->user()->first_name,
                "customerEmail"   => auth()->user()->email,
                "customerPhone"   => auth()->user()->mobile,
                "returnUrl"       => $returnUrl,
                "checksum"        => $checksum,
                "timestamp"       => $timestamp,
            ];

            $response = Http::withHeaders([
                'X-Api-Key' => $apiKey,
                'Content-Type' => 'application/json',
            ])->post(
                'https://merchant-api.sabpaisa.in/api/v2/payments',
                $payload
            );

            // dd($response->body());

            if (!$response->successful()) {

                return response()->json([
                    'status' => false,
                    'message' => 'Unable to create payment session.',
                    'response' => $response->json()
                ]);
            }

            $result = $response->json();
            return response()->json([
                'status' => true,
                'redirect' => $result['checkoutUrl'] . '?clientSecret=' . $result['clientSecret']
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    public function SabPaisaPaymentApi(Request $request)
    {
        try {

            // Gateway Credentials
            $apiKey      = setting('sabpaisa_api_key');
            $merchantId  = setting('sabpaisa_merchant');
            $secretKey   = setting('sabpaisa_secret_key');

            $user_id = $request->user_id;
            $plan_id = $request->plan_id;
            $price = $request->price;

            $user = user::find($user_id);

            // Transaction Details
            $merchantTxnId = 'ORD_' . time() . rand(1000, 9999);
            $amount = (int)($request->price * 100);
            $timestamp     = time();

            $returnUrl = url('/api/sabpaisa/success') .
                '?user_id=' . $user_id .
                '&plan_id=' . $plan_id;

            // Generate Checksum
            $input = "{$merchantId}|{$merchantTxnId}|{$amount}|INR|{$timestamp}";
            $checksum = hash_hmac('sha256', $input, $secretKey);

            $payload = [
                "merchantId"      => $merchantId,
                "merchantTxnId"   => $merchantTxnId,
                "amount"          => $amount,
                "currency"        => "INR",
                "customerName"    => $user->first_name ?? 'Customer',
                "customerEmail"   => $user->email ?? 'test@example.com',
                "customerPhone"   => $user->mobile ?? '9999999999',
                "returnUrl"       => $returnUrl,
                "checksum"        => $checksum,
                "timestamp"       => $timestamp,
            ];

            $response = Http::withHeaders([
                'X-Api-Key' => $apiKey,
                'Content-Type' => 'application/json',
            ])->post(
                'https://merchant-api.sabpaisa.in/api/v2/payments',
                $payload
            );

            if (!$response->successful()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Unable to create payment session.',
                    'response' => $response->json()
                ]);
            }

            $result = $response->json();
            return response()->json([
                'status' => true,
                'redirect' => $result['checkoutUrl'] . '?clientSecret=' . $result['clientSecret']
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    public function SabPaisaSuccessApi(Request $request)
    {
        try {

            Log::info('===== SabPaisa Success API Called =====');
            Log::info('Request Data', $request->all());
            Log::info('Query Params', $request->query());

            if (strtoupper($request->status) !== 'SUCCESS') {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment failed.'
                ], 400);
            }

            Log::info('Payment Status Success');

            $user_id = $request->query('user_id');
            $plan_id = $request->query('plan_id');
            $amount =  $request->paid_amount;
            $transaction_id =  $request->transaction_id;


            $user = User::findOrFail($user_id);
            $plan = Plan::findOrFail($plan_id);

            // deactivate old subscriptions
            Subscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->update(['status' => 'inactive']);

            $start = now();
            $end = $this->get_plan_expiration_date(
                $start,
                $plan->duration,
                $plan->duration_value
            );

            $subscription = Subscription::create([
                'plan_id'      => $plan->id,
                'user_id'      => $user->id,
                'start_date'   => $start,
                'end_date'     => $end,
                'status'       => 'active',
                'amount'       => $amount,
                'payment_id'   => $transaction_id,
            ]);

            SubscriptionTransactions::create([
                'user_id'           => $user->id,
                'amount'            => $amount,
                'payment_type'      => 'sabpaisa',
                'payment_status'    => 'paid',
                'transaction_id'    => $transaction_id,
                'subscriptions_id' => $subscription->id,
            ]);

            $user->update(['is_subscribe' => 1]);

            return redirect()->away('neopurush://payment-success');

            // return response()->json([
            //     'status' => true,
            //     'message' => 'Subscription activated successfully.',
            // ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    protected function PayUPayment(Request $request)
    {
        try {

            $payuKey = GetpaymentMethod('payu_publickey');
            $payuSalt = GetpaymentMethod('payu_saltkey');

            $baseUrl = 'https://secure.payu.in/_payment';
            // $baseUrl = 'https://test.payu.in/_payment';

            $txnid = 'PAYU_' . uniqid();

            $amount = number_format((float) $request->price, 2, '.', '');

            $firstname = auth()->user()->name ?? 'Customer';
            $email = auth()->user()->email ?? 'customer@example.com';
            $phone = auth()->user()->phone ?? '9999999999';

            $plan_id = $request->plan_id;
            $promotion_id = $request->promotion_id;

            $productinfo = 'Subscription Plan';

            $surl = url('/payment/success')
                . '?gateway=payu'
                . '&plan_id=' . $plan_id
                . '&promotion_id=' . $promotion_id;

            $furl = url('/payment/cancel');

            $hashString =
                $payuKey . '|' .
                $txnid . '|' .
                $amount . '|' .
                $productinfo . '|' .
                $firstname . '|' .
                $email .
                '|||||||||||' .
                $payuSalt;

            $hash = strtolower(hash('sha512', $hashString));

            return response()->json([
                'payu' => true,
                'action' => $baseUrl,
                'data' => [
                    'key' => $payuKey,
                    'txnid' => $txnid,
                    'amount' => $amount,
                    'productinfo' => $productinfo,
                    'firstname' => $firstname,
                    'email' => $email,
                    'phone' => $phone,
                    'surl' => $surl,
                    'furl' => $furl,
                    'hash' => $hash,
                    'service_provider' => '',
                ]
            ]);
        } catch (\Exception $e) {

            Log::error('PayU Error', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function PayUPaymentApi(Request $request)
    {
        try {

            $request->validate([
                'plan_id' => 'required',
                'price' => 'required',
                'user_id' => 'required',
                'promotion_id' => 'nullable'
            ]);

            $payuKey = GetpaymentMethod('payu_publickey');
            $payuSalt = GetpaymentMethod('payu_saltkey');

            if (!$payuKey || !$payuSalt) {

                return response()->json([
                    'success' => false,
                    'message' => 'PayU credentials missing'
                ], 400);
            }

            $user = User::find($request->user_id);

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            $txnid = 'PAYU' . time() . rand(100, 999);

            $amount = number_format((float) $request->price, 2, '.', '');

            $firstname = $user->name ?? 'Customer';
            $email = $user->email ?? 'test@example.com';
            $phone = $user->phone ?? '9999999999';
            $productinfo = 'Subscription Plan';

            $callbackUrl =
                url('/api/payment/payu/callback')
                . '?plan_id=' . $request->plan_id
                . '&promotion_id=' . ($request->promotion_id ?? '')
                . '&user_id=' . $user->id;

            $hashString =
                $payuKey . '|' .
                $txnid . '|' .
                $amount . '|' .
                $productinfo . '|' .
                $firstname . '|' .
                $email .
                '|||||||||||' .
                $payuSalt;

            $hash = strtolower(
                hash('sha512', $hashString)
            );

            return response()->json([
                'success' => true,

                'payment_data' => [
                    'key' => $payuKey,
                    'txnid' => $txnid,
                    'amount' => $amount,
                    'productinfo' => $productinfo,
                    'firstname' => $firstname,
                    'email' => $email,
                    'phone' => $phone,
                    'surl' => $callbackUrl,
                    'furl' => $callbackUrl,
                    'hash' => $hash,
                    'environment' => 'production',
                ]
            ]);
        } catch (\Exception $e) {

            Log::error('PayU API Error', [
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function generatePayUHash(Request $request)
    {
        try {
            $request->validate(['hash_string' => 'required|string']);

            $payuSalt = GetpaymentMethod('payu_saltkey');

            if (!$payuSalt) {
                return response()->json([
                    'status' => false,
                    'message' => 'PayU salt missing'
                ], 400);
            }

            $finalString = $request->hash_string . $payuSalt;
            $hash = strtolower(hash('sha512', $finalString));

            return response()->json([
                'status' => true,
                'hash' => $hash
            ]);
        } catch (\Exception $e) {
            Log::error('PayU Hash Error', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function payuCallbackApi(Request $request)
    {
        try {

            if (($request->status ?? '') !== 'success') {
                return response()->json([
                    'success' => false
                ]);
            }

            $user_id = $request->user_id;
            $plan_id = $request->plan_id;
            $amount = $request->amount ?? 0;
            $transaction_id = $request->txnid;
            $user = User::find($user_id);

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ]);
            }

            // HASH VERIFY
            $payuKey = GetpaymentMethod('payu_publickey');
            $payuSalt = GetpaymentMethod('payu_saltkey');

            $hashSequence =
                $payuSalt . '|' .
                $request->status . '|||||||||||' .
                $request->email . '|' .
                $request->firstname . '|' .
                $request->productinfo . '|' .
                $request->amount . '|' .
                $request->txnid . '|' .
                $payuKey;

            $generatedHash = strtolower(
                hash('sha512', $hashSequence)
            );

            if ($generatedHash != strtolower($request->hash)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hash mismatch'
                ]);
            }

            // DUPLICATE CHECK
            $alreadyExists = SubscriptionTransactions::where(
                'transaction_id',
                $transaction_id
            )->exists();

            if ($alreadyExists) {
                return redirect()->away('neopurush://payment-success');
            }

            Subscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->update([
                    'status' => 'inactive'
                ]);

            $plan = Plan::findOrFail($plan_id);
            $start_date = now();

            $end_date = now()->addDays(
                $plan->duration_value ?? 30
            );

            $subscription = Subscription::create([
                'plan_id' => $plan->id,
                'user_id' => $user->id,
                'start_date' => $start_date,
                'end_date' => $end_date,
                'status' => 'active',
                'amount' => $plan->price,
                'name' => $plan->name,
            ]);

            SubscriptionTransactions::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'payment_type' => 'payu',
                'payment_status' => 'paid',
                'transaction_id' => $transaction_id,
                'subscriptions_id' => $subscription->id,
            ]);

            $user->update([
                'is_subscribe' => 1
            ]);

            return redirect()->away('neopurush://payment-success');
            // return response()->json([
            //     'status' => true,
            //     'message' => 'Plan activated'
            // ]);

        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    protected function RazorpayPayment(Request $request, $price)
    {
        $baseURL = env('APP_URL');
        $razorpayKey = GetpaymentMethod('razorpay_publickey');
        $razorpaySecret = GetpaymentMethod('razorpay_secretkey');
        $plan_id = $request->input('plan_id');
        $promotion_id = $request->input('promotion_id');
        $priceInPaise = $price * 100;
        $currency = GetcurrentCurrency();
        $formattedCurrency = strtoupper(strtolower($currency));
        $api = new \Razorpay\Api\Api($razorpayKey, $razorpaySecret);

        try {

            $amount = $price * 100; // Convert to paisa
            $razorpayKey = GetpaymentMethod('razorpay_publickey');

            $order = $api->order->create([
                'receipt' => 'order_' . time(),
                'amount' => $priceInPaise,
                'currency' => $formattedCurrency,
                'payment_capture' => 1
            ]);

            session(['razorpay_order_id' => $order['id']]);

            return response()->json([
                'key' => $razorpayKey,
                'amount' => $amount,
                'currency' => $formattedCurrency,
                'name' => config('app.name'),
                'description' => 'Subscription Payment',
                'plan_id' => $plan_id,
                'order_id' => $order['id'],
                'success_url' => route('payment.success'),
                'prefill' => [
                    'name' => auth()->user()->name ?? '',
                    'email' => auth()->user()->email ?? '',
                    'contact' => auth()->user()->phone ?? ''
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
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
        $amountPaise = round($request->amount, 2);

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

    public function ZwithAPISuccess() {}

    public function zwitchPaymentSuccess(Request $request)
    {
        try {

            $data = decrypt($request->state);

            $user_id      = $data['user_id'];
            $plan_id      = $data['plan_id'];
            $promotion_id = $data['promotion_id'];
            $amount       = $data['amount'];
            $payment_id   = $request->payment_id;
            // basic validation

            if (!$user_id || !$plan_id || !$amount || !$payment_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Missing required parameters'
                ], 400);
            }

            $user = User::findOrFail($user_id);
            $plan = Plan::findOrFail($plan_id);

            // deactivate old subscriptions
            Subscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->update(['status' => 'inactive']);

            $start = now();
            $end = $this->get_plan_expiration_date(
                $start,
                $plan->duration,
                $plan->duration_value
            );

            $subscription = Subscription::create([
                'plan_id'      => $plan->id,
                'user_id'      => $user->id,
                'start_date'   => $start,
                'end_date'     => $end,
                'status'       => 'active',
                'amount'       => $amount,
                'promotion_id' => $promotion_id,
                'payment_id'   => $payment_id,
            ]);

            SubscriptionTransactions::create([
                'user_id'           => $user->id,
                'amount'            => $amount,
                'payment_type'      => 'zwitch',
                'payment_status'    => 'paid',
                'transaction_id'    => $payment_id,
                'subscriptions_id' => $subscription->id,
            ]);

            $user->update(['is_subscribe' => 1]);

            return redirect()->route('zredirect');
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
                    // "notify_url" => url('/payment/cashfree/webhook'),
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
                    // "notify_url" => url('/payment/cashfree/webhook'),
                ],
            ];

            Log::info("Payload", $payload);

            // API Request
            $response = Http::withHeaders([
                "Content-Type"   => "application/json",
                "x-client-id"    => $clientId,
                "x-client-secret" => $clientSecret,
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

    protected function PaystackPayment(Request $request)
    {
        $baseURL = env('APP_URL');


        $paystackSecretKey = GetpaymentMethod('paystack_secretkey');
        $price = $request->input('price');
        $plan_id = $request->input('plan_id');
        $priceInKobo = $price * 100; // Paystack uses kobo

        $currency = GetcurrentCurrency();
        $formattedCurrency = strtoupper(strtolower($currency));


        // Create a new Paystack payment
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $paystackSecretKey,
        ])->post('https://api.paystack.co/transaction/initialize', [
            'email' => auth()->user()->email, // Get user email from authenticated user
            'amount' => $priceInKobo,
            'currency' => $formattedCurrency,
            'callback_url' => $baseURL . '/payment/success?gateway=paystack',
            'metadata' => [
                'plan_id' => $plan_id,
            ],
        ]);

        $responseBody = $response->json();

        if ($responseBody['status']) {
            return response()->json([
                'success' => true,
                'redirect' => $responseBody['data']['authorization_url'],
            ]);
        } else {

            $message = isset($responseBody['message']) ? $responseBody['message'] : 'Something went wrong, choose a different method';

            return response()->json(['error' => $message], 400);
        }
    }
    /**
     * Check if Paystack allows USD for this account
     */
    private function isUSDAllowedByPaystack()
    {
        $paystackSecretKey = GetpaymentMethod('paystack_secretkey');

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $paystackSecretKey,
        ])->get('https://api.paystack.co/transaction/currencies');

        $responseBody = $response->json();

        if (isset($responseBody['status']) && $responseBody['status']) {
            $currencies = array_column($responseBody['data'], 'currency');
            Log::info("Supported currencies from Paystack: " . implode(', ', $currencies));
            return in_array('USD', $currencies);
        }

        return false; // Default to false if API fails
    }

    protected function PayPalPayment(Request $request)
    {
        $baseURL = env('APP_URL');
        $price = $request->input('price');
        $plan_id = $request->input('plan_id');

        // Validate price
        if (!is_numeric($price) || $price <= 0) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Invalid price value.'], 400);
            }
            return redirect()->back()->withErrors('Invalid price value.');
        }

        try {
            // Get Access Token
            $accessToken = $this->getAccessToken();

            // Create Payment
            $payment = $this->createPayment($accessToken, $price, $plan_id);

            \Log::info('PayPal createPayment response', ['payment' => $payment]);

            if (isset($payment['links'])) {
                foreach ($payment['links'] as $link) {
                    if ($link['rel'] === 'approval_url') {
                        return response()->json(['success' => true, 'redirect' => $link['href']]);
                    }
                }
            }

            \Log::warning('PayPal payment creation failed', ['payment' => $payment]);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Payment creation failed.'], 400);
            }
            return redirect()->back()->withErrors('Payment creation failed.');
        } catch (\Exception $ex) {
            \Log::error('PayPal payment processing exception', ['error' => $ex->getMessage()]);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Payment processing failed: ' . $ex->getMessage()], 400);
            }
            return redirect()->back()->withErrors('Payment processing failed: ' . $ex->getMessage());
        }
    }

    protected function FlutterwavePayment(Request $request)
    {
        try {
            $baseURL = env('APP_URL');
            $flutterwaveKey = GetpaymentMethod('flutterwave_publickey');
            $price = $request->input('price');
            $plan_id = $request->input('plan_id');
            $currency = GetcurrentCurrency();
            $formattedCurrency = strtoupper(strtolower($currency));

            $logo = GetSettingValue('mini_logo') ? setBaseUrlWithFileName(GetSettingValue('mini_logo'), 'image', 'logos') :  asset(setting('mini_logo'));

            // Generate unique transaction reference
            $tx_ref = 'FLW-' . uniqid() . '-' . time();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'public_key' => $flutterwaveKey,
                    'tx_ref' => $tx_ref,
                    'amount' => $price,
                    'currency' => $formattedCurrency,
                    'country' => 'NG',
                    'payment_options' => 'card',
                    'customer' => [
                        'email' => auth()->user()->email,
                        'name' => auth()->user()->name ?? 'Customer',
                        'phonenumber' => auth()->user()->phone ?? ''
                    ],
                    'meta' => [
                        'plan_id' => $plan_id
                    ],
                    'customizations' => [
                        'title' => config('app.name', 'Subscription Payment'),
                        'description' => 'Payment for Plan #' . $plan_id,
                        'logo' => $logo
                    ],
                    'redirect_url' => $baseURL . '/payment/success?gateway=flutterwave'
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Flutterwave Payment Error:', [
                'error' => $e->getMessage(),
                'user' => auth()->user()->email
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Payment initialization failed: ' . $e->getMessage()
            ], 400);
        }
    }
    protected function CinetPayment(Request $request)
    {
        $siteId = GetpaymentMethod('cinet_siteid');
        $apiKey = GetpaymentMethod('cinet_api_key');
        $secretKey = GetpaymentMethod('cinet_Secret_key');

        $price = $request->input('price');
        $plan_id = $request->input('plan_id');

        $priceFormatted = number_format((float)$price, 2, '.', '');

        $currency = GetcurrentCurrency();
        $formattedCurrency = strtoupper($currency);

        $transactionId = uniqid(); // Unique per payment

        $data = [
            'apikey' => $apiKey,
            'site_id' => $siteId,
            'transaction_id' => $transactionId,
            'amount' => $priceFormatted,
            'currency' => $formattedCurrency,
            'description' => 'Plan purchase #' . $plan_id,
            'return_url' => url('/payment/success?gateway=cinet'),
            // 'notify_url' => url('/payment/webhook/cinet'),
            'channels' => 'ALL',
            'lang' => 'en',
        ];

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post('https://api-checkout.cinetpay.com/v2/payment', $data);

            $responseBody = $response->json();

            if ($response->successful() && isset($responseBody['data']['payment_url'])) {
                if ($request->ajax()) {
                    return response()->json([
                        'redirect' => $responseBody['data']['payment_url']
                    ]);
                }
                return redirect()->away($responseBody['data']['payment_url']);
            } else {
                return redirect()->back()->withErrors('Payment failed: ' . json_encode($responseBody));
            }
        } catch (\Exception $e) {
            return redirect()->back()->withErrors('Connection error: ' . $e->getMessage());
        }
    }




    protected function SadadPayment(Request $request)
    {
        $baseURL = env('APP_URL');
        $price = $request->input('price');
        $plan_id = $request->input('plan_id');
        $response = $this->makeSadadPaymentRequest($price, $plan_id);
        if ($response->isSuccessful()) {
            return redirect($response->redirect_url);
        } else {
            return redirect()->back()->withErrors('Payment initiation failed: ' . $response->message);
        }
    }

    protected function AirtelPayment(Request $request)
    {
        $baseURL = env('APP_URL');
        $price = $request->input('price');
        $plan_id = $request->input('plan_id');

        $response = $this->makeAirtelPaymentRequest($price, $plan_id);

        if ($response->isSuccessful()) {
            return redirect($response->redirect_url);
        } else {
            return redirect()->back()->withErrors('Payment initiation failed: ' . $response->message);
        }
    }

    protected function PhonePePayment(Request $request)
    {
        $baseURL = env('APP_URL');
        $price = $request->input('price');
        $plan_id = $request->input('plan_id');

        $response = $this->makePhonePePaymentRequest($price, $plan_id);

        if ($response->isSuccessful()) {
            return redirect($response->payment_url);
        } else {
            return redirect()->back()->withErrors('Payment initiation failed: ' . $response->message);
        }
    }

    protected function MidtransPayment(Request $request)
    {
        $serverKey = GetpaymentMethod('midtrans_server_key');
        Config::$serverKey = $serverKey;
        Config::$isProduction = false;
        try {
            $price = $request->input('price');
            $plan_id = $request->input('plan_id');
            $currency = GetcurrentCurrency();

            $grossAmount = (int) round($price);
            $transactionDetails = [
                'order_id' => uniqid(),
                'gross_amount' => $grossAmount,
            ];

            $customerDetails = [
                'first_name' => auth()->user()->name,
                'email' => auth()->user()->email,
            ];

            $transaction = [
                'transaction_details' => $transactionDetails,
                'customer_details' => $customerDetails,
            ];

            $snapToken = Snap::getSnapToken($transaction);
            $clientKey = GetpaymentMethod('midtrans_client_id');
            return response()->json(['snapToken' => $snapToken, 'clientKey' => $clientKey]);
        } catch (\Exception $e) {
            return redirect()->back()->withErrors('Payment initiation failed: ' . $e->getMessage());
        }
    }

    private function getAccessToken()
    {
        $clientId =  GetpaymentMethod('paypal_clientid');
        $clientSecret = GetpaymentMethod('paypal_secretkey');

        $client = new Client();
        $response = $client->post('https://api.sandbox.paypal.com/v1/oauth2/token', [
            'auth' => [$clientId, $clientSecret],
            'form_params' => [
                'grant_type' => 'client_credentials',
            ],
        ]);

        $data = json_decode($response->getBody(), true);
        return $data['access_token'];
    }

    private function createPayment($accessToken, $price, $planId)
    {
        $baseURL = env('APP_URL');
        $currency = GetcurrentCurrency();
        $formattedCurrency = strtoupper(strtolower($currency));

        $client = new Client();
        $response = $client->post('https://api.sandbox.paypal.com/v1/payments/payment', [
            'headers' => [
                'Authorization' => "Bearer $accessToken",
                'Content-Type' => 'application/json',
            ],
            'json' => [
                'intent' => 'sale',
                'payer' => [
                    'payment_method' => 'paypal',
                ],
                'transactions' => [[
                    'amount' => [
                        'total' => $price,
                        'currency' =>  $formattedCurrency,
                    ],
                    'description' => 'Payment for plan ID: ' . $planId,
                    'item_list' => [
                        'items' => [[
                            'name' => 'Subscription Plan',
                            'sku' => $planId,
                            'price' => $price,
                            'currency' => $formattedCurrency,
                            'quantity' => 1
                        ]]
                    ]
                ]],
                'redirect_urls' => [
                    'return_url' => $baseURL . '/payment/success?gateway=paypal',
                    'cancel_url' => $baseURL . '/payment/cancel',
                ],
            ],
        ]);

        return json_decode($response->getBody(), true);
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
            case 'zwitch':
                return $this->handleZwitchSuccess($request);
            case 'paypal':
                return $this->handlePayPalSuccess($request);
            case 'flutterwave':
                return $this->handleFlutterwaveSuccess($request);
            case 'payu':
                return $this->handlePayUSuccess($request);
            case 'sabpaisa':
                return $this->handleSabPaisaSuccess($request);
            case 'payglocal':
                return $this->handlePayGlocalSuccess($request);
            case 'cashfree':
                return $this->handleCashfreeSuccess($request);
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

    protected function handlePaymentSuccess($plan_id, $amount, $payment_type, $transaction_id, $promotion_id = null, $user_id = null, $mandate_id = null)
    {

        //  USER RESOLVE (API + AUTH SAFE)
        $user = $user_id ? User::find($user_id) : Auth::user();

        if (!$user) {
            Log::error("User not found", ['user_id' => $user_id]);
            return;
        }

        //  FINAL USER ID (single source of truth )
        $finalUserId = $user->id;

        //  DUPLICATE PROTECTION (VERY IMPORTANT)
        if (SubscriptionTransactions::where('transaction_id', $transaction_id)->exists()) {
            Log::info("Duplicate transaction skipped", ['txn' => $transaction_id]);
            return;
        }

        //  REMOVE this (rocketpay me galat ho raha tha)
        // Subscription::where('user_id', $user->id)->where('status', 'active')->update(['status' => 'inactive']);

        $plan = Plan::findOrFail($plan_id);
        $limitation_data = PlanlimitationMappingResource::collection($plan->planLimitation);

        $start_date = now();
        $end_date = $this->get_plan_expiration_date($start_date, $plan->duration, $plan->duration_value);

        // =========================
        // PRICE CALCULATION (same)
        // =========================
        $basePrice = $plan->price;

        if ($plan->discount_percentage > 0) {
            $basePrice -= ($plan->price * $plan->discount_percentage / 100);
        }

        $discountedPrice = $basePrice;
        $couponDiscount = 0;

        if ($promotion_id) {
            $promotion = Coupon::find($promotion_id);
            if ($promotion) {
                if ($promotion->discount_type == 'fixed') {
                    $couponDiscount = $promotion->discount;
                } else {
                    $couponDiscount = ($basePrice * $promotion->discount) / 100;
                }

                $couponDiscount = min($couponDiscount, $basePrice);
                $discountedPrice -= $couponDiscount;
            }
        }

        $taxes = Tax::active()->get();
        $totalTax = 0;

        foreach ($taxes as $tax) {
            if ($tax->type == 'fixed') {
                $totalTax += $tax->value;
            } else {
                $totalTax += ($discountedPrice * $tax->value) / 100;
            }
        }

        $totalAmount = $discountedPrice + $totalTax;

        // =========================
        //  ROCKETPAY FLOW
        // =========================
        if ($mandate_id) {

            $subscription = Subscription::where('mandate_id', $mandate_id)->latest()->first();

            if (!$subscription) {
                Log::error("Rocketpay mandate not found", ['mandate_id' => $mandate_id]);
                return;
            }

            $subscription->update([
                'status' => 'active',
                'start_date' => now(),
                'end_date' => $end_date,
                'amount' => $plan->price,
                'discount_percentage' => $plan->discount_percentage,
                'coupon_discount' => $couponDiscount,
                'promotion_id' => $promotion_id,
                'tax_amount' => $totalTax,
                'total_amount' => $totalAmount,
                'name' => $plan->name,
                'identifier' => $plan->identifier,
                'type' => $plan->duration,
                'duration' => $plan->duration_value,
                'level' => $plan->level,
                'plan_type' => $limitation_data ? json_encode($limitation_data) : null,
                'payment_id' => $transaction_id, //  important
            ]);
        } else {

            // =========================
            // NORMAL GATEWAY FLOW (same)
            // =========================

            // deactivate only here (NOT rocketpay)
            Subscription::where('user_id', $finalUserId)
                ->where('status', 'active')
                ->update(['status' => 'inactive']);

            $subscription = Subscription::create([
                'plan_id' => $plan_id,
                'user_id' => $finalUserId,
                'device_id' => optional($user->devices)->pluck('device_id')->first(),
                'start_date' => now(),
                'end_date' => $end_date,
                'status' => 'active',
                'amount' => $plan->price,
                'discount_percentage' => $plan->discount_percentage,
                'coupon_discount' => $couponDiscount,
                'promotion_id' => $promotion_id,
                'tax_amount' => $totalTax,
                'total_amount' => $totalAmount,
                'name' => $plan->name,
                'identifier' => $plan->identifier,
                'type' => $plan->duration,
                'duration' => $plan->duration_value,
                'level' => $plan->level,
                'plan_type' => $limitation_data ? json_encode($limitation_data) : null,
                'payment_id' => $transaction_id,
            ]);
        }

        // =========================
        // TRANSACTION SAVE
        // =========================
        SubscriptionTransactions::create([
            'user_id' => $finalUserId,
            'amount' => $amount,
            'payment_type' => $payment_type,
            'payment_status' => 'paid',
            'tax_data' => $taxes->isEmpty() ? null : json_encode($taxes),
            'transaction_id' => $transaction_id,
            'subscriptions_id' => $subscription->id,
        ]);

        // =========================
        // USER UPDATE
        // =========================
        $user->update(['is_subscribe' => 1]);

        // =========================
        // RESPONSE SAME
        // =========================
        $response = new SubscriptionResource($subscription);
        $this->sendNotificationOnsubscription('new_subscription', $response);

        return redirect('payment-history')->with('success', [
            'title' => 'Payment Successful!',
            'message' => 'Your subscription has been activated successfully.',
            'plan_name' => $plan->name,
            'amount' => Currency::format($amount),
            'valid_until' => Carbon::parse($end_date)->format('Y-m-d'),
        ]);
    }
    protected function handlePayGlocalSuccess(Request $request)
    {
        try {
            $glToken = $request->input('x-gl-token');

            if (!$glToken) {
                Log::error('PayGlocal: Token missing');
                return redirect('/')->with('error', 'PayGlocal token missing.');
            }

            // JWT decode
            $tokenParts = explode('.', $glToken);
            if (count($tokenParts) !== 3) {
                return redirect('/')->with('error', 'Invalid PayGlocal token format.');
            }

            $base64Payload = strtr($tokenParts[1], '-_', '+/');
            $decodedString = base64_decode($base64Payload);
            $paymentData = json_decode($decodedString, true);

            if (!$paymentData) {
                return redirect('/')->with('error', 'Could not decode PayGlocal response.');
            }

            // ✅ CASE SENSITIVE FIX: Amount aur amount dono handle
            $amount = $paymentData['Amount'] ?? $paymentData['amount'] ?? null;

            if (!$amount) {
                Log::error('PayGlocal: Amount not found', ['data' => $paymentData]);
                return redirect('/')->with('error', 'Payment amount missing.');
            }

            // Success check
            if (($paymentData['status'] ?? '') !== 'SENT_FOR_CAPTURE') {
                Log::warning('PayGlocal Payment Not Successful', ['status' => $paymentData['status']]);
                return redirect('/')->with('error', 'Payment was not successful. Status: ' . ($paymentData['status'] ?? 'Unknown'));
            }

            $plan_id = $request->input('plan_id');
            $user_id = $request->input('user_id');

            // ✅ GID fix
            $transaction_id = $paymentData['gid'] ?? $paymentData['x-gl-gid'] ?? null;

            if (!$transaction_id) {
                return redirect('/')->with('error', 'Transaction ID missing.');
            }

            // ==========================================
            // MANUALLY LOGIN (Bina request()->session() use kiye)
            // ==========================================
            $user = \App\Models\User::find($user_id);
            if (!$user) {
                Log::error('PayGlocal: User not found', ['user_id' => $user_id]);
                return redirect('/')->with('error', 'User not found.');
            }

            // Auth::login($user); // <- Agar API route hai toh session crash karega, isliye isko Auth::loginUsingId se replace kiya
            \Illuminate\Support\Facades\Auth::loginUsingId($user->id, true);

            // ==========================================
            // PROCESS PAYMENT
            // ==========================================
            $this->handlePaymentSuccess(
                $plan_id,
                $amount,
                'payglocal',
                $transaction_id,
                null,
                $user_id
            );

            return redirect('payment-history')->with('success', [
                'title' => 'Payment Successful!',
                'message' => 'Your subscription has been activated successfully via PayGlocal.'
            ]);
        } catch (\Exception $e) {
            Log::error('PayGlocal Callback Error: ' . $e->getMessage(), [
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);
            return redirect('/')->with('error', 'Error processing PayGlocal payment.');
        }
    }
    protected function handleSabPaisaSuccess(Request $request)
    {
        try {

            if (strtoupper($request->status) != 'SUCCESS') {
                return redirect('/')->with('error', 'Payment Failed');
            }

            return $this->handlePaymentSuccess(
                $request->plan_id,
                $request->paid_amount,
                'sabpaisa',
                $request->transaction_id,
                $request->promotion_id,
                $request->user_id
            );
        } catch (\Exception $e) {

            return redirect('/')->with('error', $e->getMessage());
        }
    }

    protected function handlePayUSuccess(Request $request)
    {
        try {
            Log::info('PayU Success Response', [
                'response' => $request->all()
            ]);

            if (($request->status ?? '') != 'success') {
                return redirect('/')
                    ->with('error', 'Payment failed');
            }

            $payuKey = GetpaymentMethod('payu_publickey');
            $payuSalt = GetpaymentMethod('payu_saltkey');

            // HASH VERIFY
            $hashSequence =
                $payuSalt . '|' .
                $request->status . '|||||||||||' .
                $request->email . '|' .
                $request->firstname . '|' .
                $request->productinfo . '|' .
                $request->amount . '|' .
                $request->txnid . '|' .
                $payuKey;

            $generatedHash = strtolower(
                hash('sha512', $hashSequence)
            );

            if ($generatedHash != strtolower($request->hash)) {
                Log::error('PayU Hash Mismatch', [
                    'generated_hash' => $generatedHash,
                    'payu_hash' => $request->hash
                ]);
                return redirect('/')
                    ->with('error', 'Payment verification failed');
            }

            $transaction_id = $request->txnid;
            $plan_id = $request->plan_id;
            $promotion_id = $request->promotion_id ?? null;
            $amount = $request->amount;

            // LOGIN USER SAME AS EASEBUZZ
            $user = User::where(
                'email',
                $request->email
            )->first();

            if (!$user) {

                return redirect('/')
                    ->with('error', 'User not found');
            }

            Auth::loginUsingId($user->id, true);

            $request->session()->save();

            return $this->handlePaymentSuccess(
                $plan_id,
                $amount,
                'payu',
                $transaction_id,
                $promotion_id
            );
        } catch (\Exception $e) {

            Log::error("PayU Success Error: " . $e->getMessage());

            return redirect('/')
                ->with('error', $e->getMessage());
        }
    }

    protected function handleStripeSuccess(Request $request)
    {
        $sessionId = $request->input('session_id');
        $stripe_secret_key = GetpaymentMethod('stripe_secretkey');
        $stripe = new StripeClient($stripe_secret_key);

        try {
            $session = $stripe->checkout->sessions->retrieve($sessionId);
            return $this->handlePaymentSuccess($session->metadata->plan_id, $session->amount_total / 100, 'stripe', $session->payment_intent, $session->metadata->promotion_id);
        } catch (\Exception $e) {
            return redirect('/')->with('error', 'Payment failed: ' . $e->getMessage());
        }
    }

    protected function handleRazorpaySuccess(Request $request)
    {
        $paymentId = $request->input('razorpay_payment_id');
        $razorpayOrderId = session('razorpay_order_id');
        $plan_id = $request->input('plan_id');

        $razorpayKey = GetpaymentMethod('razorpay_publickey');
        $razorpaySecret = GetpaymentMethod('razorpay_secretkey');

        $api = new \Razorpay\Api\Api($razorpayKey, $razorpaySecret);
        $payment = $api->payment->fetch($paymentId);

        if ($payment['status'] == 'captured') {
            return $this->handlePaymentSuccess($plan_id, $payment['amount'] / 100, 'razorpay', $paymentId);
        } else {
            return redirect('/')->with('error', 'Payment failed: ' . $payment['error_description']);
        }
    }

    protected function handleZwitchSuccess(Request $request)
    {
        $paymentId = $request->layer_payment_id;
        $plan_id = $request->plan_id;
        $promotion_id = $request->promotion_id;

        $headers = [
            "Content-Type" => "application/json",
            "Authorization" => "Bearer " .
                GetpaymentMethod('zwitch_publickey') . ":" .
                GetpaymentMethod('zwitch_secretkey'),
            "X-O-VERSION" => "2022-09-01",
        ];

        $verifyUrl = "https://api.zwitch.io/v1/pg/payment/" . $paymentId;

        $res = Http::withoutVerifying()
            ->withHeaders($headers)
            ->get($verifyUrl);

        Log::info('Zwitch VERIFY RESPONSE', [
            'status' => $res->status(),
            'body' => $res->json()
        ]);

        if (!$res->successful()) {
            return redirect('/')->with('error', 'Zwitch verification failed');
        }

        $data = $res->json();
        $status = strtolower($data['status'] ?? 'failed');

        if (in_array($status, ['authorized', 'captured'])) {
            return $this->handlePaymentSuccess(
                $plan_id,
                $data['amount'],
                'zwitch',
                $paymentId,
                $promotion_id
            );
        }

        return redirect('/')->with('error', 'Payment failed');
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
                    'CashfreePay (For Users In India )',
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

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $paystackSecretKey,
        ])->get("https://api.paystack.co/transaction/verify/{$reference}");

        $responseBody = $response->json();

        if ($responseBody['status']) {
            return $this->handlePaymentSuccess($responseBody['data']['metadata']['plan_id'], $responseBody['data']['amount'] / 100, 'paystack', $responseBody['data']['id']);
        } else {
            return redirect('/')->with('error', 'Payment verification failed: ' . $responseBody['message']);
        }
    }

    protected function handlePayPalSuccess(Request $request)
    {
        $paymentId = $request->input('paymentId');
        $payerId = $request->input('PayerID');

        $paypal_secretkey = GetpaymentMethod('paypal_secretkey');
        $paypal_clientid = GetpaymentMethod('paypal_clientid');

        $apiContext = new ApiContext(
            new OAuthTokenCredential(
                $paypal_secretkey,
                $paypal_clientid
            )
        );

        try {
            $payment = Payment::get($paymentId, $apiContext);
            $execution = new PaymentExecution();
            $execution->setPayerId($payerId);
            $result = $payment->execute($execution, $apiContext);

            if ($result->getState() == 'approved') {
                $plan_id = $result->getTransactions()[0]->getItemList()->getItems()[0]->getSku();
                return $this->handlePaymentSuccess($plan_id, $result->getTransactions()[0]->getAmount()->getTotal(), 'paypal', $paymentId);
            } else {
                \Log::error('PayPal payment not approved', ['paymentId' => $paymentId, 'result' => $result]);
                return redirect('/')->with('error', 'Payment not approved.');
            }
        } catch (\Exception $e) {
            \Log::error('PayPal payment verification failed', ['paymentId' => $paymentId, 'error' => $e->getMessage()]);
            return redirect('/')->with('error', 'Payment verification failed: ' . $e->getMessage());
        }
    }

    protected function handleFlutterwaveSuccess(Request $request)
    {
        try {
            $transactionId = $request->input('transaction_id');
            $tx_ref = $request->input('tx_ref');
            $plan_id = $request->input('plan_id');

            $flutterwaveKey = GetpaymentMethod('flutterwave_secretkey');

            // Verify the transaction
            $response = Http::withToken($flutterwaveKey)
                ->get("https://api.flutterwave.com/v3/transactions/{$transactionId}/verify");

            $responseData = $response->json();

            if (
                $response->successful() &&
                isset($responseData['status']) &&
                $responseData['status'] === 'success' &&
                $responseData['data']['tx_ref'] === $tx_ref
            ) {

                return $this->handlePaymentSuccess(
                    $plan_id,
                    $responseData['data']['amount'],
                    'flutterwave',
                    $transactionId
                );
            }

            throw new \Exception('Payment verification failed');
        } catch (\Exception $e) {
            Log::error('Flutterwave Payment Error', [
                'error' => $e->getMessage(),
                'transaction_id' => $transactionId ?? null,
                'tx_ref' => $tx_ref ?? null
            ]);

            return redirect('/')->with('error', 'Payment verification failed: ' . $e->getMessage());
        }
    }
    protected function handleCinetSuccess(Request $request)
    {
        $transactionId = $request->input('transaction_id');
        $paymentStatus = $request->input('status');
        $planId = $request->input('plan_id');

        if ($paymentStatus !== 'success') {
            return redirect('/')->with('error', 'Payment failed: Invalid payment status.');
        }

        return $this->handlePaymentSuccess($planId, $request->input('amount'), 'cinet', $transactionId);
    }

    protected function handleSadadSuccess(Request $request)
    {
        $transactionId = $request->input('transaction_id');
        $paymentStatus = $request->input('status');
        $plan_id = $request->input('plan_id');

        if ($paymentStatus !== 'success') {
            return redirect('/')->with('error', 'Payment failed: Invalid payment status.');
        }

        return $this->handlePaymentSuccess($plan_id, $request->input('amount'), 'sadad', $transactionId);
    }

    public function midtransNotification(Request $request)
    {
        $payload = json_decode($request->getContent(), true);

        if ($payload['transaction_status'] === 'settlement') {
            $transactionId = $payload['order_id'];
            $plan_id = $payload['item_details'][0]['id'];
            $amount = $payload['gross_amount'];

            return $this->handlePaymentSuccess($plan_id, $amount, 'midtrans', $transactionId);
        }

        return response()->json(['status' => 'success']);
    }

    protected function makeSadadPaymentRequest($price, $plan_id)
    {
        $sadad_Sadadkey = GetpaymentMethod('sadad_Sadadkey');

        $url = 'https://api.sadad.com/payment';
        $data = [
            'amount' => $price,
            'plan_id' => $plan_id,
            'callback_url' => env('APP_URL') . '/payment/success?gateway=sadad',
        ];

        $client = new \GuzzleHttp\Client();
        $response = $client->post($url, [
            'json' => $data,
            'headers' => [
                'Authorization' => 'Bearer ' . $sadad_Sadadkey,
            ]
        ]);

        return json_decode($response->getBody());
    }

    protected function handleAirtelSuccess(Request $request)
    {
        $transactionId = $request->input('transaction_id');
        $paymentStatus = $request->input('status');
        $planId = $request->input('plan_id');

        if ($paymentStatus !== 'success') {
            return redirect('/')->with('error', 'Payment failed: Invalid payment status.');
        }

        return $this->handlePaymentSuccess($planId, $request->input('amount'), 'airtel', $transactionId);
    }

    protected function handlePhonePeSuccess(Request $request)
    {
        $transactionId = $request->input('transaction_id');
        $paymentStatus = $request->input('status');
        $planId = $request->input('plan_id');

        if ($paymentStatus !== 'success') {
            return redirect('/')->with('error', 'Payment failed: Invalid payment status.');
        }

        return $this->handlePaymentSuccess($planId, $request->input('amount'), 'phonepe', $transactionId);
    }

    protected function makePhonePePaymentRequest($price, $plan_id)
    {
        $currency = GetcurrentCurrency();

        $formattedCurrency = strtoupper(strtolower($currency));


        $url = 'https://api.phonepe.com/apis/hermes/pg/v1/pay';
        $data = [
            'amount' => $price,
            'plan_id' => $plan_id,
            'callbackUrl' => env('APP_URL') . '/payment/success?gateway=phonepe',
            'currency' =>   $formattedCurrency,
        ];
        $client = new Client();
        $response = $client->post($url, [
            'json' => $data,
            'headers' => [
                'Content-Type' => 'application/json',
                'X-VERIFY-TOKEN' => env('PHONEPE_VERIFY_TOKEN'),
            ]
        ]);

        return json_decode($response->getBody());
    }

    protected function makeAirtelPaymentRequest($price, $plan_id)
    {

        $airtel_money_secretkey = GetpaymentMethod('airtel_money_secretkey');


        $url = 'https://api.airtel.com/payment';
        $data = [
            'amount' => $price,
            'plan_id' => $plan_id,
            'callback_url' => env('APP_URL') . '/payment/success?gateway=airtel',
        ];

        $client = new Client();
        $response = $client->post($url, [
            'json' => $data,
            'headers' => [
                'Authorization' => 'Bearer ' .  $airtel_money_secretkey,
            ]
        ]);

        return json_decode($response->getBody());
    }

    public function getAvailablePromotions(Request $request)
    {
        $planId = $request->input('plan_id');
        $today = now()->toDateString();

        $promotions = Coupon::where('status', 1)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('expire_date', '>=', $today)
            ->where(function ($query) use ($planId) {
                $query->whereDoesntHave('subscriptionPlans')
                    ->orWhereHas('subscriptionPlans', function ($q) use ($planId) {
                        $q->where('subscription_plan_id', $planId);
                    });
            })
            ->get();
        return response()->json([
            'promotions' => $promotions
        ]);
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


    public function createRocketpayPayment(Request $request)
    {
        try {

            $userId = $request->user_id ?? auth()->id();
            $user = User::find($userId);
            $plan = Plan::find($request->plan_id);

            if (!$user || !$plan) {
                return response()->json(["error" => "Invalid user/plan"], 400);
            }


            // ===============================
            $start_date = now();
            $end_date = $this->get_plan_expiration_date(
                $start_date,
                $plan->duration,
                $plan->duration_value
            );

            $baseUrl = rtrim(env('ROCKETPAY_URL'), '/');

            $payload = [
                "customer" => [
                    "mobile_number" => "+91" . preg_replace('/\D/', '', $user->phone ?? '9999999999'),
                    "name" => substr($user->name ?? "Customer", 0, 30)
                ],
                "client_meta" => [
                    "description" => "Plan Purchase",
                    "plan_id" => $plan->id,
                    "user_id" => $userId
                ],
                "mode" => "UPI_AUTO_PAY",
                "schedule" => [
                    "frequency" => "ADHOC",
                    "time_zone" => "Asia/Kolkata",
                    "advance_amount" => 0.0,
                    "approval_amount" => (int)$plan->price,
                    "end_date" => now()->addYear()->format("Y-m-d")
                ],
                "reference_id" => "PLAN_" . $userId . "_" . time(),
                "reference_type" => "MAIN"
            ];

            $response = Http::withoutVerifying()->withHeaders([
                "x-app-context" => "MERCHANT_API",
                "x-token" => env("ROCKETPAY_TOKEN"),
                "Accept" => "application/json",
                "Content-Type" => "application/json"
            ])->post($baseUrl . "/v4/mandates", $payload);

            $data = $response->json();

            Log::info("RocketPay Response", $data);

            if (!$response->successful()) {
                return response()->json([
                    "error" => "Mandate failed",
                    "response" => $data
                ], 400);
            }

            $mandateId = $data["id"] ?? null;
            $approvalLink = $data["meta"]["mandate_auth_checkout_url"] ?? null;

            if (!$mandateId || !$approvalLink) {
                return response()->json([
                    "error" => "Invalid Rocketpay response",
                    "response" => $data
                ], 400);
            }

            // ===============================
            // SAVE
            // ===============================
            $subscription = Subscription::create([
                "user_id" => $userId,
                "plan_id" => $plan->id,
                "status" => "pending",
                "mandate_id" => $mandateId,
                "mandate_url" => $approvalLink,
                "amount" => $plan->price,
                "start_date" => $start_date,
                "end_date" => $end_date
            ]);

            Log::info("Subscription Created", $subscription->toArray());

            return response()->json([
                "success" => true,
                "redirect" => $approvalLink,
                "mandate_id" => $mandateId
            ]);
        } catch (\Throwable $e) {

            Log::error("RocketPay Error", [
                "message" => $e->getMessage()
            ]);

            return response()->json([
                "error" => $e->getMessage()
            ], 500);
        }
    }


    public function confirmRocketpay(Request $request)
    {
        try {

            $mandateId = $request->mandate_id;

            if (!$mandateId) {
                return response()->json(["error" => "mandate_id missing"], 400);
            }

            // 🔥 PAYMENT TRIGGER
            return $this->createRocketpayInstallment($mandateId);
        } catch (\Throwable $e) {
            return response()->json(["error" => $e->getMessage()], 500);
        }
    }


    public function createRocketpayInstallment($mandateId)
    {
        try {

            $subscription = Subscription::where("mandate_id", $mandateId)->first();

            if (!$subscription) {
                return response()->json(["error" => "Subscription not found"], 404);
            }

            $baseUrl = rtrim(env('ROCKETPAY_URL'), '/');

            $payload = [
                "amount" => (int)$subscription->amount,
                "due_date" => now()->format("Y-m-d"),
                "reference_id" => "INS_" . $subscription->id . "_" . uniqid(),
                "description" => "First payment"
            ];

            $response = Http::withHeaders([
                "x-app-context" => "MERCHANT_API",
                "x-token" => env("ROCKETPAY_TOKEN"),
                "Content-Type" => "application/json"
            ])->post($baseUrl . "/v4/mandates/" . $mandateId . "/installment", $payload);

            Log::info("INSTALLMENT RESPONSE", $response->json());

            if (!$response->successful()) {
                return response()->json([
                    "error" => "Installment failed",
                    "response" => $response->json()
                ], 400);
            }

            return response()->json([
                "success" => true,
                "message" => "Payment triggered"
            ]);
        } catch (\Throwable $e) {
            return response()->json(["error" => $e->getMessage()], 500);
        }
    }


    public function rocketpayWebhook(Request $request)
    {
        DB::table('debug_logs')->insert([
            'type' => 'webhook',
            'action' => 'received',
            'message' => 'Webhook hit',
            'data' => json_encode($request->all())
        ]);

        try {

            $data = $request->all();
            $meta = $data['meta'] ?? [];

            $transaction_id = null;
            $isSuccess = false;

            //  ONLY REAL PAYMENT SUCCESS
            if (!empty($meta['txns']) && is_array($meta['txns'])) {
                foreach ($meta['txns'] as $txn) {
                    if (($txn['state'] ?? '') === 'SUCCESS') {

                        $transaction_id = $txn['id'] ?? null;
                        $isSuccess = true;

                        DB::table('debug_logs')->insert([
                            'type' => 'webhook',
                            'action' => 'payment_success_detected',
                            'message' => 'Txn SUCCESS found',
                            'data' => json_encode([
                                'txn' => $txn
                            ])
                        ]);

                        break;
                    }
                }
            }

            //  अगर meta.txns में SUCCESS नहीं है → ignore
            if (!$isSuccess) {

                DB::table('debug_logs')->insert([
                    'type' => 'webhook',
                    'action' => 'ignored',
                    'message' => 'Not a payment success webhook',
                    'data' => json_encode($data)
                ]);

                return response()->json(['status' => true]);
            }

            if (!$transaction_id) {
                return response()->json(['status' => false], 400);
            }

            //  mandate_id fix
            $mandate_id = $data['id'] ?? null;

            //  user + plan resolve
            $clientMeta = $data['client_meta'] ?? [];

            $user_id = $clientMeta['user_id'] ?? $meta['user_id'] ?? null;
            $plan_id = $clientMeta['plan_id'] ?? $meta['plan_id'] ?? null;

            if (!$user_id || !$plan_id) {

                $subscription = Subscription::where('mandate_id', $mandate_id)
                    ->latest()
                    ->first();

                if ($subscription) {
                    $user_id = $subscription->user_id;
                    $plan_id = $subscription->plan_id;
                }
            }

            if (!$user_id || !$plan_id) {

                DB::table('debug_logs')->insert([
                    'type' => 'webhook',
                    'action' => 'failed',
                    'message' => 'User/Plan not found',
                    'data' => json_encode([
                        'mandate_id' => $mandate_id
                    ])
                ]);

                return response()->json(['status' => false], 400);
            }

            //  amount safe
            $amount = $txn['amount'] ?? $data['amount'] ?? $data['installment_amount'] ?? 0;

            //  duplicate protection
            $already = SubscriptionTransactions::where('transaction_id', $transaction_id)->first();

            if ($already) {

                DB::table('debug_logs')->insert([
                    'type' => 'webhook',
                    'action' => 'duplicate',
                    'message' => 'Duplicate webhook ignored',
                    'data' => json_encode([
                        'transaction_id' => $transaction_id
                    ])
                ]);

                return response()->json(['status' => true]);
            }

            //  SUCCESS CALL
            $this->handlePaymentSuccess(
                $plan_id,
                $amount,
                'rocketpay',
                $transaction_id,
                null,
                $user_id,
                $mandate_id
            );

            DB::table('debug_logs')->insert([
                'type' => 'webhook',
                'action' => 'success',
                'message' => 'Payment processed',
                'data' => json_encode([
                    'transaction_id' => $transaction_id,
                    'mandate_id' => $mandate_id
                ])
            ]);

            return response()->json(['status' => true]);
        } catch (\Exception $e) {

            DB::table('debug_logs')->insert([
                'type' => 'webhook',
                'action' => 'error',
                'message' => $e->getMessage(),
                'data' => null
            ]);

            return response()->json(['status' => false], 500);
        }
    }

    public function checkRocketpayStatus($mandate_id)
    {
        $baseUrl = rtrim(env('ROCKETPAY_URL'), '/');

        $response = Http::withHeaders([
            "x-app-context" => "MERCHANT_API",
            "x-token" => env("ROCKETPAY_TOKEN"),
            "Accept" => "application/json"
        ])->get($baseUrl . "/v4/mandates/" . $mandate_id . "/installments");

        $data = $response->json();

        Log::info("Rocketpay Status Check", $data);

        if (!empty($data['items'])) {

            foreach ($data['items'] as $item) {

                if (($item['state'] ?? '') === 'SUCCESS') {
                    return "SUCCESS";
                }
            }
        }

        return "PENDING";
    }
}
