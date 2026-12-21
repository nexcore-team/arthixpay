New message from the ARTHIXPAY website

Topic: {!! config('arthixpay.contact.topics.'.$contact->topic) !!}
Name: {!! $contact->name !!}
Business: {!! $contact->business ?: 'Not given' !!}
Email: {!! $contact->email !!}
Phone: {!! $contact->phone ?: 'Not given' !!}

{!! $contact->message !!}

Reply to this email to answer the sender.
