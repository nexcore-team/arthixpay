@props(['value'])
@php
    $labels = ['live' => 'Live', 'beta' => 'Beta', 'soon' => 'Soon'];
@endphp
<span class="status status-{{ $value }}">{{ $labels[$value] }}</span>
