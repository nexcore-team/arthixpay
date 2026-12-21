{{-- One labelled input. Needs: id, name, label. Optional: type, value, hint, attrs (extra HTML written by us), active (false hides server errors). --}}
@php $failed = ($active ?? true) && $errors->has($name); @endphp
<div class="app-field">
    <label for="{{ $id }}">{{ $label }}</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type ?? 'text' }}" @if (($type ?? 'text') !== 'file') value="{{ $value ?? '' }}" @endif {!! $attrs ?? '' !!} @if ($failed) aria-invalid="true" @endif aria-describedby="{{ $id }}-note">
    <p id="{{ $id }}-note">{{ $failed ? $errors->first($name) : ($hint ?? '') }}</p>
</div>
