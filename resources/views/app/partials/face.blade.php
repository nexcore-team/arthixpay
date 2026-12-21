{{-- A person's photo, or their initials. Needs: person. Optional: tone (0 to 3). --}}
<i class="app-face is-{{ $tone ?? 0 }}" aria-hidden="true" data-face="{{ $person->id }}">
    @if ($person->avatar ?? null)
        <img src="{{ route('app.avatar', ['member' => $person->id, 'v' => substr(md5($person->avatar), 0, 8)]) }}" alt="">
    @else
        {{ \App\Support\Format::initials($person->name) }}
    @endif
</i>
