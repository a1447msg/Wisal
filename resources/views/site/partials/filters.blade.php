@php($any = $options['categories'] || $options['audiences'] || $options['neighborhoods'])
<form method="GET" class="card mb-8 grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-5" role="search" aria-label="{{ __('site.filters.title') }}">
    @if (isset($filters['when']))<input type="hidden" name="when" value="{{ $filters['when'] }}">@endif
    <div class="lg:col-span-2">
        <label for="q" class="field-label">{{ __('site.filters.search') }}</label>
        <input id="q" name="q" type="search" value="{{ $filters['q'] }}" class="field-input" placeholder="{{ __('site.filters.search_placeholder') }}">
    </div>
    @if ($kinds ?? false)
        <div><label for="kind" class="field-label">{{ __('site.filters.kind') }}</label>
            <select id="kind" name="kind" class="field-input"><option value="">{{ __('site.filters.all') }}</option>
                @foreach (['program', 'service'] as $k)<option value="{{ $k }}" @selected($filters['kind'] === $k)>{{ __('site.programs.kind_' . $k) }}</option>@endforeach
            </select></div>
    @endif
    @foreach (['category' => 'categories', 'audience' => 'audiences', 'neighborhood' => 'neighborhoods'] as $param => $opt)
        @if ($options[$opt])
            <div><label for="{{ $param }}" class="field-label">{{ __('site.filters.' . $param) }}</label>
                <select id="{{ $param }}" name="{{ $param }}" class="field-input"><option value="">{{ __('site.filters.all') }}</option>
                    @foreach ($options[$opt] as $slug => $label)<option value="{{ $slug }}" @selected($filters[$param] === $slug)>{{ $label }}</option>@endforeach
                </select></div>
        @endif
    @endforeach
    <div class="flex items-end gap-2">
        <button class="btn btn-secondary w-full" type="submit">{{ __('site.filters.apply') }}</button>
    </div>
</form>
