<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Subscriptions\Models\Subscription;
use Modules\Subscriptions\Models\SubscriptionTransactions;
use Illuminate\Support\Facades\DB;

class RocketpayBilling extends Command
{
    protected $signature = 'rocketpay:billing';

    protected $description = 'Create RocketPay installments for active subscriptions';

    public function handle()
    {
        DB::table('debug_logs')->insert([
            'type' => 'cron',
            'action' => 'start',
            'message' => 'Cron job started',
            'data' => json_encode(['time' => now()])
        ]);

        $now = now()->setTimezone('Asia/Kolkata');
        $baseUrl = rtrim(env('ROCKETPAY_URL'), '/');

        $subscriptions = Subscription::whereNotNull('mandate_id')
            ->where('status', 'active')
            ->whereDate('end_date', '<=', $now)
            ->get();

          DB::table('debug_logs')->insert([
            'type' => 'cron',
            'action' => 'count',
            'message' => 'Subscriptions count',
            'data' => json_encode([
              'count' => $subscriptions->count()
            ])
          ]);
      
        foreach ($subscriptions as $subscription) {

            try {
             
                // STEP 1: check pending installments from Rocketpay
                $check = Http::withHeaders([
                    "x-app-context" => "MERCHANT_API",
                    "x-token" => env("ROCKETPAY_TOKEN"),
                ])->get($baseUrl . "/v4/installments?mandate_id=" . $subscription->mandate_id);

                if ($check->successful()) {

                    $items = $check->json()['items'] ?? [];

                    $hasPending = collect($items)->contains(function ($item) {
                        return in_array($item['state'], ['CREATED', 'PROCESSING']);
                    });

                    if ($hasPending) {

                        DB::table('debug_logs')->insert([
                            'type' => 'cron',
                            'action' => 'skip',
                            'message' => 'Pending installment exists',
                            'data' => json_encode([
                                'user_id' => $subscription->user_id,
                                'subscription_id' => $subscription->id,
                                'mandate_id' => $subscription->mandate_id
                            ])
                        ]);

                        continue;
                    }
                }

                // STEP 2: create installment
                $payload = [
                    "amount" => $subscription->amount,
                    "due_date" => now()->format("Y-m-d"),
                    "reference_id" => "SUB_INSTALL_" . $subscription->id . "_" . uniqid(),
                    "description" => "Subscription renewal"
                ];

                $response = Http::withHeaders([
                    "x-app-context" => "MERCHANT_API",
                    "x-token" => env("ROCKETPAY_TOKEN"),
                    "Content-Type" => "application/json"
                ])->post(
                    $baseUrl . "/v4/mandates/" . $subscription->mandate_id . "/installment",
                    $payload
                );

                if (!$response->successful()) {

                    DB::table('debug_logs')->insert([
                        'type' => 'cron',
                        'action' => 'error',
                        'message' => 'Installment API failed',
                        'data' => json_encode([
                            'subscription_id' => $subscription->id,
                            'response' => $response->json()
                        ])
                    ]);

                    continue;
                }

                DB::table('debug_logs')->insert([
                    'type' => 'cron',
                    'action' => 'installment_created',
                    'message' => 'Installment created',
                    'data' => json_encode([
                        'subscription_id' => $subscription->id,
                        'mandate_id' => $subscription->mandate_id,
                        'payload' => $payload
                    ])
                ]);

                Log::info("RocketPay Installment Created", [
                    "subscription_id" => $subscription->id,
                    "response" => $response->json()
                ]);

            } catch (\Throwable $e) {

                DB::table('debug_logs')->insert([
                    'type' => 'cron',
                    'action' => 'error',
                    'message' => $e->getMessage(),
                    'data' => json_encode([
                        'subscription_id' => $subscription->id ?? null
                    ])
                ]);

                Log::error("RocketPay Billing Error", [
                    "subscription_id" => $subscription->id ?? null,
                    "message" => $e->getMessage()
                ]);
            }
        }

        $this->info("RocketPay billing executed");
    }
}