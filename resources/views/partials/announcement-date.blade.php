{{-- A calendar-leaf date for an announcement: day over month. --}}
<time class="announcement-date" datetime="{{ $date->toIso8601String() }}" title="{{ $date->isoFormat('LL') }}">
    <span class="announcement-day">{{ $date->isoFormat('D') }}</span>
    <span class="announcement-month">{{ $date->isoFormat('MMM') }}</span>
</time>
