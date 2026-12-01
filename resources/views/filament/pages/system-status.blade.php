@php
    $tz = config('wisal.display_timezone');
    $fmt = fn ($d) => $d ? $d->timezone($tz)->format('Y-m-d H:i') . ' (' . $d->diffForHumans() . ')' : __('admin.system.never');
    $na = __('admin.system.not_available');
    $row = fn ($ok) => $ok ? 'success' : 'danger';
@endphp
<x-filament-panels::page>
    <div class="grid gap-4 md:grid-cols-2">
        <x-filament::section :heading="__('admin.system.database')">
            <x-filament::badge :color="$row($db['ok'])">{{ $db['ok'] ? __('admin.system.connected') : __('admin.system.disconnected') }}</x-filament::badge>
            @if ($db['ok'])
                <p class="mt-2 text-sm">{{ $db['driver'] }} {{ $db['version'] }} — {{ $db['latency_ms'] }} ms</p>
            @endif
        </x-filament::section>

        <x-filament::section :heading="__('admin.system.scheduler')">
            <x-filament::badge :color="$row($scheduler['healthy'])">{{ $scheduler['healthy'] ? __('admin.system.running') : __('admin.system.not_running') }}</x-filament::badge>
            <p class="mt-2 text-sm">{{ __('admin.system.last_run') }}: {{ $fmt($scheduler['last_ran_at']) }}</p>
        </x-filament::section>

        <x-filament::section :heading="__('admin.system.queue')">
            <p class="text-sm">{{ __('admin.system.driver') }}: {{ $queue['driver'] }}</p>
            <p class="text-sm">{{ __('admin.system.pending_jobs') }}: {{ $queue['pending'] ?? $na }}</p>
            <p class="text-sm">{{ __('admin.system.failed_jobs') }}: <strong @class(['text-danger-600' => $queue['failed'] > 0])>{{ $queue['failed'] }}</strong> ({{ __('admin.system.last_24h') }}: {{ $queue['failed_last_24h'] }})</p>
            <p class="text-sm">{{ __('admin.system.last_worker') }}: {{ $fmt($queue['last_worker_run']) }}</p>
        </x-filament::section>

        <x-filament::section :heading="__('admin.system.mail')">
            <x-filament::badge :color="$mail['configured'] ? 'success' : 'warning'">{{ $mail['configured'] ? __('admin.system.mail_configured', ['driver' => $mail['driver']]) : __('admin.system.mail_not_configured') }}</x-filament::badge>
            @unless ($mail['configured'])
                <p class="mt-2 text-sm text-gray-500">{{ __('admin.system.mail_help') }}</p>
            @endunless
        </x-filament::section>

        <x-filament::section :heading="__('admin.system.backup')">
            <p class="text-sm">{{ __('admin.system.last_backup') }}: {{ $fmt($backup['last_success']) }}</p>
            <p class="text-sm">{{ __('admin.system.last_verified') }}: {{ $backup['last_verified'] ? $fmt(\Illuminate\Support\Carbon::parse($backup['last_verified'])) : __('admin.system.never') }}</p>
            <p class="text-sm">{{ __('admin.system.size') }}: {{ $backup['last_size'] ? \Illuminate\Support\Number::fileSize($backup['last_size'], 1) : $na }}</p>
            <p class="text-sm">{{ __('admin.system.backup_key') }}: <x-filament::badge :color="$backup['key_configured'] ? 'success' : 'danger'">{{ $backup['key_configured'] ? __('admin.system.configured') : __('admin.system.missing') }}</x-filament::badge></p>
            @if ($backup['last_failure'])
                <p class="mt-2 text-sm text-danger-600">{{ __('admin.system.last_failure') }}: {{ $fmt($backup['last_failure']) }}</p>
            @endif
        </x-filament::section>

        <x-filament::section :heading="__('admin.system.environment')">
            <p class="text-sm">APP_ENV: {{ $env['env'] }} · PHP {{ $env['php'] }} · Laravel {{ $env['laravel'] }}</p>
            <p class="text-sm">APP_URL: {{ $env['url'] }}</p>
            <p class="text-sm">Debug: <x-filament::badge :color="$env['debug'] && $env['env'] === 'production' ? 'danger' : 'gray'">{{ $env['debug'] ? 'ON' : 'OFF' }}</x-filament::badge>
                HTTPS: <x-filament::badge :color="$row($env['https'])">{{ $env['https'] ? 'ON' : 'OFF' }}</x-filament::badge></p>
            <p class="text-sm">{{ __('admin.system.media_size') }}: {{ $mediaSize !== null ? \Illuminate\Support\Number::fileSize($mediaSize, 1) : $na }}</p>
            <p class="text-sm">{{ __('admin.system.disk_free') }}: {{ $env['disk_free'] ? \Illuminate\Support\Number::fileSize($env['disk_free'], 1) : $na }}</p>
        </x-filament::section>
    </div>
</x-filament-panels::page>
