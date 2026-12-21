@extends('layouts.admin')

@section('title', 'Users')
@section('lead', 'Every person who has a ARTHIXPAY login.')

@section('content')
<section class="app-panel" aria-label="Users">
    <form class="app-filters" method="get" action="{{ route('admin.users') }}" role="search">
        <label class="app-search"><x-icon name="search" /><input type="search" name="q" value="{{ $q }}" placeholder="Name or email" aria-label="Search users" maxlength="100"></label>
        <button class="app-button" type="submit">Search</button>
    </form>
    @if ($users->count() > 0)
        <table class="app-table">
            <thead><tr><th>Name</th><th class="m-hide">Business</th><th class="m-hide">Role</th><th class="m-hide">Email confirmed</th><th class="m-hide">Sign-in</th><th>Joined</th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td>{{ $u->name }}<small>{{ $u->email }}</small></td>
                    <td class="m-hide">@if ($u->business)<a class="adm-name" href="{{ route('admin.client', $u->business) }}">{{ $u->business->name }}</a>@else — @endif</td>
                    <td class="m-hide">{{ ucfirst($u->role ?? '—') }}</td>
                    <td class="m-hide">@if ($u->email_verified_at)<span class="app-state is-paid">Yes</span>@else<span class="app-state is-pending">No</span>@endif</td>
                    <td class="m-hide">{{ $u->google_id ? 'Google' : 'Password' }}</td>
                    <td>{{ \App\Support\Format::date($u->created_at, 'j M Y') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @include('app.partials.pager', ['list' => $users])
    @else
        <div class="app-empty"><x-icon name="users" /><h3>No users match</h3><p>Try a shorter search.</p></div>
    @endif
</section>
@endsection
