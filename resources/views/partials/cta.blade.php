<section class="cta-section">
    <div class="wrap">
    <div class="cta">
        <h2>Bring your payments into one place.</h2>
        <div>
            <p>Create your account, then tell us what you are building and how your customers pay.</p>
            <a class="button button-dark" href="{{ auth()->check() ? route('dashboard') : route('register') }}">{{ auth()->check() ? 'Open Dashboard' : 'Create Free Account' }}</a>
            @if (config('arthixpay.contact.whatsapp'))
                <p class="cta-note">Questions? <a href="https://wa.me/{{ config('arthixpay.contact.whatsapp') }}">Message us on WhatsApp</a></p>
            @endif
        </div>
    </div>
    </div>
</section>
