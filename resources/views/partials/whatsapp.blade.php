{{-- Floating help button. It opens a WhatsApp chat with the number in ARTHIXPAY_WHATSAPP. Leave that empty to hide the button.
     Save WhatsApp's official logo as public/img/whatsapp.svg to show it instead of the chat icon. --}}
@if (config('arthixpay.contact.whatsapp'))
    <a class="help-chat" href="https://wa.me/{{ config('arthixpay.contact.whatsapp') }}?text={{ rawurlencode('Hello ARTHIXPAY, I need help.') }}" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp (opens WhatsApp)">
        <span class="help-label">Chat on WhatsApp</span>
        <i>
            @if (is_file(public_path('img/whatsapp.svg')))
                <img src="{{ asset('img/whatsapp.svg') }}" width="30" height="30" alt="">
            @else
                <x-icon name="chat" />
            @endif
        </i>
    </a>
@endif
