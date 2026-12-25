{{-- Call-to-action banner --}}
<section class="section-sm">
    <div class="container">
        <div class="cta-banner" data-reveal="zoom">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="kicker">{{ __('Need help?') }}</span>
                    <h2 class="mb-2">{{ __("Can't find what you need?") }}</h2>
                    <p class="mb-0 opacity-75">{{ __('Tell us your requirement — budget, location, size — and we will find it for you.') }}</p>
                </div>
                <div class="col-lg-5 d-flex flex-wrap gap-2 justify-content-lg-end">
                    <a href="{{ route('site.contact') }}" class="btn btn-gold btn-lg btn-pill btn-arrow">{{ __('Send a message') }} <i class="bi bi-arrow-right"></i></a>
                    @if(setting('company_whatsapp'))<a href="https://wa.me/{{ preg_replace('/\D+/', '', setting('company_whatsapp')) }}?text={{ rawurlencode(__('Hello, I am looking for a property.')) }}" target="_blank" rel="noopener" class="btn btn-success btn-lg btn-pill"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>@endif
                    @if(setting('company_phone'))<a href="tel:{{ setting('company_phone') }}" class="btn btn-light btn-lg btn-pill"><i class="bi bi-telephone me-1"></i>{{ __('Call us') }}</a>@endif
                </div>
            </div>
        </div>
    </div>
</section>
