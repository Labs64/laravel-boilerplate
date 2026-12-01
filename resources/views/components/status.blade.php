@props(['on', 'yes', 'no', 'off' => 'red'])
<span class="status status-{{ $on ? 'green' : $off }}">{{ $on ? $yes : $no }}</span>
