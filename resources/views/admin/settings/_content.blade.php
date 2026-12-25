{{-- ---------------- Website content: About Us, numbers, why choose us, testimonials, contact page ---------------- --}}
<div class="tab-pane fade" id="content">
    <form method="POST" action="{{ route('admin.settings.content') }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="alert alert-info small py-2"><i class="bi bi-info-circle me-1"></i>{{ __('This text appears on the website home page, the About Us page and the Contact Us page. A field left empty shows the standard text.') }}
            <a href="{{ route('site.about') }}" target="_blank" class="ms-1">{{ __('Open About Us') }} <i class="bi bi-box-arrow-up-right"></i></a></div>
        <div class="row g-3">
            <div class="col-xl-7">
                <div class="card h-100"><div class="card-body">
                    <div class="form-section">{{ __('About Us') }}</div>
                    <div class="row g-3">
                        @include('partials.field', ['name' => 'about_title', 'label' => __('Heading'), 'value' => site_text('about_title'), 'col' => 'col-12', 'attrs' => 'maxlength="150"'])
                        @include('partials.field', ['name' => 'about_subtitle', 'label' => __('Short introduction (home page)'), 'type' => 'textarea', 'rows' => 2, 'value' => site_text('about_subtitle'), 'col' => 'col-12', 'attrs' => 'maxlength="400"'])
                        @include('partials.field', ['name' => 'about_body', 'label' => __('About Us text (About page)'), 'type' => 'textarea', 'rows' => 7, 'value' => site_text('about_body'), 'col' => 'col-12', 'editor' => 'full'])
                        @include('partials.field', ['name' => 'about_mission', 'label' => __('Our mission'), 'type' => 'textarea', 'rows' => 2, 'value' => site_text('about_mission'), 'col' => 'col-md-6', 'attrs' => 'maxlength="600"'])
                        @include('partials.field', ['name' => 'about_vision', 'label' => __('Our vision'), 'type' => 'textarea', 'rows' => 2, 'value' => site_text('about_vision'), 'col' => 'col-md-6', 'attrs' => 'maxlength="600"'])
                        <div class="col-md-7">
                            <label class="form-label" for="f_about_image">{{ __('About Us photo') }}</label>
                            <input type="file" name="about_image" id="f_about_image" class="form-control @error('about_image') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" data-thumb-input="#aboutPreview">
                            @error('about_image')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            <div class="form-text">{{ __('A wide photo of your office, team or a project. JPG / PNG / WEBP.') }}</div>
                            @if(setting('about_image'))<div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="remove_about_image" value="1" id="rmAbout"><label class="form-check-label small" for="rmAbout">{{ __('Remove photo') }}</label></div>@endif
                        </div>
                        <div class="col-md-5"><div class="thumb-preview" id="aboutPreview">@if(setting('about_image'))<img src="{{ asset('uploads/' . setting('about_image')) }}" alt="">@else<i class="bi bi-image fs-1"></i>@endif</div></div>
                        <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" name="show_team" value="1" id="showTeam" @checked(site_text('show_team') === '1')>
                            <label class="form-check-label" for="showTeam">{{ __('Show our team (active staff names and designations) on the About page') }}</label></div></div>
                    </div>
                </div></div>
            </div>
            <div class="col-xl-5">
                <div class="card mb-3"><div class="card-body">
                    <div class="form-section">{{ __('Numbers') }}</div>
                    <div class="row g-3">
                        @include('partials.field', ['name' => 'stat_years', 'label' => __('Years of experience'), 'type' => 'number', 'value' => site_text('stat_years'), 'col' => 'col-4'])
                        @include('partials.field', ['name' => 'stat_clients', 'label' => __('Happy clients'), 'type' => 'number', 'value' => site_text('stat_clients'), 'col' => 'col-4'])
                        @include('partials.field', ['name' => 'stat_deals', 'label' => __('Deals closed'), 'type' => 'number', 'value' => site_text('stat_deals'), 'col' => 'col-4'])
                        <div class="col-12 form-text mt-1">{{ __('The number of listed properties is counted automatically.') }}</div>
                    </div>
                </div></div>
                <div class="card"><div class="card-body">
                    <div class="form-section">{{ __('Contact Us page') }}</div>
                    <div class="row g-3">
                        @include('partials.field', ['name' => 'contact_intro', 'label' => __('Introduction'), 'type' => 'textarea', 'rows' => 2, 'value' => site_text('contact_intro'), 'col' => 'col-12', 'attrs' => 'maxlength="400"'])
                        @include('partials.field', ['name' => 'office_hours', 'label' => __('Office hours'), 'value' => site_text('office_hours'), 'col' => 'col-12', 'attrs' => 'maxlength="150"'])
                    </div>
                </div></div>
            </div>
            <div class="col-12">
                <div class="card"><div class="card-body">
                    <div class="form-section">{{ __('Why choose us') }}</div>
                    <div class="row g-3">
                        @foreach(range(1, 4) as $i)
                            <div class="col-md-6 col-xl-3">
                                <div class="p-3 rounded-3 h-100" style="background:var(--spm-bg)">
                                    <div class="input-group input-group-sm mb-2">
                                        <span class="input-group-text"><i class="bi {{ site_text("why_{$i}_icon") }}" id="whyIcon{{ $i }}"></i></span>
                                        <input type="text" name="why_{{ $i }}_icon" value="{{ old("why_{$i}_icon", site_text("why_{$i}_icon")) }}" class="form-control @error("why_{$i}_icon") is-invalid @enderror" maxlength="50" placeholder="bi-star" aria-label="{{ __('Icon') }}" oninput="document.getElementById('whyIcon{{ $i }}').className='bi '+this.value">
                                    </div>
                                    <input type="text" name="why_{{ $i }}_title" value="{{ old("why_{$i}_title", site_text("why_{$i}_title")) }}" class="form-control form-control-sm fw-600 mb-2" maxlength="80" placeholder="{{ __('Title') }}" aria-label="{{ __('Title') }}">
                                    <textarea name="why_{{ $i }}_text" rows="3" class="form-control form-control-sm" maxlength="250" placeholder="{{ __('Short text') }}" aria-label="{{ __('Short text') }}">{{ old("why_{$i}_text", site_text("why_{$i}_text")) }}</textarea>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="form-text">{{ __('Any Bootstrap icon name, e.g. bi-building, bi-shop, bi-tree') }}</div>

                    <div class="form-section mt-4">{{ __('Testimonials') }}</div>
                    @include('partials.field', ['name' => 'testimonials', 'label' => null, 'type' => 'textarea', 'rows' => 5, 'value' => site_text('testimonials'), 'col' => 'col-12', 'placeholder' => __('Name | What they did | Their words (one per line)'),
                        'help' => __('One per line: Name | What they did | Their words. Example: Tahmina Rahman | Bought a flat in Dhanmondi | Great service!')])
                </div></div>
            </div>
        </div>
        <div class="mt-3"><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Save website content') }}</button></div>
    </form>
</div>
