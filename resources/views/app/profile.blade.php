@extends('layouts.dashboard')

@section('title', 'Profile Settings')
@section('lead', 'Your photo, your business and your password.')

@section('content')
@php $mayRename = $me->mayManage('business'); @endphp
<div class="app-profile">
    <section class="profile-card" aria-labelledby="profile-name">
        @include('app.partials.rosette')
        @include('app.partials.face', ['person' => $me])
        <div class="profile-photo">
            <form method="post" action="{{ route('app.profile.avatar') }}" enctype="multipart/form-data">
                @csrf
                <label><x-icon name="camera" />{{ ($me->avatar ?? null) ? 'Change photo' : 'Add photo' }}<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-photo></label>
            </form>
            <form method="post" action="{{ route('app.profile.avatar.remove') }}" data-photo-remove @if (! ($me->avatar ?? null)) hidden @endif>
                @csrf
                @method('DELETE')
                <button type="submit">Remove</button>
            </form>
        </div>
        <small class="profile-photo-note" data-photo-note @if ($errors->has('avatar')) role="alert" @endif>{{ $errors->has('avatar') ? $errors->first('avatar') : 'JPG, PNG or WebP, up to 10 MB' }}</small>
        <h2 id="profile-name">{{ $me->name }}</h2>
        <p>{{ $me->email }}</p>
        <dl>
            <div><dt>Role</dt><dd>{{ $roles[$me->role]['name'] }}</dd></div>
            <div><dt>Business</dt><dd>{{ $business->name }}</dd></div>
            <div><dt>Profile number</dt><dd>{{ $business->code }}</dd></div>
        </dl>
        <p class="profile-about" data-about @if (! $business->description) hidden @endif>{{ $business->description }}</p>
    </section>

    <div>
        <section class="app-panel" aria-labelledby="details-form-title">
            <header><h2 id="details-form-title">Your details</h2></header>
            <form class="app-form" method="post" action="{{ route('app.profile.update') }}">
                @csrf
                @method('PUT')
                <div class="app-two">
                    @include('app.partials.input', ['id' => 'profile-your-name', 'name' => 'name', 'label' => 'Your full name', 'value' => old('name', $me->name), 'attrs' => 'maxlength="100" autocomplete="name" required'])
                    @include('app.partials.input', ['id' => 'profile-business', 'name' => 'business_name', 'label' => 'Business name', 'value' => old('business_name', $business->name), 'hint' => $mayRename ? 'Shown in the dashboard and in team invitations.' : 'Only the owner or an admin can change this.', 'attrs' => 'maxlength="100" autocomplete="organization"'.($mayRename ? ' required' : ' disabled')])
                </div>
                <div class="app-field">
                    <label for="profile-description">Business description</label>
                    <textarea id="profile-description" name="description" rows="3" maxlength="150" placeholder="What you sell and who you sell to" aria-describedby="profile-description-note" data-count @if ($errors->has('description')) aria-invalid="true" @endif @if (! $mayRename) disabled @endif>{{ old('description', $business->description) }}</textarea>
                    <p id="profile-description-note">{{ $errors->has('description') ? $errors->first('description') : 'One or two sentences, up to 150 characters.' }}</p>
                </div>
                <div class="app-field">
                    <label for="profile-email">Email</label>
                    <input id="profile-email" type="email" value="{{ $me->email }}" disabled aria-describedby="profile-email-note">
                    <p id="profile-email-note">You sign in with this address. <a href="{{ route('contact') }}">Write to us</a> to change it.</p>
                </div>
                <button class="app-button is-main" type="submit">Save changes</button>
            </form>
        </section>

        <section class="app-panel" aria-labelledby="password-form-title">
            <header><h2 id="password-form-title">Password</h2></header>
            <form class="app-form" method="post" action="{{ route('app.profile.password') }}">
                @csrf
                @method('PUT')
                <div class="app-two">
                    @include('app.partials.input', ['id' => 'profile-current-password', 'name' => 'current_password', 'label' => 'Current password', 'type' => 'password', 'value' => '', 'hint' => 'No password, or forgot it? Sign out and choose “Forgot password?”.', 'attrs' => 'autocomplete="current-password" required'])
                    @include('app.partials.input', ['id' => 'profile-new-password', 'name' => 'password', 'label' => 'New password', 'type' => 'password', 'value' => '', 'hint' => 'At least 8 characters, with a letter and a number.', 'attrs' => 'minlength="8" maxlength="72" autocomplete="new-password" required'])
                </div>
                <button class="app-button is-main" type="submit">Change password</button>
            </form>
        </section>
    </div>
</div>

{{-- Opens after a photo is chosen. The part inside the circle is cut out in the browser and sent, see public/js/app.js. --}}
<dialog class="app-dialog app-crop" data-crop aria-labelledby="crop-title">
    <button class="app-close" type="button" data-close aria-label="Close"><x-icon name="plus" /></button>
    <h2 id="crop-title">Position your photo</h2>
    <p id="crop-help">Drag the photo to move it. Use the slider to zoom.</p>
    <div class="crop-stage" data-crop-stage tabindex="0" role="group" aria-label="Photo position. Use the arrow keys to move it." aria-describedby="crop-help">
        <img data-crop-image alt="" draggable="false">
        <i aria-hidden="true"></i>
    </div>
    <label class="crop-zoom"><x-icon name="search" /><span class="sr">Zoom</span><input type="range" min="1" max="4" step="0.01" value="1" data-crop-zoom><output data-crop-percent>100%</output></label>
    <div class="app-actions">
        <button class="app-button" type="button" data-crop-reset>Center</button>
        <button class="app-button is-main" type="button" data-crop-save>Save photo</button>
    </div>
</dialog>
@endsection
