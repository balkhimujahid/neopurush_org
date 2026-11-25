@extends('backend.layouts.app')
@section('title')
    {{ __($module_title) }}
@endsection

@section('content')
    <x-back-button-component route="backend.banners.index" />
    {{ html()->form('PUT', route('backend.banners.update', $banner->id))->attribute('enctype', 'multipart/form-data')->attribute('data-toggle', 'validator')->attribute('id', 'form-submit')->class('requires-validation')->attribute('novalidate', 'novalidate')->open() }}
    @csrf
    <div class="card">
        <div class="card-body">
            <div class="row gy-3">
                <div class="col-md-6 col-lg-4">
                    <div class="position-relative">
                        {{ html()->label(__('banner.title'), 'poster')->class('form-label') }}
                        <div class="input-group btn-file-upload">
                            {{ html()->button('<i class="ph ph-image"></i> ' . __('messages.lbl_choose_image'))->class('input-group-text form-control')->type('button')->attribute('data-bs-toggle', 'modal')->attribute('data-bs-target', '#exampleModal')->attribute('data-image-container', 'selectedImageContainer2')->attribute('data-hidden-input', 'file_url2') }}

                            {{ html()->text('image_input2')->class('form-control')->placeholder('Select Image')->attribute('aria-label', 'Image Input 2')->attribute('data-bs-toggle', 'modal')->attribute('data-bs-target', '#exampleModal')->attribute('data-image-container', 'selectedImageContainer2')->attribute('data-hidden-input', 'file_url2')->attribute('aria-describedby', 'basic-addon1') }}
                        </div>
                        <div class="uploaded-image" id="selectedImageContainer2">
                            @if ($banner->poster_url)
                                <img src="{{ $banner->poster_url }}" class="img-fluid mb-2 box-preview-image">
                                <span class="remove-media-icon"
                                    onclick="removeImage('selectedImageContainer2', 'file_url2', 'remove_image_flag2')">×</span>
                            @endif
                        </div>
                        {{ html()->hidden('poster_url')->id('file_url2')->value($banner->poster_url) }}
                        {{ html()->hidden('remove_image')->id('remove_image_flag2')->value(0) }}
                    </div>
                    <small class="text-danger">{{ __('messages.note_recommended_banner_image_size_1') }}</small>
                </div>

                <div class="col-md-6 col-lg-4" id="web-banner-div">
                    <div class="position-relative">
                        {{ html()->label(__('banner.lbl_web_banner'), 'file_url')->class('form-label') }}
                        <div class="input-group btn-file-upload">
                            {{ html()->button('<i class="ph ph-image"></i> ' . __('messages.lbl_choose_image'))->class('input-group-text form-control')->type('button')->attribute('data-bs-toggle', 'modal')->attribute('data-bs-target', '#exampleModal')->attribute('data-image-container', 'selectedImageContainer1')->attribute('data-hidden-input', 'file_url1') }}

                            {{ html()->text('image_input1')->class('form-control')->placeholder('Select Image')->attribute('aria-label', 'Image Input 1')->attribute('data-bs-toggle', 'modal')->attribute('data-bs-target', '#exampleModal')->attribute('data-image-container', 'selectedImageContainer1')->attribute('data-hidden-input', 'file_url1')->attribute('aria-describedby', 'basic-addon1') }}
                        </div>
                        <div class="uploaded-image" id="selectedImageContainer1">
                            @if ($banner->file_url)
                                <img src="{{ $banner->file_url }}" class="img-fluid mb-2 box-preview-image">
                                <span class="remove-media-icon"
                                    onclick="removeImage('selectedImageContainer1', 'file_url1', 'remove_image_flag1')">×</span>
                            @endif
                        </div>
                        {{ html()->hidden('file_url')->id('file_url1')->value($banner->file_url) }}
                        {{ html()->hidden('remove_image')->id('remove_image_flag1')->value(0) }}
                    </div>
                    <small class="text-danger">{{ __('messages.note_recommended_banner_image_size_2') }}</small>
                </div>


                <div class="col-md-6 col-lg-4" id="tv-banner-div">
                    <div class="position-relative">
                        {{ html()->label(__('banner.lbl_tv_banner'), 'poster_tv')->class('form-label') }}
                        <div class="input-group btn-file-upload">
                            {{ html()->button('<i class="ph ph-image"></i> ' . __('messages.lbl_choose_image'))->class('input-group-text form-control')->type('button')->attribute('data-bs-toggle', 'modal')->attribute('data-bs-target', '#exampleModal')->attribute('data-image-container', 'selectedImageContainerTv')->attribute('data-hidden-input', 'file_urltv') }}

                            {{ html()->text('image_input2')->class('form-control')->placeholder('Select Image')->attribute('aria-label', 'Image Input 2')->attribute('data-bs-toggle', 'modal')->attribute('data-bs-target', '#exampleModal')->attribute('data-image-container', 'selectedImageContainerTv')->attribute('data-hidden-input', 'file_urltv')->attribute('aria-describedby', 'basic-addon1') }}
                        </div>
                        <div class="uploaded-image" id="selectedImageContainerTv">
                            @if ($banner->poster_tv_url)
                                <img src="{{ $banner->poster_tv_url }}" class="img-fluid mb-2 box-preview-image">
                                <span class="remove-media-icon"
                                    onclick="removeTvImage('selectedImageContainerTv', 'file_urltv', 'remove_image_flag_tv')">×</span>
                            @endif
                        </div>
                        {{ html()->hidden('poster_tv_url')->id('file_urltv')->value($banner->poster_tv_url) }}
                        {{ html()->hidden('remove_image')->id('remove_image_flag_tv')->value(0) }}
                    </div>
                    <small class="text-danger">{{ __('messages.note_recommended_banner_image_size_2') }}</small>
                </div>
                <div class="row gy-3">
                    <div class="col-md-6 col-lg-4">
                        {{ html()->label(__('banner.lbl_banner_for') . '<span class="text-danger">*</span>', 'banner_for')->class('form-label') }}
                        {{ html()->select(
                                'banner_for',
                                [
                                    '' => __('messages.lbl_select_banner_for'),
                                    'home' => __('messages.lbl_home'),
                                    'movie' => __('messages.movie'),
                                    'tv_show' => __('messages.tvshow'),
                                    'video' => __('messages.video'),
                                    'promotional' => __('messages.lbl_promotions'),
                                ],
                                old('banner_for', $banner->banner_for),
                            )->class('form-control select2')->id('banner_for')->attribute('required', 'required') }}
                        @error('banner_for')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                        <div class="invalid-feedback" id="banner-for-error">{{ __('messages.banner_for_field_required') }}</div>
                    </div>

                    <div class="col-md-6 col-lg-4">
                        {{ html()->label(__('banner.lbl_status'), 'status')->class('form-label') }}
                        <div class="d-flex justify-content-between align-items-center form-control">
                            {{ html()->label(__('messages.active'), 'status')->class('form-label mb-0 text-body') }}
                            <div class="form-check form-switch">
                                {{ html()->hidden('status', 0) }}
                                {{ html()->checkbox('status', old('status', $banner->status))->class('form-check-input')->id('status')->value(1) }}
                            </div>
                        </div>
                        @error('status')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="col-md-6 col-lg-4  mt-3">


                        {{ html()->label(__('banner.lbl_in_app_status'), 'in_app')->class('form-label') }}
                        <div class="d-flex justify-content-between form-control">
                            {{ html()->label(__('messages.active'), 'in_app')->class('form-label mb-0 text-body') }}
                            <div class="form-check form-switch">
                                {{ html()->hidden('in_app', 0) }}
                                {{ html()->checkbox('in_app',old('in_app', isset($banner) ? $banner->in_app : 0))->class('form-check-input')->id('in_app')->value(1) }}
                                @error('in_app')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                    </div>
                </div>
                <div class="row gy-3" id="banner-type-div">
                    <div class="col-md-4 col-lg-4 mt-3">
                        {{ html()->label(__('banner.lbl_type') . '<span class="text-danger">*</span>', 'type')->class('form-label') }}
                        {{ html()->select('type', $types, old('type', $banner->type))->class('form-control select2')->id('type')->attribute('required', 'required') }}
                        @error('type')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                        <div class="invalid-feedback" id="name-error">{{ __('messages.type_field_required') }}</div>
                    </div>
                    {{ html()->hidden('type_id', old('type_id', $banner->type_id))->id('type_id') }}
                    {{ html()->hidden('type_name', old('type_name', $banner->type_name))->id('type_name') }}
                    <div class="col-md-4 col-lg-4 mt-3">
                        {{ html()->label(__('banner.lbl_name') . '<span class="text-danger">*</span>', 'name')->class('form-label') }}
                        {{ html()->select('name_id', isset($names[$banner->type]) ? $names[$banner->type] : [], old('name_id', $banner->type_id))->class('form-control select2')->id('name_id')->attribute('required', 'required') }}
                        @error('name_id')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                        <div class="invalid-feedback" id="name-error">{{ __('messages.name_field_required') }}</div>
                    </div>
                </div>
                <div class="row gy-3" id="banner-title-div" style="display: none;">
                    <div class="col-md-4 col-lg-4 mt-3">
                        {{ html()->label(__('banner.lbl_title') . '<span class="text-danger" id="title-required">*</span>', 'title')->class('form-label') }}
                        {{ html()->text('title', old('title', $banner->title))->class('form-control')->id('title')->placeholder(__('placeholder.lbl_banner_title'))->attribute('aria-label', 'Title')->attribute('required', 'required')->attribute('maxlength', '120') }}
                        <small class="text-muted d-block mt-1">
                            <span id="title-char-count">{{ mb_strlen(old('title', $banner->title ?? '')) }}</span> / 120 {{ __('messages.characters') }}
                        </small>
                        @error('title')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                        <div class="invalid-feedback" id="title-error">{{ __('messages.title_required') }}</div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div class="d-grid d-sm-flex justify-content-sm-end gap-3">
        {{ html()->submit(__('messages.save'))->class('btn btn-md btn-primary float-right')->id('submit-button') }}
    </div>
    {{ html()->form()->close() }}

    @include('components.media-modal')
