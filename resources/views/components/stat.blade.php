{{-- A dashboard figure with an icon. Put the value into the default slot. --}}
@props(['label', 'icon', 'tone' => 'teal'])
<div class="card">
    <div class="stat">
        <div class="stat-icon {{ $tone }}"><x-icon :name="$icon" /></div>
        <div class="stat-content">
            <div class="stat-label">{{ $label }}</div>
            <div {{ $attributes->class('stat-value') }}>{{ $slot }}</div>
        </div>
    </div>
</div>
