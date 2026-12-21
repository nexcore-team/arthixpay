{{-- Fine-line pattern like the ones on banknotes and certificates. --}}
<svg class="rosette" viewBox="-100 -100 200 200" fill="none" stroke="currentColor" stroke-width=".5" aria-hidden="true">
    @foreach (range(0, 35) as $turn)
        <ellipse rx="98" ry="46" transform="rotate({{ $turn * 5 }})"/>
    @endforeach
    @foreach (range(0, 17) as $turn)
        <ellipse rx="44" ry="17" transform="rotate({{ $turn * 10 }})"/>
    @endforeach
</svg>
