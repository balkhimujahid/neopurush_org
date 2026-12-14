@extends('setting::backend.setting.index')

@section('title')
    {{ __('setting_sidebar.lbl_payment') }}
@endsection

@section('settings-content')
    <div class="container">
        <div class="mb-3">
            <h3 class="mb-0"><i class="fa-solid fa-coins"></i> {{ __('setting_sidebar.lbl_payment') }} </h3>
        </div>


        <form method="POST" action="{{ route('backend.setting.store') }}" id="form-submit">
            @csrf
            <input type="hidden" name="setting_tab" value="payment">

            {{-- Rocketpay --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0"
                        for="payment_method_rocketpay">{{ __('setting_payment_method.lbl_rocketpay') }}</label>
                    <input type="hidden" value="0" name="rocketpay_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#rocketpay-fields" value="1"
                            name="rocketpay_payment_method" id="payment_method_rocketpay" type="checkbox"
                            {{ old('rocketpay_payment_method', $settings['rocketpay_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>


            {{-- Razorpay --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0"
                        for="payment_method_razorpay">{{ __('setting_payment_method.lbl_razorpay') }}</label>
                    <input type="hidden" value="0" name="razor_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#razorpay-fields" value="1"
                            name="razor_payment_method" id="payment_method_razorpay" type="checkbox"
                            {{ old('razor_payment_method', $settings['razor_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="razorpay-fields"
                class="ps-3 {{ old('razor_payment_method', $settings['razor_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="razorpay_secretkey">{{ __('setting_payment_method.lbl_secret_key') }}</label>
                            <input type="text" class="form-control @error('razorpay_secretkey') is-invalid @enderror"
                                name="razorpay_secretkey" id="razorpay_secretkey"
                                placeholder="{{ __('setting_payment_method.lbl_secret_key') }}"
                                value="{{ old('razorpay_secretkey', $settings['razorpay_secretkey'] ?? '') }}">
                            @error('razorpay_secretkey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="razorpay_publickey">{{ __('setting_payment_method.lbl_app_key') }}</label>
                            <input type="text" class="form-control @error('razorpay_publickey') is-invalid @enderror"
                                name="razorpay_publickey" id="razorpay_publickey"
                                placeholder="{{ __('setting_payment_method.lbl_app_key') }}"
                                value="{{ old('razorpay_publickey', $settings['razorpay_publickey'] ?? '') }}">
                            @error('razorpay_publickey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Stripe --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0"
                        for="payment_method_stripe">{{ __('setting_payment_method.lbl_stripe') }}</label>
                    <input type="hidden" value="0" name="str_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#stripe-fields" value="1"
                            name="str_payment_method" id="payment_method_stripe" type="checkbox"
                            {{ old('str_payment_method', $settings['str_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="stripe-fields"
                class="ps-3 {{ old('str_payment_method', $settings['str_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="stripe_secretkey">{{ __('setting_payment_method.lbl_secret_key') }}</label>
                            <input type="text" class="form-control @error('stripe_secretkey') is-invalid @enderror"
                                name="stripe_secretkey" id="stripe_secretkey"
                                placeholder="{{ __('setting_payment_method.lbl_secret_key') }}"
                                value="{{ old('stripe_secretkey', $settings['stripe_secretkey'] ?? '') }}">
                            @error('stripe_secretkey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="stripe_publickey">{{ __('setting_payment_method.lbl_app_key') }}</label>
                            <input type="text" class="form-control @error('stripe_publickey') is-invalid @enderror"
                                name="stripe_publickey" id="stripe_publickey"
                                placeholder="{{ __('setting_payment_method.lbl_app_key') }}"
                                value="{{ old('stripe_publickey', $settings['stripe_publickey'] ?? '') }}">
                            @error('stripe_publickey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Cashfree --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0" for="payment_method_cashfree">{{ __('messages.cashfree') }}</label>
                    <input type="hidden" value="0" name="cashfree_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#cashfree-fields" value="1"
                            name="cashfree_payment_method" id="payment_method_cashfree" type="checkbox"
                            {{ old('cashfree_payment_method', $settings['cashfree_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="cashfree-fields"
                class="ps-3 {{ old('cashfree_payment_method', $settings['cashfree_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="cashfree_secretkey">{{ __('setting_payment_method.lbl_secret_key') }}</label>
                            <input type="text" class="form-control @error('cashfree_secretkey') is-invalid @enderror"
                                name="cashfree_secretkey" id="cashfree_secretkey"
                                value="{{ old('cashfree_secretkey', $settings['cashfree_secretkey'] ?? '') }}">
                            @error('cashfree_secretkey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="cashfree_publickey">{{ __('setting_payment_method.lbl_app_key') }}</label>
                            <input type="text" class="form-control @error('cashfree_publickey') is-invalid @enderror"
                                name="cashfree_publickey" id="cashfree_publickey"
                                value="{{ old('cashfree_publickey', $settings['cashfree_publickey'] ?? '') }}">
                            @error('cashfree_publickey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Paystack --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0"
                        for="payment_method_paystack">{{ __('setting_payment_method.lbl_paystack') }}</label>
                    <input type="hidden" value="0" name="paystack_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#paystack-fields" value="1"
                            name="paystack_payment_method" id="payment_method_paystack" type="checkbox"
                            {{ old('paystack_payment_method', $settings['paystack_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="paystack-fields"
                class="ps-3 {{ old('paystack_payment_method', $settings['paystack_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="paystack_secretkey">{{ __('setting_payment_method.lbl_secret_key') }}</label>
                            <input type="text" class="form-control @error('paystack_secretkey') is-invalid @enderror"
                                name="paystack_secretkey" id="paystack_secretkey"
                                placeholder="{{ __('setting_payment_method.lbl_secret_key') }}"
                                value="{{ old('paystack_secretkey', $settings['paystack_secretkey'] ?? '') }}">
                            @error('paystack_secretkey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="paystack_publickey">{{ __('setting_payment_method.lbl_app_key') }}</label>
                            <input type="text" class="form-control @error('paystack_publickey') is-invalid @enderror"
                                name="paystack_publickey" id="paystack_publickey"
                                placeholder="{{ __('setting_payment_method.lbl_app_key') }}"
                                value="{{ old('paystack_publickey', $settings['paystack_publickey'] ?? '') }}">
                            @error('paystack_publickey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- PayPal --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0"
                        for="payment_method_paypal">{{ __('setting_payment_method.lbl_paypal') }}</label>
                    <input type="hidden" value="0" name="paypal_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#paypal-fields" value="1"
                            name="paypal_payment_method" id="payment_method_paypal" type="checkbox"
                            {{ old('paypal_payment_method', $settings['paypal_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="paypal-fields"
                class="ps-3 {{ old('paypal_payment_method', $settings['paypal_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="paypal_secretkey">{{ __('setting_payment_method.lbl_secret_key') }}</label>
                            <input type="text" class="form-control @error('paypal_secretkey') is-invalid @enderror"
                                name="paypal_secretkey" id="paypal_secretkey"
                                placeholder="{{ __('setting_payment_method.lbl_secret_key') }}"
                                value="{{ old('paypal_secretkey', $settings['paypal_secretkey'] ?? '') }}">
                            @error('paypal_secretkey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="paypal_clientid">{{ __('setting_payment_method.lbl_client_id') }}</label>
                            <input type="text" class="form-control @error('paypal_clientid') is-invalid @enderror"
                                name="paypal_clientid" id="paypal_clientid"
                                placeholder="{{ __('setting_payment_method.lbl_client_id') }}"
                                value="{{ old('paypal_clientid', $settings['paypal_clientid'] ?? '') }}">
                            @error('paypal_clientid')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>


            {{-- PayU --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0"
                        for="payment_method_payu">{{ __('setting_payment_method.lbl_payu') }}</label>
                    <input type="hidden" value="0" name="payu_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#payu-fields" value="1"
                            name="payu_payment_method" id="payment_method_payu" type="checkbox"
                            {{ old('payu_payment_method', $settings['payu_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="payu-fields"
                class="ps-3 {{ old('payu_payment_method', $settings['payu_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="payu_saltkey">{{ __('setting_payment_method.lbl_salt_key') }}</label>
                            <input type="text" class="form-control @error('payu_saltkey') is-invalid @enderror"
                                name="payu_saltkey" id="payu_saltkey"
                                placeholder="{{ __('setting_payment_method.lbl_salt_key') }}"
                                value="{{ old('payu_saltkey', $settings['payu_saltkey'] ?? '') }}">
                            @error('payu_saltkey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="payu_publickey">{{ __('setting_payment_method.lbl_app_key') }}</label>
                            <input type="text" class="form-control @error('payu_publickey') is-invalid @enderror"
                                name="payu_publickey" id="payu_publickey"
                                placeholder="{{ __('setting_payment_method.lbl_app_key') }}"
                                value="{{ old('payu_publickey', $settings['payu_publickey'] ?? '') }}">
                            @error('payu_publickey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- PayGlocal --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0" for="payment_method_payglocal">{{ __('frontend.payglocal') }}</label>
                    <input type="hidden" value="0" name="payglocal_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#payglocal-fields"
                            value="1" name="payglocal_payment_method" id="payment_method_payglocal" type="checkbox"
                            {{ old('payglocal_payment_method', $settings['payglocal_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="payglocal-fields"
                class="ps-3 {{ old('payglocal_payment_method', $settings['payglocal_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="payglocal_merchant">{{ __('frontend.merchant') }}</label>
                            <input type="text" class="form-control @error('payglocal_merchant') is-invalid @enderror"
                                name="payglocal_merchant" id="payglocal_merchant"
                                value="{{ old('payglocal_merchant', $settings['payglocal_merchant'] ?? '') }}">
                            @error('payglocal_merchant')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="payglocal_api_key">{{ __('messages.api_key') }}</label>
                            <input type="text" class="form-control @error('payglocal_api_key') is-invalid @enderror"
                                name="payglocal_api_key" id="payglocal_api_key"
                                value="{{ old('payglocal_api_key', $settings['payglocal_api_key'] ?? '') }}">
                            @error('payglocal_api_key')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="payglocal_secret_key">{{ __('setting_payment_method.lbl_secret_key') }}</label>
                            <input type="text"
                                class="form-control @error('payglocal_secret_key') is-invalid @enderror"
                                name="payglocal_secret_key" id="payglocal_secret_key"
                                value="{{ old('payglocal_secret_key', $settings['payglocal_secret_key'] ?? '') }}">
                            @error('payglocal_secret_key')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Sabpaisa --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0" for="payment_method_sabpaisa">{{ __('frontend.sabpaisa') }}</label>
                    <input type="hidden" value="0" name="sabpaisa_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#sabpaisa-fields" value="1"
                            name="sabpaisa_payment_method" id="payment_method_sabpaisa" type="checkbox"
                            {{ old('sabpaisa_payment_method', $settings['sabpaisa_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="sabpaisa-fields"
                class="ps-3 {{ old('sabpaisa_payment_method', $settings['sabpaisa_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="sabpaisa_merchant">{{ __('frontend.merchant') }}</label>
                            <input type="text" class="form-control @error('sabpaisa_merchant') is-invalid @enderror"
                                name="sabpaisa_merchant" id="sabpaisa_merchant"
                                value="{{ old('sabpaisa_merchant', $settings['sabpaisa_merchant'] ?? '') }}">
                            @error('sabpaisa_merchant')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="sabpaisa_api_key">{{ __('messages.api_key') }}</label>
                            <input type="text" class="form-control @error('sabpaisa_api_key') is-invalid @enderror"
                                name="sabpaisa_api_key" id="sabpaisa_api_key"
                                value="{{ old('sabpaisa_api_key', $settings['sabpaisa_api_key'] ?? '') }}">
                            @error('sabpaisa_api_key')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="sabpaisa_secret_key">{{ __('setting_payment_method.lbl_secret_key') }}</label>
                            <input type="text" class="form-control @error('sabpaisa_secret_key') is-invalid @enderror"
                                name="sabpaisa_secret_key" id="sabpaisa_secret_key"
                                value="{{ old('sabpaisa_secret_key', $settings['sabpaisa_secret_key'] ?? '') }}">
                            @error('sabpaisa_secret_key')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Flutterwave --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0"
                        for="payment_method_flutterwave">{{ __('setting_payment_method.lbl_flutterwave') }}</label>
                    <input type="hidden" value="0" name="flutterwave_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#flutterwave-fields"
                            value="1" name="flutterwave_payment_method" id="payment_method_flutterwave"
                            type="checkbox"
                            {{ old('flutterwave_payment_method', $settings['flutterwave_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="flutterwave-fields"
                class="ps-3 {{ old('flutterwave_payment_method', $settings['flutterwave_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="flutterwave_secretkey">{{ __('setting_payment_method.lbl_secret_key') }}</label>
                            <input type="text"
                                class="form-control @error('flutterwave_secretkey') is-invalid @enderror"
                                name="flutterwave_secretkey" id="flutterwave_secretkey"
                                placeholder="{{ __('setting_payment_method.lbl_secret_key') }}"
                                value="{{ old('flutterwave_secretkey', $settings['flutterwave_secretkey'] ?? '') }}">
                            @error('flutterwave_secretkey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="flutterwave_publickey">{{ __('setting_payment_method.lbl_app_key') }}</label>
                            <input type="text"
                                class="form-control @error('flutterwave_publickey') is-invalid @enderror"
                                name="flutterwave_publickey" id="flutterwave_publickey"
                                placeholder="{{ __('setting_payment_method.lbl_app_key') }}"
                                value="{{ old('flutterwave_publickey', $settings['flutterwave_publickey'] ?? '') }}">
                            @error('flutterwave_publickey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Cinet --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0" for="payment_method_cinet">{{ __('messages.lbl_cinet') }}</label>
                    <input type="hidden" value="0" name="cinet_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#cinet-fields" value="1"
                            name="cinet_payment_method" id="payment_method_cinet" type="checkbox"
                            {{ old('cinet_payment_method', $settings['cinet_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="cinet-fields"
                class="ps-3 {{ old('cinet_payment_method', $settings['cinet_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="cinet_siteid">{{ __('messages.site_id') }}</label>
                            <input type="text" class="form-control @error('cinet_siteid') is-invalid @enderror"
                                name="cinet_siteid" id="cinet_siteid" placeholder="{{ __('messages.site_id') }}"
                                value="{{ old('cinet_siteid', $settings['cinet_siteid'] ?? '') }}">
                            @error('cinet_siteid')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="cinet_api_key">{{ __('messages.api_key') }}</label>
                            <input type="text" class="form-control @error('cinet_api_key') is-invalid @enderror"
                                name="cinet_api_key" id="cinet_api_key" placeholder="{{ __('messages.api_key') }}"
                                value="{{ old('cinet_api_key', $settings['cinet_api_key'] ?? '') }}">
                            @error('cinet_api_key')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="cinet_Secret_key">{{ __('setting_payment_method.lbl_secret_key') }}</label>
                            <input type="text" class="form-control @error('cinet_Secret_key') is-invalid @enderror"
                                name="cinet_Secret_key" id="cinet_Secret_key"
                                placeholder="{{ __('setting_payment_method.lbl_secret_key') }}"
                                value="{{ old('cinet_Secret_key', $settings['cinet_Secret_key'] ?? '') }}">
                            @error('cinet_Secret_key')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Sadad --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0" for="payment_method_sadad">{{ __('messages.sadad') }}</label>
                    <input type="hidden" value="0" name="sadad_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#sadad-fields" value="1"
                            name="sadad_payment_method" id="payment_method_sadad" type="checkbox"
                            {{ old('sadad_payment_method', $settings['sadad_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="sadad-fields"
                class="ps-3 {{ old('sadad_payment_method', $settings['sadad_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="sadad_Sadadkey">{{ __('messages.sadad') }}
                                {{ __('messages.key') }}</label>
                            <input type="text" class="form-control @error('sadad_Sadadkey') is-invalid @enderror"
                                name="sadad_Sadadkey" id="sadad_Sadadkey"
                                placeholder="{{ __('messages.sadad') }} {{ __('messages.key') }}"
                                value="{{ old('sadad_Sadadkey', $settings['sadad_Sadadkey'] ?? '') }}">
                            @error('sadad_Sadadkey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="sadad_id_key">{{ __('messages.id') }}
                                {{ __('messages.key') }}</label>
                            <input type="text" class="form-control @error('sadad_id_key') is-invalid @enderror"
                                name="sadad_id_key" id="sadad_id_key"
                                placeholder="{{ __('messages.id') }} {{ __('messages.key') }}"
                                value="{{ old('sadad_id_key', $settings['sadad_id_key'] ?? '') }}">
                            @error('sadad_id_key')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="sadad_Domain">{{ __('messages.domain') }}
                                {{ __('messages.key') }}</label>
                            <input type="text" class="form-control @error('sadad_Domain') is-invalid @enderror"
                                name="sadad_Domain" id="sadad_Domain"
                                placeholder="{{ __('messages.domain') }} {{ __('messages.key') }}"
                                value="{{ old('sadad_Domain', $settings['sadad_Domain'] ?? '') }}">
                            @error('sadad_Domain')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Zwitch --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0"
                        for="payment_method_zwitch">{{ __('setting_payment_method.lbl_zwitch') }}</label>
                    <input type="hidden" value="0" name="zwitch_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#zwitch-fields" value="1"
                            name="zwitch_payment_method" id="payment_method_zwitch" type="checkbox"
                            {{ old('zwitch_payment_method', $settings['zwitch_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="zwitch-fields"
                class="ps-3 {{ old('zwitch_payment_method', $settings['zwitch_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="zwitch_secretkey">{{ __('setting_payment_method.lbl_secret_key') }}</label>
                            <input type="text" class="form-control @error('zwitch_secretkey') is-invalid @enderror"
                                name="zwitch_secretkey" id="zwitch_secretkey"
                                placeholder="{{ __('setting_payment_method.lbl_secret_key') }}"
                                value="{{ old('zwitch_secretkey', $settings['zwitch_secretkey'] ?? '') }}">
                            @error('zwitch_secretkey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="zwitch_publickey">{{ __('setting_payment_method.lbl_app_key') }}</label>
                            <input type="text" class="form-control @error('zwitch_publickey') is-invalid @enderror"
                                name="zwitch_publickey" id="zwitch_publickey"
                                placeholder="{{ __('setting_payment_method.lbl_app_key') }}"
                                value="{{ old('zwitch_publickey', $settings['zwitch_publickey'] ?? '') }}">
                            @error('zwitch_publickey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>


            {{-- Airtel Money --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0"
                        for="payment_method_airtel_money">{{ __('messages.lbl_airtel_money') }}</label>
                    <input type="hidden" value="0" name="airtel_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#airtel-money-fields"
                            value="1" name="airtel_payment_method" id="payment_method_airtel_money" type="checkbox"
                            {{ old('airtel_payment_method', $settings['airtel_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="airtel-money-fields"
                class="ps-3 {{ old('airtel_payment_method', $settings['airtel_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="airtel_money_secretkey">{{ __('setting_payment_method.lbl_secret_key') }}</label>
                            <input type="text"
                                class="form-control @error('airtel_money_secretkey') is-invalid @enderror"
                                name="airtel_money_secretkey" id="airtel_money_secretkey"
                                placeholder="{{ __('setting_payment_method.lbl_secret_key') }}"
                                value="{{ old('airtel_money_secretkey', $settings['airtel_money_secretkey'] ?? '') }}">
                            @error('airtel_money_secretkey')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="airtel_money_client_id">{{ __('setting_payment_method.lbl_client_id') }}</label>
                            <input type="text"
                                class="form-control @error('airtel_money_client_id') is-invalid @enderror"
                                name="airtel_money_client_id" id="airtel_money_client_id"
                                placeholder="{{ __('setting_payment_method.lbl_client_id') }}"
                                value="{{ old('airtel_money_client_id', $settings['airtel_money_client_id'] ?? '') }}">
                            @error('airtel_money_client_id')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- PhonePe --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0" for="payment_method_phonepe">{{ __('messages.lbl_phonepe') }}</label>
                    <input type="hidden" value="0" name="phonepe_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#phonepe-fields" value="1"
                            name="phonepe_payment_method" id="payment_method_phonepe" type="checkbox"
                            {{ old('phonepe_payment_method', $settings['phonepe_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="phonepe-fields"
                class="ps-3 {{ old('phonepe_payment_method', $settings['phonepe_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="phonepe_App_id">{{ __('setting_mobile_page.lbl_app_id') }}</label>
                            <input type="text" class="form-control @error('phonepe_App_id') is-invalid @enderror"
                                name="phonepe_App_id" id="phonepe_App_id"
                                placeholder="{{ __('setting_mobile_page.lbl_app_id') }}"
                                value="{{ old('phonepe_App_id', $settings['phonepe_App_id'] ?? '') }}">
                            @error('phonepe_App_id')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="phonepe_salt_key">{{ __('messages.merchant') }}</label>
                            <input type="text" class="form-control @error('phonepe_Merchant_id') is-invalid @enderror"
                                name="phonepe_Merchant_id" id="phonepe_Merchant_id"
                                placeholder="{{ __('messages.merchant') }}"
                                value="{{ old('phonepe_Merchant_id', $settings['phonepe_Merchant_id'] ?? '') }}">
                            @error('phonepe_Merchant_id')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="phonepe_salt_key">{{ __('messages.salt') }}</label>
                            <input type="text" class="form-control @error('phonepe_salt_key') is-invalid @enderror"
                                name="phonepe_salt_key" id="phonepe_salt_key" placeholder="{{ __('messages.salt') }}"
                                value="{{ old('phonepe_salt_key', $settings['phonepe_salt_key'] ?? '') }}">
                            @error('phonepe_salt_key')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="phonepe_salt_index">{{ __('messages.salt_index') }}</label>
                            <input type="text" class="form-control @error('phonepe_salt_index') is-invalid @enderror"
                                name="phonepe_salt_index" id="phonepe_salt_index"
                                placeholder="{{ __('messages.salt_index') }}"
                                value="{{ old('phonepe_salt_index', $settings['phonepe_salt_index'] ?? '') }}">
                            @error('phonepe_salt_index')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>

                    </div>
                </div>
            </div>

            {{-- Midtrans --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0" for="payment_method_midtrans">{{ __('messages.midtrans') }}</label>
                    <input type="hidden" value="0" name="midtrans_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#midtrans-fields" value="1"
                            name="midtrans_payment_method" id="payment_method_midtrans" type="checkbox"
                            {{ old('midtrans_payment_method', $settings['midtrans_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="midtrans-fields"
                class="ps-3 {{ old('midtrans_payment_method', $settings['midtrans_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="midtrans_client_id">{{ __('setting_payment_method.lbl_app_key') }}</label>
                            <input type="text" class="form-control @error('midtrans_client_id') is-invalid @enderror"
                                name="midtrans_client_id" id="midtrans_client_id"
                                placeholder="{{ __('setting_payment_method.lbl_app_key') }}"
                                value="{{ old('midtrans_client_id', $settings['midtrans_client_id'] ?? '') }}">
                            @error('midtrans_client_id')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="midtrans_server_key">{{ __('setting_payment_method.lbl_server_key') }}</label>
                            <input type="text" class="form-control @error('midtrans_server_key') is-invalid @enderror"
                                name="midtrans_server_key" id="midtrans_server_key"
                                placeholder="{{ __('setting_payment_method.lbl_server_key') }}"
                                value="{{ old('midtrans_server_key', $settings['midtrans_server_key'] ?? '') }}">
                            @error('midtrans_server_key')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- In App Purchase --}}
            <div class="form-group border-bottom pb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label m-0" for="payment_method_iap">{{ __('messages.in_app_purchase') }}</label>
                    <input type="hidden" value="0" name="iap_payment_method">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input toggle-input" data-toggle-target="#iap-fields" value="1"
                            name="iap_payment_method" id="payment_method_iap" type="checkbox"
                            {{ old('iap_payment_method', $settings['iap_payment_method'] ?? 0) == 1 ? 'checked' : '' }} />
                    </div>
                </div>
            </div>
            <div id="iap-fields"
                class="ps-3 {{ old('iap_payment_method', $settings['iap_payment_method'] ?? 0) == 1 ? '' : 'd-none' }}">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="iap_entitlement_id">{{ __('messages.lbl_entitlement_id') }}</label>
                            <input type="text" class="form-control @error('iap_entitlement_id') is-invalid @enderror"
                                name="iap_entitlement_id" id="iap_entitlement_id"
                                placeholder="{{ __('messages.lbl_entitlement_id') }}"
                                value="{{ old('iap_entitlement_id', $settings['iap_entitlement_id'] ?? '') }}">
                            @error('iap_entitlement_id')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="iap_apple_api_key">{{ __('messages.lbl_apple_api_key') }}</label>
                            <input type="text" class="form-control @error('iap_apple_api_key') is-invalid @enderror"
                                name="iap_apple_api_key" id="iap_apple_api_key"
                                placeholder="{{ __('messages.lbl_apple_api_key') }}"
                                value="{{ old('iap_apple_api_key', $settings['iap_apple_api_key'] ?? '') }}">
                            @error('iap_apple_api_key')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label"
                                for="iap_google_api_key">{{ __('messages.lbl_google_api_key') }}</label>
                            <input type="text" class="form-control @error('iap_google_api_key') is-invalid @enderror"
                                name="iap_google_api_key" id="iap_google_api_key"
                                placeholder="{{ __('messages.lbl_google_api_key') }}"
                                value="{{ old('iap_google_api_key', $settings['iap_google_api_key'] ?? '') }}">
                            @error('iap_google_api_key')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
            <div class="text-end">
                <button type="submit" id="submit-button" class="btn btn-primary">{{ __('messages.save') }}</button>
            </div>
        </form>
    </div>
@endsection
@push('after-scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.toggle-input').forEach(function(toggle) {
                toggle.addEventListener('change', function() {
                    var targetSelector = toggle.getAttribute('data-toggle-target');
                    var target = document.querySelector(targetSelector);
                    if (!target) {
                        console.warn('Target not found:', targetSelector);
                        return;
                    }
                    if (toggle.checked) {
                        target.classList.remove('d-none');
                        target.querySelectorAll('input').forEach(function(input) {
                            input.disabled = false;
                        });
                    } else {
                        target.classList.add('d-none');
                        target.querySelectorAll('input').forEach(function(input) {
                            input.disabled = true;
                        });
                    }
                });
            });

            document.querySelectorAll('.toggle-input').forEach(function(toggle) {
                var targetSelector = toggle.getAttribute('data-toggle-target');
                var target = document.querySelector(targetSelector);
                if (!target) {
                    console.warn('Target not found on load:', targetSelector);
                    return;
                }
                if (!toggle.checked) {
                    target.querySelectorAll('input').forEach(function(input) {
                        input.disabled = true;
                    });
                } else {
                    target.querySelectorAll('input').forEach(function(input) {
                        input.disabled = false;
                    });
                }
            });

            var form = document.getElementById('form-submit');
            if (form) {
                form.addEventListener('submit', function() {
                    document.querySelectorAll('.toggle-input').forEach(function(toggle) {
                        var targetSelector = toggle.getAttribute('data-toggle-target');
                        var target = document.querySelector(targetSelector);
                        if (!target) {
                            console.warn('Target not found on submit:', targetSelector);
                            return;
                        }
                        if (toggle.checked) {
                            target.querySelectorAll('input').forEach(function(input) {
                                input.disabled = false;
                            });
                        }
                    });
                });
            }
        });
    </script>
@endpush
