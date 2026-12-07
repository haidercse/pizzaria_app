{{--
    Preferred time cell (Shift Manager).
    unavailable = lal, baki sob (morning / evening / full_day / custom) = sobuj, kichu na thakle = dhushor.
    @include('backend.pages.shift.partials.preferred-time', ['availability' => $availability])
--}}
@php
    $preferred = trim((string) ($availability?->preferred_time ?? ''));
    $preferredKey = strtolower($preferred);
    $preferredClass = $preferred === '' || $preferredKey === 'n/a'
        ? 'pref-none'
        : ($preferredKey === 'unavailable' ? 'pref-unavailable' : 'pref-available');
    $preferredLabel = $preferred === '' ? 'N/A' : ucfirst(str_replace('_', ' ', $preferred));
    $preferredIcon = ['pref-unavailable' => 'fa-ban', 'pref-available' => 'fa-check-circle', 'pref-none' => 'fa-minus-circle'][$preferredClass];
@endphp
<td class="pref-cell {{ $preferredClass }}-cell" data-preferred="{{ $preferred === '' ? 'N/A' : $preferred }}">
    <span class="pref-badge {{ $preferredClass }}">
        <i class="fa {{ $preferredIcon }}" aria-hidden="true"></i>
        {{ $preferredLabel }}
    </span>
</td>
