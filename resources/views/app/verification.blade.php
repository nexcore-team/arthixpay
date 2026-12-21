@extends('layouts.dashboard')

@section('title', 'Business Verification')
@section('lead', 'We check each business before it takes live payments.')

@section('content')
@php
    $may = $me->mayManage('verification');
    $state = $business->verification;
    $step = ['none' => 0, 'rejected' => 0, 'review' => 1, 'approved' => 3][$state];
    $saved = $business->documents ?? [];
@endphp
<ol class="app-steps">
    @foreach ([['Send your details', 'Business information and three documents'], ['We check them', 'We may ask you questions'], ['Go live', 'Create live keys and take real payments']] as $i => $part)
        <li class="{{ $i < $step ? 'is-done' : ($i === $step ? 'is-now' : '') }}"><i aria-hidden="true">@if ($i < $step)<x-icon name="check" />@else{{ $i + 1 }}@endif</i><span><b>{{ $part[0] }}</b>{{ $part[1] }}</span></li>
    @endforeach
</ol>

@if ($state !== 'review' && $may)
    <section class="app-ask app-setup-cta">
        @include('app.partials.rosette')
        <div>
            <h2>{{ $state === 'approved' ? 'Have your business details changed?' : 'Verify your business to go live' }}</h2>
            <p>{{ $state === 'approved' ? 'Send the new ones in four short steps.' : 'Four short steps. Have your three documents ready.' }}</p>
        </div>
        <a class="app-button is-light" href="#verification-setup" data-setup><x-icon name="shield" />Set up Business Verification</a>
    </section>
@endif

@if ($state === 'rejected')
    <p class="app-flash is-bad" role="alert"><x-icon name="alert" />{{ $business->verification_note ?? 'We could not confirm your details. Check them and send them again.' }}</p>
@endif

@if ($state === 'approved' || $state === 'review')
    <div class="app-verified">
        <section class="app-certificate" aria-labelledby="certificate-title">
            @include('app.partials.rosette')
            <img src="{{ asset('img/logo.svg') }}" width="44" height="44" alt="">
            <p>{{ $state === 'approved' ? 'Verified business' : 'Check in progress' }}</p>
            <h2 id="certificate-title">{{ $business->legal_name }}</h2>
            <span>{{ $business->code }}</span>
            <small>{{ $state === 'approved' ? 'Can take live payments' : 'Sent '.\App\Support\Format::date($business->submitted_at) }}</small>
        </section>
        <section class="app-panel" aria-labelledby="details-title">
            <header><h2 id="details-title">Your details</h2></header>
            <dl class="app-details">
                <div><dt>Type of business</dt><dd>{{ $business->business_type }}</dd></div>
                <div><dt>Registration number</dt><dd>{{ $business->registration_number }}</dd></div>
                <div><dt>PAN/VAT</dt><dd>•••••{{ substr((string) $business->pan_number, -4) }}</dd></div>
                <div><dt>Address</dt><dd>{{ $business->address }}</dd></div>
                <div><dt>Phone</dt><dd>{{ $business->phone }}</dd></div>
                <div><dt>Sent</dt><dd>{{ \App\Support\Format::date($business->submitted_at) }}</dd></div>
            </dl>
        </section>
    </div>
@endif

