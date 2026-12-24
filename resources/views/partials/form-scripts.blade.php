{{-- Bootstrap validation + "Please wait" submit buttons (assets/js/forms.js), used by every layout --}}
<script>
    window.SPM_FORM = {!! json_encode([
        'wait' => __('Please wait...'), 'required' => __('This field is required.'), 'choose' => __('Please select an option.'), 'file' => __('Please choose a file.'),
        'email' => __('Enter a valid email address.'), 'url' => __('Enter a valid link (https://...).'), 'number' => __('Enter a valid number.'),
        'min' => __('Must be at least :min.'), 'max' => __('Must not be more than :max.'), 'minlength' => __('Enter at least :min characters.'),
        'maxlength' => __('Enter no more than :max characters.'), 'pattern' => __('The format is not valid.'), 'mobile' => __('Enter a valid mobile number.'),
        'fix' => __('Please correct the highlighted fields.'),
    ], JSON_UNESCAPED_UNICODE) !!};
</script>
<script src="{{ asset('assets/js/forms.js') }}?v=2"></script>
