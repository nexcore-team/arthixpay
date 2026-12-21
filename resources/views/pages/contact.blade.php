@extends('layouts.app')

@section('title', 'Contact | ARTHIXPAY')
@section('description', 'Sign up, ask about pricing or get help with a ARTHIXPAY integration.')

@section('content')
<section class="wrap contact-grid">
    <div>
        <h1>Tell us how you get paid.</h1>
        <p class="lead">A few lines are enough. It helps to include:</p>
        <ul class="dash-list">
            <li>what your business sells or collects</li>
            <li>the website, app or system you use</li>
            <li>the payment channels your customers want</li>
        </ul>
        @if (config('arthixpay.contact.email') || config('arthixpay.contact.phone') || config('arthixpay.contact.whatsapp'))
            <dl class="contact-details">
                @if (config('arthixpay.contact.email'))
                    <dt>Email</dt>
                    <dd><a href="mailto:{{ config('arthixpay.contact.email') }}">{{ config('arthixpay.contact.email') }}</a></dd>
                @endif
                @if (config('arthixpay.contact.phone'))
                    <dt>Phone</dt>
                    <dd><a href="tel:{{ config('arthixpay.contact.phone') }}">{{ config('arthixpay.contact.phone') }}</a></dd>
                @endif
                @if (config('arthixpay.contact.whatsapp'))
                    <dt>WhatsApp</dt>
                    <dd><a href="https://wa.me/{{ config('arthixpay.contact.whatsapp') }}">+{{ config('arthixpay.contact.whatsapp') }}</a></dd>
                @endif
            </dl>
        @endif
    </div>

    <div class="card form-card">
        @if (session('sent'))
            <div class="sent" role="status">
                <span class="icon-tile"><x-icon name="check" /></span>
                <h2>Message sent.</h2>
                <p>Thank you. We have your message and will reply to the email address you gave us.</p>
                <a class="button button-outline" href="{{ route('home') }}">Back to the homepage</a>
            </div>
        @else
            <form method="post" action="{{ route('contact.store') }}" data-contact>
                @csrf
                @if ($errors->any())
                    <p class="form-alert" role="alert">Your message was not sent. Check the fields marked below.</p>
                @endif

                <div class="field">
                    <label for="topic">What is it about?</label>
                    <select id="topic" name="topic" required>
                        @foreach ($topics as $value => $label)
                            <option value="{{ $value }}" @selected(old('topic', request('topic')) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('topic') <p class="field-error" id="topic-error">{{ $message }}</p> @enderror
                </div>

                <div class="field-row">
                    <div class="field">
                        <label for="name">Your name</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="100" autocomplete="name" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                        @error('name') <p class="field-error" id="name-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="field">
                        <label for="business">Business <span>optional</span></label>
                        <input id="business" name="business" type="text" value="{{ old('business') }}" maxlength="150" autocomplete="organization">
                        @error('business') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="150" autocomplete="email" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        @error('email') <p class="field-error" id="email-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="field">
                        <label for="phone">Phone <span>optional</span></label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="30" autocomplete="tel" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                        @error('phone') <p class="field-error" id="phone-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="field">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" rows="6" minlength="10" maxlength="3000" required @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>
                    @error('message') <p class="field-error" id="message-error">{{ $message }}</p> @enderror
                </div>

                <div class="trap" aria-hidden="true">
                    <label for="website">Leave this empty</label>
                    <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>

                <button class="button button-primary" type="submit">Send message</button>
                <p class="fine-print">Do not send passwords, PINs or API keys. Read how we use your details in the <a href="{{ route('privacy') }}">privacy notice</a>.</p>
            </form>
        @endif
    </div>
</section>
@endsection
