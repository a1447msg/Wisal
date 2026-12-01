@php
    $locale = app()->getLocale();
    $s = \App\Support\Site::settings();
    $neighborhoods = \App\Models\Neighborhood::query()->active()->get()->mapWithKeys(fn ($n) => [$n->id => $n->tr('name', $locale) ?? $n->tr('name', 'ar')])->all();
    $ageGroups = \App\Models\AgeGroup::query()->active()->get()->mapWithKeys(fn ($n) => [$n->id => $n->tr('name', $locale) ?? $n->tr('name', 'ar')])->all();
    $fields = $schema->customFields();
    $guardian = $schema->requiresGuardian();
@endphp
<section id="register" class="card p-6 sm:p-8" aria-labelledby="register-title">
    <h2 id="register-title" class="section-title">{{ __('site.registration.form_title') }}</h2>
    <p class="mt-2 text-muted">{{ __('site.registration.form_help') }}</p>
    @if ($state === 'waitlist')
        <p class="mt-3 rounded-lg bg-amber-50 p-3 text-amber-900">{{ __('site.registration.waitlist_notice') }}</p>
    @endif
    <div class="mt-6">@include('site.partials.flash')</div>
    @error('registration')<p class="field-error mb-4">{{ $message }}</p>@enderror
    @error('form')<p class="field-error mb-4">{{ $message }}</p>@enderror

    <form method="POST" action="{{ $registerUrl }}" class="grid gap-5 sm:grid-cols-2" novalidate>
        @csrf
        @include('site.partials.spam-fields', ['id' => 'reg'])

        @if ($guardian)
            <fieldset class="sm:col-span-2 grid gap-5 rounded-lg border border-line p-4 sm:grid-cols-2">
                <legend class="px-2 font-semibold">{{ __('site.registration.guardian_section') }}</legend>
                @include('site.partials.field', ['name' => 'guardian_name', 'label' => __('site.form.guardian_name'), 'required' => true, 'autocomplete' => 'name'])
                @include('site.partials.field', ['name' => 'guardian_phone', 'label' => __('site.form.guardian_phone'), 'type' => 'phone', 'required' => true, 'autocomplete' => 'tel'])
                @include('site.partials.field', ['name' => 'guardian_relation', 'label' => __('site.form.guardian_relation'), 'type' => 'select', 'required' => true, 'options' => collect(['father', 'mother', 'brother', 'sister', 'guardian'])->mapWithKeys(fn ($k) => [__('site.relation.' . $k) => __('site.relation.' . $k)])->all()])
            </fieldset>
        @endif

        <fieldset class="sm:col-span-2 grid gap-5 sm:grid-cols-2">
            <legend class="mb-1 font-semibold">{{ $guardian ? __('site.registration.participant_section') : __('site.registration.your_details') }}</legend>
            @include('site.partials.field', ['name' => 'full_name', 'label' => __('site.form.full_name'), 'required' => true, 'autocomplete' => $guardian ? 'off' : 'name'])
            @include('site.partials.field', ['name' => 'phone', 'label' => $guardian ? __('site.form.contact_phone') : __('site.form.phone'), 'type' => 'phone', 'required' => true, 'autocomplete' => 'tel', 'help' => $guardian ? __('site.registration.sibling_help') : null])
            @include('site.partials.field', ['name' => 'email', 'label' => __('site.form.email_optional'), 'type' => 'email', 'autocomplete' => 'email'])
            @if ($neighborhoods)
                @include('site.partials.field', ['name' => 'neighborhood_id', 'label' => __('site.form.neighborhood'), 'type' => 'select', 'required' => true, 'options' => $neighborhoods])
            @endif
            @if ($ageGroups)
                @include('site.partials.field', ['name' => 'age_group_id', 'label' => __('site.form.age_group'), 'type' => 'select', 'required' => true, 'options' => $ageGroups])
            @endif
        </fieldset>

        @foreach ($fields as $field)
            <div @class(['sm:col-span-2' => in_array($field->type->value, ['textarea', 'multiselect', 'checkbox'], true)])>
                @include('site.partials.field', [
                    'name' => 'answers[' . $field->key . ']',
                    'label' => $field->tr('label') ?? $field->tr('label', 'ar'),
                    'type' => $field->type->value,
                    'required' => $field->is_required,
                    'help' => $field->tr('help'),
                    'options' => $field->optionLabels(),
                ])
            </div>
        @endforeach

        <div class="sm:col-span-2 space-y-3 rounded-lg bg-surface p-4">
            @if ($guardian)
                @include('site.partials.field', ['name' => 'guardian_consent', 'label' => $s->text('consent.guardian_text', null, true), 'type' => 'checkbox', 'required' => true])
            @endif
            @include('site.partials.field', ['name' => 'privacy_consent', 'label' => $s->text('consent.privacy_text', null, true), 'type' => 'checkbox', 'required' => true])
            @include('site.partials.field', ['name' => 'marketing_consent', 'label' => $s->text('consent.marketing_text', null, true), 'type' => 'checkbox'])
            @php($privacy = \App\Models\Page::system('privacy'))
            @if ($privacy && \App\Support\Site::isPageVisible($privacy, $locale))
                <p class="text-sm"><a href="{{ $privacy->url() }}" target="_blank" class="text-primary">{{ __('site.registration.read_privacy') }}</a></p>
            @endif
        </div>

        <div class="sm:col-span-2">
            <button type="submit" class="btn btn-primary w-full sm:w-auto">{{ $state === 'waitlist' ? __('site.registration.submit_waitlist') : __('site.registration.submit') }}</button>
            <p class="mt-2 text-sm text-muted">{{ __('site.registration.submit_note') }}</p>
        </div>
    </form>
</section>
