{{-- Needs: value (none|review|approved|rejected) --}}
@php
    $map = ['none' => ['Not submitted', ''], 'review' => ['Waiting for review', 'is-pending'], 'approved' => ['Verified', 'is-paid'], 'rejected' => ['Sent back', 'is-failed']];
    [$label, $class] = $map[$value] ?? [$value, ''];
@endphp
<span class="app-state {{ $class }}">{{ $label }}</span>
