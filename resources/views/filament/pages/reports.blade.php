<x-filament-panels::page>
    <div class="flex flex-wrap items-end gap-4">
        <label class="text-sm">{{ __('admin.fields.from') }}
            <input type="date" wire:model.live="from" class="fi-input block rounded-lg border-gray-300 dark:bg-gray-900">
        </label>
        <label class="text-sm">{{ __('admin.fields.until') }}
            <input type="date" wire:model.live="until" class="fi-input block rounded-lg border-gray-300 dark:bg-gray-900">
        </label>
        @if ($canExport)
            <x-filament::button tag="a" color="gray" icon="heroicon-o-arrow-down-tray" target="_blank"
                :href="route('admin.export.report', ['from' => $from, 'until' => $until])">{{ __('admin.export_csv') }}</x-filament::button>
        @endif
    </div>

    <div class="grid gap-4 md:grid-cols-3">
        <x-filament::section><div class="text-sm text-gray-500">{{ __('admin.dashboard.registrations_total') }}</div><div class="text-3xl font-bold">{{ $summary['total'] }}</div></x-filament::section>
        <x-filament::section><div class="text-sm text-gray-500">{{ __('admin.dashboard.unique_beneficiaries') }}</div><div class="text-3xl font-bold">{{ $summary['unique'] }}</div></x-filament::section>
        <x-filament::section><div class="text-sm text-gray-500">{{ __('admin.reports.unique_accepted') }}</div><div class="text-3xl font-bold">{{ $summary['unique_accepted'] }}</div></x-filament::section>
    </div>
    <p class="text-xs text-gray-500">{{ __('admin.reports.note') }}</p>

    <x-filament::section :heading="__('admin.dashboard.by_status')">
        <div class="flex flex-wrap gap-3">
            @foreach ($summary['by_status'] as $label => $n)
                <x-filament::badge>{{ $label }}: {{ $n }}</x-filament::badge>
            @endforeach
        </div>
    </x-filament::section>

    @foreach ([['admin.reports.by_offering', $byOffering, true], ['admin.reports.by_neighborhood', $byNeighborhood, false], ['admin.reports.by_age_group', $byAgeGroup, false]] as [$title, $rows, $isOffering])
        <x-filament::section :heading="__($title)">
            @if (count($rows) === 0)
                <p class="text-sm text-gray-500">{{ __('admin.reports.empty') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="text-start text-gray-500">
                            <th class="p-2 text-start">{{ $isOffering ? __('admin.registrations.offering') : __('admin.reports.dimension') }}</th>
                            <th class="p-2 text-start">{{ __('admin.reports.requests') }}</th>
                            @if ($isOffering)<th class="p-2 text-start">{{ __('admin.reports.accepted') }}</th><th class="p-2 text-start">{{ __('admin.reports.waitlisted') }}</th><th class="p-2 text-start">{{ __('admin.fields.capacity') }}</th>@endif
                            <th class="p-2 text-start">{{ __('admin.reports.unique') }}</th>
                        </tr></thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr class="border-t border-gray-200 dark:border-white/10">
                                    <td class="p-2">{{ $row['title'] ?? $row['label'] }}</td>
                                    <td class="p-2">{{ $row['total'] }}</td>
                                    @if ($isOffering)<td class="p-2">{{ $row['accepted'] }}</td><td class="p-2">{{ $row['waitlisted'] }}</td><td class="p-2">{{ $row['capacity'] ?? '∞' }}</td>@endif
                                    <td class="p-2">{{ $row['unique'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
