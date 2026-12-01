@if (session('form_success'))
    <div class="mb-6 rounded-lg border border-green-300 bg-green-50 p-4 font-semibold text-green-900" role="status">{{ session('form_success') }}</div>
@endif
@if ($errors->any())
    <div class="mb-6 rounded-lg border border-red-300 bg-red-50 p-4 text-red-900" role="alert" tabindex="-1" id="form-errors">
        <p class="font-semibold">{{ __('site.form.fix_errors') }}</p>
        <ul class="mt-2 list-disc ps-6 text-sm">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
