@if ($approved)
{!! $business !!} is verified. You can now create live API keys.
@else
We could not verify {!! $business !!} yet.

{!! $note !!}

Change your details and send them again.
@endif

{!! route('app.verification') !!}
