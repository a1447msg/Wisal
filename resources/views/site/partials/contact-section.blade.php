@include('site.blocks.contact_info', ['block' => null])
@if (\App\Support\Site::settings()->enabled('contact_form'))
<section class="container-site pb-10">
    <div class="card max-w-3xl p-6 sm:p-8">
        <h2 class="section-title mb-4">{{ __('site.contact.form_title') }}</h2>
        @include('site.partials.flash')
        <form method="POST" action="{{ route('contact.submit', ['locale' => app()->getLocale()]) }}" class="grid gap-5 sm:grid-cols-2" novalidate>
            @csrf
            @include('site.partials.spam-fields', ['id' => 'contact'])
            @include('site.partials.field', ['name' => 'name', 'label' => __('site.form.name'), 'required' => true, 'autocomplete' => 'name'])
            @include('site.partials.field', ['name' => 'phone', 'label' => __('site.form.phone'), 'type' => 'phone', 'autocomplete' => 'tel'])
            @include('site.partials.field', ['name' => 'email', 'label' => __('site.form.email'), 'type' => 'email', 'autocomplete' => 'email', 'help' => __('site.contact.phone_or_email')])
            @include('site.partials.field', ['name' => 'subject', 'label' => __('site.form.subject')])
            <div class="sm:col-span-2">@include('site.partials.field', ['name' => 'message', 'label' => __('site.form.message'), 'type' => 'textarea', 'required' => true])</div>
            <div class="sm:col-span-2">@include('site.partials.field', ['name' => 'privacy_consent', 'label' => \App\Support\Site::settings()->text('consent.privacy_text', null, true), 'type' => 'checkbox', 'required' => true])</div>
            <div class="sm:col-span-2"><button type="submit" class="btn btn-primary w-full sm:w-auto">{{ __('site.form.send') }}</button></div>
        </form>
    </div>
</section>
@endif
