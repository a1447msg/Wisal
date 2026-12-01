<section class="container-site py-8">
    <div class="card max-w-3xl p-6 sm:p-8">
        <h2 class="section-title mb-4">{{ __('site.interest.title_' . $type) }}</h2>
        <p class="mb-6 text-muted">{{ __('site.interest.help') }}</p>
        @include('site.partials.flash')
        <form method="POST" action="{{ route('interest.submit', ['locale' => app()->getLocale(), 'type' => $type]) }}" class="grid gap-5 sm:grid-cols-2" novalidate>
            @csrf
            @include('site.partials.spam-fields', ['id' => $type])
            @include('site.partials.field', ['name' => 'name', 'label' => __('site.form.name'), 'required' => true, 'autocomplete' => 'name'])
            @include('site.partials.field', ['name' => 'organization', 'label' => __('site.form.organization'), 'required' => $type === 'partnership', 'autocomplete' => 'organization'])
            @include('site.partials.field', ['name' => 'phone', 'label' => __('site.form.phone'), 'type' => 'phone', 'required' => true, 'autocomplete' => 'tel'])
            @include('site.partials.field', ['name' => 'email', 'label' => __('site.form.email'), 'type' => 'email', 'autocomplete' => 'email'])
            <div class="sm:col-span-2">@include('site.partials.field', ['name' => 'message', 'label' => __('site.interest.message_' . $type), 'type' => 'textarea'])</div>
            <div class="sm:col-span-2">@include('site.partials.field', ['name' => 'privacy_consent', 'label' => \App\Support\Site::settings()->text('consent.privacy_text', null, true), 'type' => 'checkbox', 'required' => true])</div>
            <div class="sm:col-span-2"><button type="submit" class="btn btn-primary w-full sm:w-auto">{{ __('site.form.send') }}</button></div>
        </form>
    </div>
</section>
