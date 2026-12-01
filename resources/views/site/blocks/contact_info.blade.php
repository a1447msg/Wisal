@php
    $s = \App\Support\Site::settings();
    $locale = app()->getLocale();
    $phone = $s->get('contact.phone'); $wa = $s->get('contact.whatsapp'); $email = $s->get('contact.email');
    $address = $s->text('contact.address', $locale); $hours = $s->text('contact.working_hours', $locale); $map = $s->get('contact.map_url');
    $contactPage = \App\Models\Page::system('contact');
@endphp
@if ($phone || $wa || $email || $address || ($contactPage && \App\Support\Site::isPageVisible($contactPage, $locale)))
<section class="container-site py-10">
    <div class="card grid gap-6 p-6 sm:p-8 md:grid-cols-2">
        <div>
            <h2 class="section-title">{{ $block?->t('heading') ?? __('site.contact.title') }}</h2>
            <dl class="mt-4 space-y-2">
                @if ($phone)<div><dt class="inline font-semibold">{{ __('site.contact.phone') }}:</dt> <dd class="inline"><a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" dir="ltr">{{ $phone }}</a></dd></div>@endif
                @if ($wa)<div><dt class="inline font-semibold">{{ __('site.contact.whatsapp') }}:</dt> <dd class="inline"><a href="https://wa.me/{{ \App\Services\Phone::normalize($wa) }}" target="_blank" rel="noopener" dir="ltr">{{ $wa }}</a></dd></div>@endif
                @if ($email)<div><dt class="inline font-semibold">{{ __('site.contact.email') }}:</dt> <dd class="inline"><a href="mailto:{{ $email }}">{{ $email }}</a></dd></div>@endif
                @if ($address)<div><dt class="inline font-semibold">{{ __('site.contact.address') }}:</dt> <dd class="inline">{{ $address }}</dd></div>@endif
                @if ($hours)<div><dt class="inline font-semibold">{{ __('site.contact.hours') }}:</dt> <dd class="inline">{{ $hours }}</dd></div>@endif
                @if ($map)<div><a href="{{ $map }}" target="_blank" rel="noopener" class="font-semibold text-primary">{{ __('site.contact.map') }}</a></div>@endif
            </dl>
        </div>
        @if ($contactPage && \App\Support\Site::isPageVisible($contactPage, $locale) && $contactPage->system_key !== ($page->system_key ?? null))
            <div class="flex items-center"><a href="{{ $contactPage->url() }}" class="btn btn-primary">{{ __('site.contact.write_to_us') }}</a></div>
        @endif
    </div>
</section>
@endif
