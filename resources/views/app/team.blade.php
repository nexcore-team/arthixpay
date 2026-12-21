@extends('layouts.dashboard')

@section('title', 'Team Management')
@section('lead', 'Give people access without sharing your password.')

@section('content')
@php $may = $me->mayManage('team'); @endphp
<section class="app-panel" aria-labelledby="team-title">
    <header>
        <h2 id="team-title">People</h2>
        @if ($may)
            <button class="app-button is-main" type="button" data-open="invite-dialog"><x-icon name="plus" />Invite someone</button>
        @endif
    </header>
    <ul class="app-people">
        @foreach ($members as $i => $person)
            <li>
                @include('app.partials.face', ['person' => $person, 'tone' => $i % 4])
                <div><b>{{ $person->name }}@if ($person->id === $me->id) <span>You</span>@endif</b><small>{{ $person->email }}</small></div>
                @if ($may && $person->role !== 'owner' && $person->id !== $me->id)
                    <form method="post" action="{{ route('app.team.role', $person->id) }}">
                        @csrf
                        @method('PUT')
                        <select name="role" data-auto aria-label="Role of {{ $person->name }}">
                            @foreach ($roles as $value => $role)
                                @if ($value !== 'owner')
                                    <option value="{{ $value }}" @selected($person->role === $value)>{{ $role['name'] }}</option>
                                @endif
                            @endforeach
                        </select>
                    </form>
                    <form method="post" action="{{ route('app.team.remove', $person->id) }}" data-confirm="Remove {{ $person->name }}? They lose access to this account at once." data-confirm-button="Remove">
                        @csrf
                        @method('DELETE')
                        <button class="app-icon-button" type="submit" aria-label="Remove {{ $person->name }}"><x-icon name="trash" /></button>
                    </form>
                @else
                    <span class="app-role">{{ $roles[$person->role]['name'] }}</span>
                @endif
            </li>
        @endforeach
        @foreach ($invitations as $invitation)
            <li>
                <i class="app-face is-waiting" aria-hidden="true"><x-icon name="mail" /></i>
                <div><b>{{ $invitation->email }}</b><small>Invited. The link works until {{ \App\Support\Format::date($invitation->expires_at, 'j M') }}.</small></div>
                <span class="app-role">{{ $roles[$invitation->role]['name'] }}</span>
                @if ($may)
                    <form method="post" action="{{ route('app.team.cancel', $invitation->id) }}" data-confirm="Cancel the invitation for {{ $invitation->email }}?" data-confirm-button="Cancel invitation">
                        @csrf
                        @method('DELETE')
                        <button class="app-icon-button" type="submit" aria-label="Cancel invitation for {{ $invitation->email }}"><x-icon name="trash" /></button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
</section>

<section class="app-panel" aria-labelledby="roles-title">
    <header><h2 id="roles-title">What each role can change</h2></header>
    <div class="app-scroll" tabindex="0" role="region" aria-labelledby="roles-title">
        <table class="app-table app-matrix">
            <thead><tr><th>Role</th><th>See payments</th><th>API credentials</th><th>Gateways</th><th>Plan</th><th>Team</th><th>Verification</th></tr></thead>
            <tbody>
                @foreach ($roles as $value => $role)
                    <tr>
                        <td><b>{{ $role['name'] }}</b><small>{{ $role['text'] }}</small></td>
                        <td><x-icon name="check" /><span class="sr">Yes</span></td>
                        @foreach (['keys', 'gateways', 'subscription', 'team', 'verification'] as $area)
                            <td>@if (in_array('*', $role['areas'], true) || in_array($area, $role['areas'], true))<x-icon name="check" /><span class="sr">Yes</span>@else<span class="is-no"><span class="sr">No</span></span>@endif</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

@if ($may)
    <dialog class="app-dialog" id="invite-dialog" aria-labelledby="invite-title">
        <button class="app-close" type="button" data-close aria-label="Close"><x-icon name="plus" /></button>
        <h2 id="invite-title">Invite someone</h2>
        <form class="app-form" method="post" action="{{ route('app.team.invite') }}">
            @csrf
            @include('app.partials.input', ['id' => 'invite-email', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => old('email'), 'attrs' => 'maxlength="150" autocomplete="off" required'])
            <fieldset class="app-choice">
                <legend>Role</legend>
                @foreach ($roles as $value => $role)
                    @if ($value !== 'owner')
                        <label><input type="radio" name="role" value="{{ $value }}" @if ($value === 'viewer') checked @endif><span><b>{{ $role['name'] }}</b>{{ $role['text'] }}</span></label>
                    @endif
                @endforeach
            </fieldset>
            <button class="app-button is-main" type="submit">Send invitation</button>
        </form>
    </dialog>
@endif
@endsection
