<footer class="site-footer">
    <div class="wrap">
        <div class="footer-grid">
            <div class="footer-brand">
                @include('partials.logo')
                <p>Payment infrastructure and API integration for businesses in Nepal.</p>
            </div>
            <div>
                <h2>Product</h2>
                <ul>
                    <li><a href="{{ route('home') }}#product">What it does</a></li>
                    <li><a href="{{ route('home') }}#how-it-works">How it works</a></li>
                    <li><a href="{{ route('demo') }}">Live demo</a></li>
                    <li><a href="{{ route('home') }}#channels">Payment channels</a></li>
                    <li><a href="{{ route('home') }}#pricing">Pricing</a></li>
                </ul>
            </div>
            <div>
                <h2>Solutions</h2>
                <ul>
                    <li><a href="{{ route('home') }}#online-stores">Online stores</a></li>
                    <li><a href="{{ route('home') }}#schools-and-colleges">Schools and colleges</a></li>
                    <li><a href="{{ route('home') }}#travel-and-trekking">Travel and trekking</a></li>
                    <li><a href="{{ route('home') }}#apps-and-subscriptions">Apps and subscriptions</a></li>
                </ul>
            </div>
            <div>
                <h2>Developers</h2>
                <ul>
                    <li><a href="{{ route('docs') }}">API documentation</a></li>
                    <li><a href="{{ route('docs') }}#create-payment">Create a payment</a></li>
                    <li><a href="{{ route('docs') }}#webhooks">Webhooks</a></li>
                    <li><a href="{{ route('docs') }}#errors">Errors</a></li>
                </ul>
            </div>
            <div>
                <h2>Support</h2>
                <ul>
                    <li><a href="{{ route('contact') }}">Contact us</a></li>
                    <li><a href="{{ route('home') }}#questions">Questions</a></li>
                    @if (config('arthixpay.contact.email'))
                        <li><a href="mailto:{{ config('arthixpay.contact.email') }}">{{ config('arthixpay.contact.email') }}</a></li>
                    @endif
                    @if (config('arthixpay.contact.whatsapp'))
                        <li><a href="https://wa.me/{{ config('arthixpay.contact.whatsapp') }}">WhatsApp</a></li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="footer-legal">
            <p>© {{ date('Y') }} ARTHIXPAY. We are an independent software service with no affiliation to Fonepay or any bank. All wallet and bank names and logos belong to their owners.</p>
            <ul>
                <li><a href="{{ route('terms') }}">Terms</a></li>
                <li><a href="{{ route('privacy') }}">Privacy</a></li>
                <li><a href="{{ route('refunds') }}">Refunds</a></li>
                <li><a href="{{ route('acceptable-use') }}">Acceptable use</a></li>
                <li><a href="{{ route('security') }}">Security</a></li>
            </ul>
        </div>
    </div>
</footer>
