@extends('backend.layouts.app')

@section('title')
    {{ __($module_title) }}
@endsection

@push('after-styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatable/datatables.min.css') }}">
    <link rel="stylesheet" href="{{ mix('modules/constant/style.css') }}">
@endpush

@section('content')
    <x-back-button-component route="backend.subscriptions.index" />
    {{ html()->form('POST', route('backend.subscriptions.store'))->attribute('enctype', 'multipart/form-data')->attribute('data-toggle', 'validator')->attribute('id', 'form-submit')->class('requires-validation')->attribute('novalidate', 'novalidate')->open() }}
    <div class="card">
        <div class="card-body">
            @csrf
            <div class="row gy-3">
                <div class="col-md-6">
                    {{ html()->label(__('frontend.admin') . ' <span class="text-danger">*</span>', 'user_id')->class('form-label') }}
                    <select name="user_id" id="user_id" class="form-control select2" required>
                        <option value="">{{ __('frontend.select_user') }}</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}">
                                @if($user->mobile)
                                    {{ $user->mobile }}
                                @else
                                    {{ $user->email }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @error('user_id')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                    <div class="invalid-feedback">{{ __('messages.user_field_required') }}</div>
                </div>
                <div class="col-md-6">
                    {{ html()->label(__('frontend.plans') . ' <span class="text-danger">*</span>', 'plan_id')->class('form-label') }}
                    {!! html()->select('plan_id')->class('form-control select2')->id('plan_id')->required()->html(
                            collect($plans)->map(function ($plan) use ($fixedTax, $percentageTax) {
                                    $planAmount = $plan->discount ? $plan->total_price : $plan->price;
                                    $selected = old('plan_id') == $plan->id ? 'selected' : '';
                                    $durationLabel = \Illuminate\Support\Str::plural(ucfirst($plan->duration), (int) $plan->duration_value);
                                    return "<option value=\"{$plan->id}\" {$selected}
                                                                data-price=\"{$planAmount}\"
                                                                data-fixed-tax=\"{$fixedTax}\"
                                                                data-percentage-tax=\"{$percentageTax}\"
                                                                data-currency=\"" .
                                        getCurrencySymbolByCurrency(defaultCurrency()) .
                                        "\">
                                                            {$plan->name} ({$plan->duration_value} {$durationLabel})
                                                    </option>";
                                })->prepend('<option value="" disabled selected>' . __('frontend.select_plan') . '</option>')->implode(''),
                        ) !!}
                    @error('plan_id')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                    <div class="invalid-feedback">{{ __('messages.plan_field_required') }}</div>
                </div>

                <div class="col-md-6">
                    {{ html()->label(__('frontend.amount'), 'amount')->class('form-label') }}
                    <input type="text" id="amount_display" class="form-control"
                        placeholder="{{ __('frontend.enter_amount') }}" value="{{ old('amount_display') }}" readonly>
                    <input type="hidden" id="amount" name="amount" value="{{ old('amount') }}" />
                </div>

                <div class="col-md-6">
                    {{ html()->label(__('frontend.payment_date') . ' <span class="text-danger">*</span>', 'payment_date')->class('form-label') }}
                    {{ html()->date('payment_date')->value(old('payment_date', \Carbon\Carbon::now()->format('Y-m-d')))->class('form-control')->id('payment_date')->attribute('max', \Carbon\Carbon::now()->format('Y-m-d'))->required() }}
                    @error('payment_date')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="d-grid d-sm-flex justify-content-sm-end gap-3">
        {{ html()->submit(__('frontend.submit'))->class('btn btn-primary')->id('submit-button') }}
    </div>

    {{ html()->form()->close() }}
@endsection

@push('after-scripts')
    <script>
        $(document).ready(function() {
            // Initialize Select2 with search
            $('#user_id').select2({
                placeholder: "{{ __('frontend.select_user') }}",
                allowClear: true,
                width: '100%'
            });

            // Plan change calculation
            $('#plan_id').change(function() {
                let selected = $(this).find('option:selected');
                let basePrice = parseFloat(selected.data('price')) || 0;
                let fixedTax = parseFloat(selected.data('fixed-tax')) || 0;
                let percentTax = parseFloat(selected.data('percentage-tax')) || 0;
                let percentTaxAmount = (basePrice * percentTax) / 100;
                let totalAmount = basePrice + fixedTax + percentTaxAmount;
                let formattedAmount = window.currencyFormat(totalAmount);
                $('#amount_display').val(formattedAmount);
                $('#amount').val(totalAmount);
            });

            if($('#plan_id').val()) {
                $('#plan_id').trigger('change');
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            const input = document.getElementById('payment_date');
            if (typeof flatpickr !== 'undefined') {
                flatpickr(input, {
                    dateFormat: "Y-m-d",
                    altInput: true,
                    altFormat: "d F Y",
                    maxDate: "today",
                    onReady: function(selectedDates, dateStr, instance) {
                        if (document.body.classList.contains('dark')) {
                            instance.calendarContainer.classList.add('flatpickr-dark');
                        }
                    }
                });
            }
        });
    </script>
@endpush