@php $labels = ['completed' => 'Completed', 'paid' => 'Paid', 'pending' => 'Pending', 'review' => 'Review', 'failed' => 'Failed', 'expired' => 'Expired']; @endphp
<span class="app-state is-{{ $status }}">{{ $labels[$status] ?? $status }}</span>
