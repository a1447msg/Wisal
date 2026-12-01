@if ($state !== 'disabled')
    @php($colors = ['open' => 'bg-green-100 text-green-900', 'waitlist' => 'bg-amber-100 text-amber-900', 'upcoming' => 'bg-sky-100 text-sky-900', 'full' => 'bg-gray-200 text-gray-800', 'closed' => 'bg-gray-200 text-gray-800'])
    <span class="inline-flex items-center rounded-full px-3 py-1 {{ ($small ?? false) ? 'text-xs' : 'text-sm' }} font-semibold {{ $colors[$state] ?? '' }}">{{ __('site.registration_state.' . $state) }}</span>
@endif
