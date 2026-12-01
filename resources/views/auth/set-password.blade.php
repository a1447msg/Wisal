@php($s = \App\Support\Site::settings())
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
    <title>{{ __('admin.users.set_password_title') }} | {{ $s->text('identity.site_name', 'ar') }}</title>
    <link rel="stylesheet" href="{{ \App\Support\Site::fontUrl() }}">
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center p-4">
<main class="card w-full max-w-md p-8">
    <div class="mb-6 flex items-center gap-2 text-primary">@include('site.partials.mark', ['size' => 36]) <span class="text-xl font-bold">{{ $s->text('identity.short_name', 'ar') }}</span></div>
    <h1 class="text-2xl">{{ __('admin.users.set_password_title') }}</h1>
    <p class="mt-2 text-sm text-muted">{{ __('admin.users.set_password_help') }}</p>
    @if ($errors->any())<div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-900" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
    <form method="POST" action="{{ route('password.set.store') }}" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div><label class="field-label" for="email">{{ __('admin.fields.email') }}</label><input class="field-input" id="email" name="email" type="email" dir="ltr" value="{{ old('email', $email) }}" required autocomplete="username"></div>
        <div><label class="field-label" for="password">{{ __('admin.users.new_password') }}</label><input class="field-input" id="password" name="password" type="password" dir="ltr" required autocomplete="new-password" minlength="12"></div>
        <div><label class="field-label" for="password_confirmation">{{ __('admin.users.confirm_password') }}</label><input class="field-input" id="password_confirmation" name="password_confirmation" type="password" dir="ltr" required autocomplete="new-password"></div>
        <button class="btn btn-primary w-full" type="submit">{{ __('admin.users.save_password') }}</button>
    </form>
</main>
</body>
</html>
