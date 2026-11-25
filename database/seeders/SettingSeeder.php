<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use App\Models\Setting;


class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        // $modules = [];
        // foreach ($modules as $key => $value) {

        //     $service = [
        //         'name' => $value['name'],
        //         'val' => $value['val'],
        //         'type' => $value['type']
        //     ];
        //     $service = Setting::create($service);
        // }
        $data = (array(
            0 =>
            array(
                'id' => 1,
                'name' => 'movie',
                'val' => '1',
                'type' => 'module_settings',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 05:27:31',
                'updated_at' => '2024-08-08 05:27:31',
                'deleted_at' => NULL,
            ),
            1 =>
            array(
                'id' => 2,
                'name' => 'tvshow',
                'val' => '1',
                'type' => 'module_settings',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 05:27:31',
                'updated_at' => '2024-08-08 05:27:31',
                'deleted_at' => NULL,
            ),
            2 =>
            array(
                'id' => 3,
                'name' => 'livetv',
                'val' => '1',
                'type' => 'module_settings',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 05:27:31',
                'updated_at' => '2024-08-08 05:27:31',
                'deleted_at' => NULL,
            ),
            3 =>
            array(
                'id' => 4,
                'name' => 'video',
                'val' => '1',
                'type' => 'module_settings',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 05:27:31',
                'updated_at' => '2024-08-08 05:27:31',
                'deleted_at' => NULL,
            ),
            4 =>
            array(
                'id' => 5,
                'name' => 'enable_tmdb_api',
                'val' => '1',
                'type' => 'module_settings',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 05:27:31',
                'updated_at' => '2024-08-08 05:27:31',
                'deleted_at' => NULL,
            ),
            5 =>
            array(
                'id' => 6,
                'name' => 'app_name',
                'val' => 'Streamit: Your Ultimate Entertainment Hub',
                'type' => 'bussiness',
                'datatype' => 'bussiness',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:12:31',
                'updated_at' => '2024-08-08 10:12:31',
                'deleted_at' => NULL,
            ),
            6 =>
            array(
                'id' => 7,
                'name' => 'user_app_name',
                'val' => 'Streamit: Your Ultimate Entertainment Hub',
                'type' => 'bussiness',
                'datatype' => 'bussiness',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:12:31',
                'updated_at' => '2024-08-08 10:12:31',
                'deleted_at' => NULL,
            ),
            7 =>
            array(
                'id' => 8,
                'name' => 'helpline_number',
                'val' => '+15265897485',
                'type' => 'bussiness',
                'datatype' => 'bussiness',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:12:31',
                'updated_at' => '2024-08-08 10:12:31',
                'deleted_at' => NULL,
            ),
            8 =>
            array(
                'id' => 9,
                'name' => 'inquriy_email',
                'val' => 'hello@iqonic.design',
                'type' => 'bussiness',
                'datatype' => 'bussiness',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:12:31',
                'updated_at' => '2024-08-08 10:12:31',
                'deleted_at' => NULL,
            ),
            9 =>
            array(
                'id' => 10,
                'name' => 'short_description',
                'val' => 'StreamIt: Your Ultimate Destination for Unlimited Movies and Shows!',
                'type' => 'bussiness',
                'datatype' => 'bussiness',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:12:31',
                'updated_at' => '2024-08-08 10:12:31',
                'deleted_at' => NULL,
            ),
            10 =>
            array(
                'id' => 11,
                'name' => 'google_analytics',
                'val' => 'Google Analytics',
                'type' => 'text',
                'datatype' => 'misc',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:31:01',
                'updated_at' => '2024-08-08 10:31:01',
                'deleted_at' => NULL,
            ),
            11 =>
            array(
                'id' => 12,
                'name' => 'default_language',
                'val' => 'en',
                'type' => 'misc',
                'datatype' => 'misc',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:31:01',
                'updated_at' => '2024-08-08 10:31:01',
                'deleted_at' => NULL,
            ),
            12 =>
            array(
                'id' => 13,
                'name' => 'default_time_zone',
                'val' => 'Asia/Kolkata',
                'type' => 'misc',
                'datatype' => 'misc',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:31:01',
                'updated_at' => '2024-08-08 10:31:01',
                'deleted_at' => NULL,
            ),
            13 =>
            array(
                'id' => 14,
                'name' => 'disc_type',
                'val' => 'local',
                'type' => 'misc',
                'datatype' => 'misc',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:31:01',
                'updated_at' => '2024-08-08 10:31:01',
                'deleted_at' => NULL,
            ),
            14 =>
            array(
                'id' => 15,
                'name' => 'cash_payment_method',
                'val' => '1',
                'type' => 'cashpayment',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            15 =>
            array(
                'id' => 16,
                'name' => 'razor_payment_method',
                'val' => '1',
                'type' => 'razorpayPayment',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            16 =>
            array(
                'id' => 17,
                'name' => 'razorpay_secretkey',
                'val' => '',
                'type' => 'razor_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            17 =>
            array(
                'id' => 18,
                'name' => 'razorpay_publickey',
                'val' => '',
                'type' => 'razor_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            18 =>
            array(
                'id' => 19,
                'name' => 'str_payment_method',
                'val' => '1',
                'type' => 'stripePayment',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            19 =>
            array(
                'id' => 20,
                'name' => 'stripe_secretkey',
                'val' => '',
                'type' => 'str_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            20 =>
            array(
                'id' => 21,
                'name' => 'stripe_publickey',
                'val' => '',
                'type' => 'str_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            21 =>
            array(
                'id' => 22,
                'name' => 'paystack_payment_method',
                'val' => '1',
                'type' => 'paystackPayment',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            22 =>
            array(
                'id' => 23,
                'name' => 'paystack_secretkey',
                'val' => '',
                'type' => 'paystack_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            23 =>
            array(
                'id' => 24,
                'name' => 'paystack_publickey',
                'val' => '',
                'type' => 'paystack_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            24 =>
            array(
                'id' => 25,
                'name' => 'paypal_payment_method',
                'val' => '1',
                'type' => 'paypalPayment',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            25 =>
            array(
                'id' => 26,
                'name' => 'paypal_secretkey',
                'val' => '',
                'type' => 'paypal_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            26 =>
            array(
                'id' => 27,
                'name' => 'paypal_clientid',
                'val' => '',
                'type' => 'paypal_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            27 =>
            array(
                'id' => 28,
                'name' => 'flutterwave_payment_method',
                'val' => '1',
                'type' => 'flutterwavePayment',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            28 =>
            array(
                'id' => 29,
                'name' => 'flutterwave_secretkey',
                'val' => '',
                'type' => 'flutterwave_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            29 =>
            array(
                'id' => 30,
                'name' => 'flutterwave_publickey',
                'val' => '',
                'type' => 'flutterwave_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            30 =>
            array(
                'id' => 31,
                'name' => 'cinet_payment_method',
                'val' => '0',
                'type' => 'paymentcinet',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            31 =>
            array(
                'id' => 32,
                'name' => 'sadad_payment_method',
                'val' => '0',
                'type' => 'paymentsadad',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            32 =>
            array(
                'id' => 33,
                'name' => 'airtel_payment_method',
                'val' => '0',
                'type' => 'airtelpayment',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            33 =>
            array(
                'id' => 34,
                'name' => 'phonepe_payment_method',
                'val' => '0',
                'type' => 'phonepepayment',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            34 =>
            array(
                'id' => 35,
                'name' => 'midtrans_payment_method',
                'val' => '0',
                'type' => 'midtranspayment',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            35 =>
            array(
                'id' => 36,
                'name' => 'local',
                'val' => '1',
                'type' => 'storage_settings',
                'datatype' => 'storageconfig',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            36 =>
            array(
                'id' => 37,
                'name' => 's3',
                'val' => '0',
                'type' => 'storage_settings',
                'datatype' => 'storageconfig',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            37 =>
            array(
                'id' => 38,
                'name' => 'aws_access_key',
                'val' => null,
                'type' => 'storage_settings',
                'datatype' => 'storageconfig',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            38 =>
            array(
                'id' => 39,
                'name' => 'aws_secret_key',
                'val' => null,
                'type' => 'storage_settings',
                'datatype' => 'storageconfig',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            39 =>
            array(
                'id' => 40,
                'name' => 'aws_region',
                'val' => null,
                'type' => 'storage_settings',
                'datatype' => 'storageconfig',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            40 =>
            array(
                'id' => 41,
                'name' => 'aws_bucket',
                'val' => null,
                'type' => 'storage_settings',
                'datatype' => 'storageconfig',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            41 =>
            array(
                'id' => 42,
                'name' => 'aws_path_style',
                'val' => 'false',
                'type' => 'storage_settings',
                'datatype' => 'storageconfig',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),

            41 =>
            array(
                'id' => 42,
                'name' => 'tmdb_api_key',
                'val' => '',
                'type' => 'module_settings',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),

            42 =>
            array(
                'id' => 43,
                'name' => 'is_social_login',
                'val' => '1',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            43 =>
            array(
                'id' => 44,
                'name' => 'is_google_login',
                'val' => '1',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            44 =>
            array(
                'id' => 45,
                'name' => 'is_otp_login',
                'val' => '1',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            45 =>
            array(
                'id' => 46,
                'name' => 'is_apple_login',
                'val' => '1',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            46 =>
            array(
                'id' => 47,
                'name' => 'is_firebase_notification',
                'val' => '1',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            47 =>
            array(
                'id' => 48,
                'name' => 'firebase_key',
                'val' => '',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            48 =>
            array(
                'id' => 49,
                'name' => 'is_user_push_notification',
                'val' => '1',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            49 =>
            array(
                'id' => 50,
                'name' => 'is_application_link',
                'val' => '1',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            50 =>
            array(
                'id' => 51,
                'name' => 'ios_url',
                'val' => 'https://apps.apple.com/us/app/streamit-laravel/id6736365806',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            51 =>
            array(
                'id' => 52,
                'name' => 'android_url',
                'val' => 'https://play.google.com/store/apps/details?id=com.iqonic.streamitlaravel&pcampaignid=web_share',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            52 =>
            array(
                'id' => 53,
                'name' => 'force_update',
                'val' => '0',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            53 =>
            array(
                'id' => 54,
                'name' => 'app_version',
                'val' => null,
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            54 =>
            array(
                'id' => 55,
                'name' => 'is_ChatGPT_integration',
                'val' => '1',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            55 =>
            array(
                'id' => 56,
                'name' => 'ChatGPT_key',
                'val' => '',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            56 =>
            array(
                'id' => 57,
                'name' => 'google_client_id',
                'val' => '',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            57 =>
            array(
                'id' => 58,
                'name' => 'google_client_secret',
                'val' => '',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            58 =>
            array(
                'id' => 59,
                'name' => 'google_redirect_uri',
                'val' => '',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            59 =>
            array(
                'id' => 60,
                'name' => 'apiKey',
                'val' => '',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            60 =>
            array(
                'id' => 61,
                'name' => 'authDomain',
                'val' => '',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            61 =>
            array(
                'id' => 62,
                'name' => 'databaseURL',
                'val' => '',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            62 =>
            array(
                'id' => 63,
                'name' => 'projectId',
                'val' => '',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            63 =>
            array(
                'id' => 64,
                'name' => 'storageBucket',
                'val' => '',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            64 =>
            array(
                'id' => 65,
                'name' => 'messagingSenderId',
                'val' => '',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            65 =>
            array(
                'id' => 66,
                'name' => 'appId',
                'val' => '',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            66 =>
            array(
                'id' => 67,
                'name' => 'measurementId',
                'val' => '',
                'type' => 'appconfig',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            67 =>
            array(
                'id' => 68,
                'name' => 'demo_login',
                'val' => '1',
                'type' => 'module_settings',
                'datatype' => NULL,
                'created_by' => 1,
                'updated_by' => 1,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 05:27:31',
                'updated_at' => '2024-08-08 05:27:31',
                'deleted_at' => NULL,
            ),
            68 =>
            array(
                'id' => 69,
                'name' => 'facebook_url',
                'val' => 'https://www.facebook.com/iqonicdesign',
                'type' => 'bussiness',
                'datatype' => 'bussiness',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:12:31',
                'updated_at' => '2024-08-08 10:12:31',
                'deleted_at' => NULL,
            ),
            69 =>
            array(
                'id' => 70,
                'name' => 'x_url',
                'val' => 'https://twitter.com/iqonicdesign',
                'type' => 'bussiness',
                'datatype' => 'bussiness',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:12:31',
                'updated_at' => '2024-08-08 10:12:31',
                'deleted_at' => NULL,
            ),

            70 =>
            array(
                'id' => 71,
                'name' => 'instagram_url',
                'val' => 'https://www.instagram.com/iqonicdesign',
                'type' => 'bussiness',
                'datatype' => 'bussiness',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:12:31',
                'updated_at' => '2024-08-08 10:12:31',
                'deleted_at' => NULL,
            ),
            71 => array(
                'id' => 72,
                'name' => 'youtube_url',
                'val' => 'https://www.youtube.com/c/IqonicDesign',
                'type' => 'bussiness',
                'datatype' => 'bussiness',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:12:31',
                'updated_at' => '2024-08-08 10:12:31',
                'deleted_at' => NULL,
            ),
            72 => array(
                'id' => 73,
                'name' => 'backward_seconds',
                'val' => '10',
                'type' => 'misc',
                'datatype' => 'misc',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:31:01',
                'updated_at' => '2024-08-08 10:31:01',
                'deleted_at' => NULL,
            ),
            73 => array(
                'id' => 74,
                'name' => 'forward_seconds',
                'val' => '10',
                'type' => 'misc',
                'datatype' => 'misc',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:31:01',
                'updated_at' => '2024-08-08 10:31:01',
                'deleted_at' => NULL,
            ),
            74 => array(
                'id' => 75,
                'name' => 'mini_logo',
                'val' => 'img/logo/mini_logo.png',
                'type' => 'mini_logo',
                'datatype' => 'mini_logo',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:31:01',
                'updated_at' => '2024-08-08 10:31:01',
                'deleted_at' => NULL,
            ),

            75 => array(
                'id' => 76,
                'name' => 'dark_logo',
                'val' => 'img/logo/dark_logo.png',
                'type' => 'dark_logo',
                'datatype' => 'dark_logo',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:31:01',
                'updated_at' => '2024-08-08 10:31:01',
                'deleted_at' => NULL,

            ),
            76 => array(
                'id' => 77,
                'name' => 'loader_gif',
                'val' => 'img/logo/loader.gif',
                'type' => 'loader_gif',
                'datatype' => 'loader_gif',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:31:01',
                'updated_at' => '2024-08-08 10:31:01',
                'deleted_at' => NULL,
            ),
            77 => array(
                'id' => 78,
                'name' => 'favicon',
                'val' => 'img/logo/favicon.png',
                'type' => 'favicon',
                'datatype' => 'favicon',
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:31:01',
                'updated_at' => '2024-08-08 10:31:01',
                'deleted_at' => NULL,
            ),
            78 =>
            array(
                'id' => 16,
                'name' => 'zwitch_payment_method',
                'val' => '1',
                'type' => 'zwitchPayment',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            79 =>
            array(
                'id' => 17,
                'name' => 'zwitch_secretkey',
                'val' => '',
                'type' => 'zwitch_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            80 =>
            array(
                'id' => 18,
                'name' => 'zwitch_publickey',
                'val' => '',
                'type' => 'zwitch_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            81 =>
            array(
                'id' => 28,
                'name' => 'cashfree_payment_method',
                'val' => '1',
                'type' => 'cashfreePayment',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2025-11-11 10:38:37',
                'updated_at' => '2025-11-11 10:38:37',
                'deleted_at' => NULL,
            ),
            82 =>
            array(
                'id' => 29,
                'name' => 'cashfree_secretkey',
                'val' => '',
                'type' => 'cashfree_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2025-11-11 10:38:37',
                'updated_at' => '2025-11-11 10:38:37',
                'deleted_at' => NULL,
            ),
            83 =>
            array(
                'id' => 30,
                'name' => 'cashfree_publickey',
                'val' => '',
                'type' => 'cashfree_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2025-11-11 10:38:37',
                'updated_at' => '2025-11-11 10:38:37',
                'deleted_at' => NULL,
            ),
            84 =>
            array(
                'id' => 16,
                'name' => 'rocketpay_payment_method',
                'val' => '1',
                'type' => 'rocketpayPayment',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            85 =>
            array(
                'id' => 16,
                'name' => 'payu_payment_method',
                'val' => '1',
                'type' => 'payuPayment',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            86 =>
            array(
                'id' => 17,
                'name' => 'payu_saltkey',
                'val' => '',
                'type' => 'payu_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            87 =>
            array(
                'id' => 18,
                'name' => 'payu_publickey',
                'val' => '',
                'type' => 'payu_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            88 =>
            array(
                'id' => 16,
                'name' => 'sabpaisa_payment_method',
                'val' => '1',
                'type' => 'sabpaisaPayment',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            89 =>
            array(
                'id' => 17,
                'name' => 'sabpaisa_secret_key',
                'val' => '',
                'type' => 'sabpaisa_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            90 =>
            array(
                'id' => 18,
                'name' => 'sabpaisa_api_key',
                'val' => '',
                'type' => 'sabpaisa_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
            91 =>
            array(
                'id' => 18,
                'name' => 'sabpaisa_merchant',
                'val' => '',
                'type' => 'sabpaisa_payment_method',
                'datatype' => NULL,
                'created_by' => 2,
                'updated_by' => 2,
                'deleted_by' => NULL,
                'created_at' => '2024-08-08 10:38:37',
                'updated_at' => '2024-08-08 10:38:37',
                'deleted_at' => NULL,
            ),
        ));
        $sourceFilePath = base_path('public/dummy-images/json-file/streamit-laravel-flutter-firebase-adminsdk-czzah-2c84a7b029.json');
        $destinationPath = storage_path('app/data/streamit-laravel-flutter-firebase-adminsdk-czzah-2c84a7b029.json');

        // Check if the file exists in the source location
        if (File::exists($sourceFilePath)) {
            // Ensure the destination directory exists
            if (!File::isDirectory(storage_path('app/data'))) {
                File::makeDirectory(storage_path('app/data'), 0755, true);
            }

            // Copy the file to the destination directory
            File::copy($sourceFilePath, $destinationPath);
            $this->command->info('Firebase JSON file has been copied successfully.');
        } else {
            $this->command->error('Firebase JSON file not found at ' . $sourceFilePath);
        }


        if (env('IS_DUMMY_DATA')) {
            foreach ($data as $setting) {
                \Log::info('Processing setting: ' . ($setting['name'] ?? 'unknown'));
                if (isset($setting['name']) && $setting['name'] === 'mini_logo') {
                    \Log::info('Mini logo found: ' . ($setting['val'] ?? 'no value'));
                    $miniLogo = $this->uploadToSpaces($setting['val'], 'logos');
                    if ($miniLogo) {
                        $filename = extractFileNameFromUrl($miniLogo, 'logos');
                        $setting['val'] = 'img/logo/' . $filename;
                    }
                }
                if (isset($setting['name']) && $setting['name'] === 'dark_logo') {
                    \Log::info('Dark logo found: ' . ($setting['val'] ?? 'no value'));
                    $darkLogo = $this->uploadToSpaces($setting['val'], 'logos');
                    if ($darkLogo) {
                        $filename = extractFileNameFromUrl($darkLogo, 'logos');
                        $setting['val'] = 'img/logo/' . $filename;
                    }
                }
                if (isset($setting['name']) && $setting['name'] === 'favicon') {
                    \Log::info('Favicon found: ' . ($setting['val'] ?? 'no value'));
                    $favicon = $this->uploadToSpaces($setting['val'], 'logos');
                    if ($favicon) {
                        $filename = extractFileNameFromUrl($favicon, 'logos');
                        $setting['val'] = 'img/logo/' . $filename;
                    }
                }
                if (isset($setting['name']) && $setting['name'] === 'loader_gif') {
                    \Log::info('Loader GIF found: ' . ($setting['val'] ?? 'no value'));
                    $loaderGif = $this->uploadToSpaces($setting['val'], 'logos');
                    if ($loaderGif) {
                        $filename = extractFileNameFromUrl($loaderGif, 'logos');
                        $setting['val'] = 'img/logo/' . $filename;
                    }
                }

                $setting = Setting::create($setting);
            }
        }
    }


    private function uploadToSpaces($publicPath, $pageType)
    {

        $localFilePath = public_path($publicPath);
        $remoteFilePath = $pageType . '/image/' . basename($publicPath);
        if (file_exists($localFilePath)) {
            // Get the active storage disk from the environment
            $disk = env('ACTIVE_STORAGE', 'local');
            if ($disk === 'local') {
                // Store in the public directory for local storage
                Storage::disk($disk)->put('public/' . $remoteFilePath, file_get_contents($localFilePath));
                return asset('storage/' . $remoteFilePath);
            } else {
                // Upload to the specified storage disk
                Storage::disk($disk)->put($remoteFilePath, file_get_contents($localFilePath));
                return Storage::disk($disk)->url($remoteFilePath);
            }
        }

        return false;
    }
}
