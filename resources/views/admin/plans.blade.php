@extends('layouts.admin')

@section('title', 'Plans & pricing')
@section('lead', 'Change ARTHIXPAY plans at any time. Saving updates the pricing page and every client dashboard right away.')

@section('content')
<form method="post" action="{{ route('admin.plans.save') }}" class="adm-plans">
    @csrf
    @foreach ($plans as $p)
        @php $id = $p['id']; $f = "plans[{$id}]"; @endphp
        <section class="app-panel" aria-labelledby="plan-{{ $id }}">
            <header>
                <h2 id="plan-{{ $id }}">{{ $p['name'] }}</h2>
                <span>{{ $counts[$id] ?? 0 }} {{ \Illuminate\Support\Str::plural('client', $counts[$id] ?? 0) }} on this plan · id <code>{{ $id }}</code></span>
            </header>
            <div class="adm-grid">
                <label>Plan name<input name="{{ $f }}[name]" value="{{ old("plans.$id.name", $p['name']) }}" maxlength="40" required></label>
                <label>Monthly price (Rs)<input name="{{ $f }}[monthly]" type="number" min="0" step="1" value="{{ old("plans.$id.monthly", $p['monthly']) }}" required>
                    <small>Charged to the wallet when a plan change is approved. 0 = no monthly fee.</small></label>
                <label>Monthly limit (Rs)<input name="{{ $f }}[limit]" type="number" min="0" step="1" value="{{ old("plans.$id.limit", $p['limit']) }}" placeholder="No limit">
                    <small>Leave empty for no limit.</small></label>
                <label>Fee per successful payment (%)<input name="{{ $f }}[fee_percent]" type="number" min="0" max="10" step="0.01" value="{{ old("plans.$id.fee_percent", $p['fee_percent'] ?? 0) }}" required>
                    <small>Taken from the wallet on each live payment. 0 = no fee.</small></label>
                <div class="adm-preview is-wide" aria-live="polite">
                    <span>Customers see</span>
                    <b>{{ $p['price'] }}</b> <small>{{ $p['unit'] }}</small>
                    <em>Written from the numbers here, so it always matches what is charged.</em>
                </div>
                <label class="is-wide">Features <small>(one per line)</small><textarea name="{{ $f }}[features]" rows="3" maxlength="1000">{{ old("plans.$id.features", implode("\n", $p['features'] ?? [])) }}</textarea></label>
                <label class="adm-check is-wide"><input type="hidden" name="{{ $f }}[featured]" value="0"><input type="checkbox" name="{{ $f }}[featured]" value="1" @checked(old("plans.$id.featured", $p['featured'] ?? false))> Highlight this plan on the pricing page</label>
            </div>
        </section>
    @endforeach
    <div class="adm-savebar">
        <small class="adm-hint">Clients already on a plan keep it. New prices apply from the next charge. To move one client, open them under Clients.</small>
        <button class="app-button is-main" type="submit">Save plans</button>
    </div>
</form>
@endsection
