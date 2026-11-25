<?php


namespace Modules\Frontend\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Hash;
use Auth;
use Str;
use App\Models\Device;
use Illuminate\Support\Facades\Mail;
use App\Mail\DeviceEmail;
use App\Models\Setting;
use Jenssegers\Agent\Agent;
use App\Models\UserMultiProfile;
use Modules\Frontend\Trait\LoginTrait;
use App\Models\WebQrSession;
use Illuminate\Support\Facades\Http;

class OTPController extends Controller
{
    use LoginTrait;

    public function otpLogin()
    {
        $userId = auth()->id();

        $settings = Setting::getAllSettings($userId);
        $isOtpLoginEnabled = Setting::where('name', 'is_otp_login')->value('val') == 1;

         // Generate QR token
        $qrSession = WebQrSession::create([
            'session_id' => Str::uuid(),
            'status' => 'pending',
            'expires_at' => now()->addMinutes(5) // expires in 5 mins
        ]);

        // URL for mobile app scan
        // $qrUrl = route('api.web-qr.scan', ['session_id' => $qrSession->session_id]);

        // Generate QR code
        $qrCode = \SimpleSoftwareIO\QrCode\Facades\QrCode::size(200)->generate($qrSession->session_id);

        return view('frontend::auth.otp_login', compact('settings', 'isOtpLoginEnabled', 'qrCode', 'qrSession'));
    }


    public function otpLoginStore(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255|unique:users,email',
            'mobile' => 'required|string|max:255|unique:users,mobile',
        ], [
            'email.required' => __('frontend.email_required'),
            'email.email' => __('frontend.email_invalid_format'),
            'email.unique' => __('frontend.email_already_taken'),
            'mobile.required' => __('frontend.mobile_required'),
            'mobile.unique' => __('frontend.mobile_already_exists'),
        ]);

        $data = [
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' =>  $request->email,
            'mobile' =>  $request->mobile,
            'password' => Hash::make(Str::random(8)),
            'user_type' => 'user',
            'login_type' => 'otp',
            'country_code' => $request->country_code
        ];

        $user=User::where('email', $request->email)->first();

        $user = User::create($data);

        $request->session()->regenerate();

        $user->createOrUpdateProfileWithAvatar();

        $user->assignRole($data['user_type']);

        $user->save();

        if($user->login_type == 'otp' )
        {
            Auth::login($user);
            $this->setDevice($user, $request);
        }
        else
        {
            $user=Auth::user();
            Auth::logout();
            $this->removeDevice($user, $request);
           return Redirect::to('/login')->with('error', 'Something went wrong! During login');
        }

        return redirect('/'); // Redirect to intended page
    }

    public function checkUserExists(Request $request)
    {
        $data = $request->all();

        // Use IP address as device_id (old code)
        $current_device = $request->has('device_id') ? $request->device_id : $request->getClientIp();

        $flag = 0;
        $user = User::where('mobile', $request->mobile)->where('login_type','otp')->with('subscriptionPackage')->first();

        if(!empty($user))
        {

            if($user->user_type !='user'){

                return response()->json(['message'=>"Admin doesn't have access to login", 'status' => 406]);
            }

            $response=$this->CheckDeviceLimit($user, $current_device);

            if(isset($response['error'])) {
                $devices = Device::where('user_id', $user->id)->get();
                $other_device = $devices->toArray();

                return response()->json([
                    'message' => $response['error'],
                    'status' => 406,
                    'other_device' => $other_device
                ]);
            }

            $this->setDevice($user, $request);

            Auth::login($user);
            $flag = 1;
        }

        return response()->json(['is_user_exists' => $flag, 'url' => route('manage-profile')]);
    }
    
    
    public function sendOtp2(Request $request)
    {
        $request->validate([
            'mobile' => 'required'
        ]);

        $mobile = preg_replace('/\D/', '', $request->mobile);

        if (strlen($mobile) == 12 && substr($mobile, 0, 2) == "91") {
            $mobile = substr($mobile, 2);
        }

        if (strlen($mobile) != 10) {
            return response()->json([
                'status' => 400,
                'message' => 'Invalid mobile number'
            ]);
        }

        $mobileWithCode = "+91" . $mobile;
        $user = User::where('mobile', $mobileWithCode)->first();

        if ($user) {
            $userId = $user->id;
        } else {
            $user = User::create([
                'mobile' => $mobileWithCode,
                'otp' => null,
                'email' => null,
                'user_type' => 'user',
                'login_type' => 'otp',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            $userId = $user->id;
        }

        $otp = rand(1000, 9999);
        $apiUrl = "https://dtasit.ai/backend/api/http/sms/send";

        $payload = [
            "api_token" => "31|UAK7bktQz2itqQikoCSIVaLhLDVHibwD631hHGXE92e15228",
            "recipient" => "91" . $mobile,
            "sender_id" => "TBHWLN",
            "type" => "plain",
            "message" => "Dear User your login OTP code is {$otp} DO NOT disclose it to anyone. THE BLISS HEALTH & WELLNESS",
            "entity_id" => "	1701173070681600317",
            "dlt_template_id" => "1707173079083023477"
        ];

        try {
            $response = Http::withoutVerifying()
                ->timeout(15)
                ->acceptJson()
                ->contentType('application/json')
                ->post($apiUrl, $payload);
            $sms = $response->json();

            if (
                $response->successful() &&
                isset($sms['status']) &&
                $sms['status'] == 'success'
            ) {

                User::where('id', $userId)->update([
                    'otp' => $otp,
                    'updated_at' => now()
                ]);

                return response()->json([
                    'status' => 200,
                    'message' => 'OTP sent successfully',
                    'sms_response' => $sms
                ]);
            }

            return response()->json([
                'status' => 400,
                'message' => 'Failed to send OTP',
                'sms_response' => $sms,
                'raw_response' => $response->body()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'OTP sending failed: ' . $e->getMessage()
            ]);
        }
    }
    
    public function verifyOtp2(Request $request)
    {
        $request->validate([
            'mobile' => 'required',
            'otp' => 'required|digits:4'
        ]);

        // Normalize number
        $mobile = preg_replace('/\D/', '', $request->mobile);

        // remove 91 prefix if coming from intl-tel-input
        if (strlen($mobile) == 12 && substr($mobile, 0, 2) == "91") {
            $mobile = substr($mobile, 2);
        }

        // Final DB format
        $mobileWithCode = "+91" . $mobile;

        // Find user + OTP
        $user = User::where('mobile', $mobileWithCode)
            ->where('otp', $request->otp)
            ->first();

        if (!$user) {
            return response()->json([
                'status' => 406,
                'message' => 'Invalid OTP'
            ]);
        }

        // -------------------------------------
        // SAME LOGIC AS checkUserExists()
        // -------------------------------------

        // 1. Block admin user login
        if ($user->user_type != 'user') {
            return response()->json([
                'status' => 406,
                'message' => "Admin doesn't have access to login"
            ]);
        }

        // 2. Device ID (from frontend or fallback)
        $current_device = $request->device_id ?? $request->getClientIp();

        // 3. Device limit check
        // $response = $this->CheckDeviceLimit($user, $current_device);

        if (isset($response['error'])) {
            return response()->json([
                'status' => 406,
                'message' => $response['error']
            ]);
        }

        // 4. Register / update device
        $this->setDevice($user, $request);

        // 5. Login
        Auth::login($user);

        // 6. Clear OTP
        $user->update(['otp' => null]);

        // 7. Redirect
        return response()->json([
            'status' => 200,
            'is_user_exists' => 1,
            'url' => route('user.login')
        ]);
    }
}