@endsection

@push('after-scripts')
    <script>
        // Define getNames function in global scope
        async function getNames(type, selectedNameId = "") {
            var get_names_list = "{{ route('backend.banners.index_list', ['type' => ':type']) }}".replace(':type',
                type);

            const response = await fetch(get_names_list);
            const result = await response.json();

            var formattedResult = [{
                id: '',
                text: "{{ __('messages.select_name') }}"
            }];

            var names = result.map(function(item) {
                return {
                    id: item.id,
                    text: item.name,
                    thumbnail_url: item.thumbnail_url,
                    poster_url: item.poster_url,
                    poster_tv_url: item.poster_tv_url
                };
            });

            formattedResult = formattedResult.concat(names);

            $('#name_id').select2({
                width: '100%',
                data: formattedResult
            });

            if (selectedNameId) {
                $('#name_id').val(selectedNameId).trigger('change');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {

            $('#type').change(function() {
                var type = $(this).val();
                var typeName = $('#type option:selected').text();

                if (type) {
                    $('#type_id').val(type);
                    $('#type_name').val(typeName);

                    $('#name_id').empty();
                    getNames(type);
                } else {
                    $('#name_id').empty();
                }
            });

            $('#name_id').change(function() {
                var selectedNameId = $(this).val();
                var selectedNameText = $('#name_id option:selected').text();

                if (selectedNameId) {
                    $('#type_id').val(selectedNameId);
                    $('#type_name').val(selectedNameText);
                } else {
                    $('#type_id').val('');
                    $('#type_name').val('');
                }

                if (selectedNameId) {
                    $('#name_id').off('change'); // Temporarily unbind the change event
                    getNames($('#type').val(), selectedNameId).then(() => {
                        $('#name_id').on('change', arguments.callee); // Rebind the change event
                        var selectedNameId = $(this).val();



                        var selectedOption = $('#name_id').select2('data')[0];
                        var posterUrl = selectedOption.poster_url;
                        var thumbnailUrl = selectedOption.thumbnail_url;
                        var posterTvUrl = selectedOption.poster_tv_url;

                        $('#name_id').val(selectedOption.id);
                        $('#type_id').val(selectedOption.id);
                        $('#type_name').val(selectedOption.text);


                        if (thumbnailUrl) {
                            $('#file_url1').val(thumbnailUrl);
                            $('#selectedImageContainer1').html(`
         <div class="position-relative d-inline-block">
            <img src="${thumbnailUrl}" class="img-fluid avatar-150">
            <span class="remove-media-icon"
                  onclick="removeImage('selectedImageContainer1', 'file_url1', 'remove_image_flag1')">×</span>
          </div>
        `);
                            $('#removeImageBtn1').removeClass('d-none');
                        } else {
                            $('#selectedImageContainer1').html('');
                            $('#file_url1').val('');
                            $('#removeImageBtn1').addClass('d-none');
                        }

                        if (posterTvUrl) {
                            $('#file_urltv').val(posterTvUrl);
                            $('#selectedImageContainerTv').html(`
          <div class="position-relative d-inline-block">
            <img src="${posterTvUrl}" class="img-fluid avatar-150">
            <span class="remove-media-icon"
                  onclick="removeTvImage('selectedImageContainerTv', 'file_urltv', 'remove_image_flag3')">×</span>
          </div>
        `);
                            $('#removeImageBtn3').removeClass('d-none');
                        } else {
                            $('#selectedImageContainerTv').html('');
                            $('#file_urltv').val('');
                            $('#removeImageBtn3').addClass('d-none');
                        }

                        if (posterUrl) {
                            $('#file_url2').val(posterUrl);
                            $('#selectedImageContainer2').html(`
          <div class="position-relative d-inline-block">
            <img src="${posterUrl}" class="img-fluid avatar-150">
            <span class="remove-media-icon"
                  onclick="removeImage('selectedImageContainer2', 'file_url2', 'remove_image_flag2')">×</span>
          </div>
        `);
                            $('#removeImageBtn2').removeClass('d-none');
                        } else {
                            $('#selectedImageContainer2').html('');
                            $('#file_url2').val('');
                            $('#removeImageBtn2').addClass('d-none');
                        }
                    });

                }
            });

            function removeImage(containerId, hiddenInputId, removedFlagId) {
                var container = document.getElementById(containerId);
                var hiddenInput = document.getElementById(hiddenInputId);
                var removedFlag = document.getElementById(removedFlagId);

                container.innerHTML = '';
                hiddenInput.value = '';
                removedFlag.value = 1;
            }

            window.removeImage = removeImage;

            function removeTvImage(containerId, hiddenInputId, removedFlagId) {
                var container = document.getElementById(containerId);
                var hiddenInput = document.getElementById(hiddenInputId);
                var removedFlag = document.getElementById(removedFlagId);

                container.innerHTML = '';
                hiddenInput.value = '';
                removedFlag.value = 1;
            }

            window.removeTvImage = removeTvImage;

            $('#removeImageBtn1').click(function() {
                removeImage('selectedImageContainer1', 'file_url1', 'remove_image_flag1');
            });

            $('#removeImageBtn2').click(function() {
                removeImage('selectedImageContainer2', 'file_url2', 'remove_image_flag2');
            });
        });
        //   function populateBannerFor(selectedType, selectedValue = '') {
        //     let options = {
        //         home: 'Home',
        //     };

        //     if (selectedType === 'movie') {
        //         options.movie = 'Movie';
        //     } else if (selectedType === 'tvshow') {
        //         options.tv_show = 'TV Show';
        //     } else if (selectedType === 'video') {
        //         options.video = 'Video';
        //     }

        //     let $bannerFor = $('#banner_for');
        //     $bannerFor.empty();

        //     $bannerFor.append(new Option("{{ __('placeholder.lbl_select_banner_for') }}", ""));

        //     $.each(options, function (value, text) {
        //         let option = new Option(text, value, false, value === selectedValue);
        //         $bannerFor.append(option);
        //     });

        //     $bannerFor.trigger('change');
        // }
        // Character counter for title field
        function updateTitleCharCount() {
            var titleInput = $('#title');
            var charCount = $('#title-char-count');
            if (titleInput.length && charCount.length) {
                var currentLength = titleInput.val().length;
                charCount.text(currentLength);
                if (currentLength > 120) {
                    charCount.addClass('text-danger');
                } else {
                    charCount.removeClass('text-danger');
                }
            }
        }

        // Initialize character counter on page load and when title field is shown
        $(document).ready(function() {
            updateTitleCharCount();
            $('#title').on('input keyup paste', function() {
                updateTitleCharCount();
            });
        });

        $("#banner_for").on('change', function() {
            var selectedBannerFor = $(this).val();
            var typeSelect = $('#type');
            var nameSelect = $('#name_id');
            var titleInput = $('#title');
            var typeRequired = $('#type-required');
            var nameRequired = $('#name-required');
            var titleRequired = $('#title-required');

            if (selectedBannerFor === 'promotional') {
                // For promotional: hide type/name fields, show title field
                $('#banner-type-div').hide();
                $('#banner-title-div').show();
                // Hide web banner and TV banner fields
                $('#web-banner-div').hide();
                $('#tv-banner-div').hide();

                // Make type and name not required, title required
                typeSelect.removeAttr('required');
                nameSelect.removeAttr('required');
                titleInput.attr('required', 'required');
                typeRequired.hide();
                nameRequired.hide();
                titleRequired.show();
                
                // Update character counter when title field is shown
                setTimeout(function() {
                    updateTitleCharCount();
                }, 100);

                // Clear type and name selections
                typeSelect.val('').trigger('change.select2');
                nameSelect.empty().trigger('change.select2');
                $('#type_id').val('');
                $('#type_name').val('');
            } else {
                // For non-promotional: show type/name fields, hide title field
                $('#banner-type-div').show();
                $('#banner-title-div').hide();
                // Show web banner and TV banner fields
                $('#web-banner-div').show();
                $('#tv-banner-div').show();

                // Make type and name required, title not required
                typeSelect.attr('required', 'required');
                nameSelect.attr('required', 'required');
                titleInput.removeAttr('required');
                typeRequired.show();
                nameRequired.show();
                titleRequired.hide();

                // Clear name field first to prevent old records from showing
                nameSelect.empty().trigger('change.select2');
                $('#type_id').val('');
                $('#type_name').val('');

                // Set type to selected banner_for value and load names
                if (selectedBannerFor) {
                    if (selectedBannerFor === 'tv_show') {
                        selectedBannerFor = 'tvshow';
                    }
                    $('#type').val(selectedBannerFor).trigger('change.select2');
                    getNames(selectedBannerFor);
                }
            }
        });

        // Validation functions for banner form
        function validateField(field) {
            const fieldId = field.id;
            const fieldError = document.getElementById(`${fieldId}-error`);
            let isValid = true;

            if (!field.value.trim()) {
                field.classList.add('is-invalid');
                if (fieldError) {
                    fieldError.style.display = 'block';
                }
                isValid = false;
            } else {
                field.classList.remove('is-invalid');
                if (fieldError) {
                    fieldError.style.display = 'none';
                }
            }

            return isValid;
        }

        function validateBannerForm() {
            const bannerForField = document.getElementById('banner_for');
            let isValid = true;

            if (bannerForField && bannerForField.value === 'promotional') {
                // For promotional banners: validate title only
                const titleField = document.getElementById('title');

                if (titleField && titleField.required) {
                    if (!validateField(titleField)) {
                        isValid = false;
                    }
                }
            } else if (bannerForField && bannerForField.value && bannerForField.value !== 'promotional') {
                // For non-promotional banners: validate type and name only
                const typeField = document.getElementById('type');
                const nameField = document.getElementById('name_id');

                if (typeField && typeField.required) {
                    if (!validateField(typeField)) {
                        isValid = false;
                    }
                }

                if (nameField && nameField.required) {
                    if (!validateField(nameField)) {
                        isValid = false;
                    }
                }
            } else {
                // For all other cases, validate all required fields
                const requiredFields = document.querySelectorAll('#form-submit [required]');
                requiredFields.forEach(field => {
                    if (!validateField(field)) {
                        isValid = false;
                    }
                });
            }

            return isValid;
        }

        // Override form submission for banner form
        $('#form-submit').on('submit', function(e) {
            e.preventDefault();

            if (!validateBannerForm()) {
                return false;
            }

            // Handle null values based on banner type
            var bannerForValue = $('#banner_for').val();

            if (bannerForValue === 'promotional') {
                // For promotional: set type and name to null
                $('#type').val('');
                $('#name_id').val('');
                $('#type_id').val('');
                $('#type_name').val('');
            } else {
                // For non-promotional: set title to null
                $('#title').val('');
            }

            // If validation passes, submit the form
            this.submit();
        });

        // Initialize fields based on current banner_for value
        setTimeout(function() {
            var currentBannerFor = $('#banner_for').val();
            console.log('Current banner_for value:', currentBannerFor);
            console.log('banner-type-div exists:', $('#banner-type-div').length);
            console.log('banner-title-div exists:', $('#banner-title-div').length);

            if (currentBannerFor === 'promotional') {
                console.log('Hiding banner-type-div, showing banner-title-div');
                $('#banner-type-div').hide();
                $('#banner-title-div').show();
                // Hide web banner and TV banner fields
                $('#web-banner-div').hide();
                $('#tv-banner-div').hide();
                // Update character counter when title field is shown
                updateTitleCharCount();
            } else {
                console.log('Showing banner-type-div, hiding banner-title-div');
                $('#banner-type-div').show();
                $('#banner-title-div').hide();
                // Show web banner and TV banner fields
                $('#web-banner-div').show();
                $('#tv-banner-div').show();
            }
        }, 200);
    </script>
@endpush
