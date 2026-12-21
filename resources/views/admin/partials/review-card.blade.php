{{-- One business waiting for verification. Needs: b (Business with owner loaded) --}}
@php $owner = $b->members->first(); @endphp
<li class="adm-item">
    <div>
        <a class="adm-name" href="{{ route('admin.client', $b) }}">{{ $b->legal_name ?: $b->name }}</a>
        <small>{{ $b->business_type ?? 'Type not given' }} · PAN {{ $b->pan_number ?? '—' }} · {{ count($b->documents ?? []) }} of 3 documents</small>
        <small>{{ $owner?->name }} &lt;{{ $owner?->email }}&gt; · sent {{ $b->submitted_at?->diffForHumans() ?? 'unknown' }}</small>
    </div>
    <a class="app-button is-main" href="{{ route('admin.client', $b) }}#review">Review</a>
</li>