@if ($state !== 'review' && $may)
    <details class="app-panel app-apply" id="verification-setup" @if ($state !== 'approved' || $errors->any()) open @endif>
        <summary>
            <i aria-hidden="true"><x-icon name="shield" /></i>
            <span><h2>Set up business verification</h2><small>{{ $state === 'approved' ? 'You are verified. Open this to send new details.' : 'It takes about 5 minutes. Have your three documents ready.' }}</small></span>
            <x-icon name="plus" />
        </summary>
        @if ($state === 'approved')
            <p class="app-flash is-note"><x-icon name="alert" />We check new details again. You cannot create new live keys until the check is done.</p>
        @endif
        {{-- One form. With JavaScript it is shown in four steps, see public/js/app.js. --}}
        <form class="app-form app-wizard" method="post" action="{{ route('app.verification.store') }}" enctype="multipart/form-data" data-wizard>
            @csrf
            <ol class="wizard-steps" data-wizard-steps hidden>
                @foreach (['Business', 'Contact', 'Documents', 'Check and send'] as $i => $name)
                    <li><i aria-hidden="true">{{ $i + 1 }}</i>{{ $name }}</li>
                @endforeach
            </ol>
            <fieldset data-step>
                <legend>About your business</legend>
                <p>Write these as they are on your registration certificate.</p>
                <div class="app-two">
                    @include('app.partials.input', ['id' => 'legal-name', 'name' => 'legal_name', 'label' => 'Registered name', 'value' => old('legal_name', $business->legal_name), 'attrs' => 'maxlength="150" required'])
                    <div class="app-field">
                        <label for="business-type">Type of business</label>
                        <select id="business-type" name="business_type" required>
                            @foreach ($types as $option)
                                <option @selected(old('business_type', $business->business_type) === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        <p></p>
                    </div>
                    @include('app.partials.input', ['id' => 'registration-number', 'name' => 'registration_number', 'label' => 'Registration number', 'value' => old('registration_number', $business->registration_number), 'attrs' => 'maxlength="50" required'])
                    @include('app.partials.input', ['id' => 'pan-number', 'name' => 'pan_number', 'label' => 'PAN/VAT', 'value' => old('pan_number', $business->pan_number), 'attrs' => 'inputmode="numeric" pattern="[0-9]{9}" title="Enter all 9 digits" maxlength="9" required'])
                </div>
            </fieldset>
            <fieldset data-step>
                <legend>How to reach you</legend>
                <p>We use this if we have a question about your documents.</p>
                <div class="app-two">
                    @include('app.partials.input', ['id' => 'business-address', 'name' => 'address', 'label' => 'Address', 'value' => old('address', $business->address), 'attrs' => 'maxlength="255" autocomplete="street-address" required'])
                    @include('app.partials.input', ['id' => 'business-phone', 'name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'value' => old('phone', $business->phone), 'attrs' => 'maxlength="20" pattern="[0-9+ \-]{7,20}" title="A phone number" autocomplete="tel" required'])
                </div>
            </fieldset>
            <fieldset data-step>
                <legend>Documents</legend>
                <p>PDF, JPG or PNG, up to 5 MB each. Only our team can open them.</p>
                <div class="app-files">
                    @foreach ($documents as $key => $document)
                        <label class="app-file" data-file>
                            <x-icon name="file" />
                            <span><b>{{ $document }}</b><small data-file-name>{{ $errors->has($key) ? $errors->first($key) : (isset($saved[$key]) ? 'Saved. Choose a file to replace it.' : 'No file chosen') }}</small></span>
                            <em>Choose file</em>
                            <input type="file" name="{{ $key }}" accept=".pdf,.jpg,.jpeg,.png" @if (! isset($saved[$key])) required @endif @if ($errors->has($key)) aria-invalid="true" @endif>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <fieldset data-step data-wizard-check hidden>
                <legend>Check and send</legend>
                <p>Go back if something is not right.</p>
                <dl class="app-details" data-wizard-summary></dl>
            </fieldset>
            <div class="wizard-actions">
                <button class="app-button" type="button" data-wizard-back hidden>Back</button>
                <button class="app-button is-main" type="button" data-wizard-next hidden>Next</button>
                <button class="app-button is-main" type="submit">Send for checking</button>
            </div>
        </form>
    </details>
@elseif ($state !== 'review' && $state !== 'approved')
    <div class="app-panel app-empty"><x-icon name="shield" /><h3>Not verified yet</h3><p>Ask the owner or an admin of this account to send the details.</p></div>
@endif
@endsection
