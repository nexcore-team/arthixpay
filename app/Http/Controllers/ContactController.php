<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactController extends Controller
{
    public function store(ContactRequest $request): RedirectResponse
    {
        // "website" is a hidden field. People leave it empty, bots usually fill it.
        if ($request->filled('website')) {
            return $this->sent();
        }

        $message = ContactMessage::create($request->validated());

        if ($inbox = config('arthixpay.contact.inbox')) {
            try {
                Mail::to($inbox)->send(new ContactMessageReceived($message));
            } catch (Throwable $exception) {
                // The message is already saved, so a mail problem must not fail the request.
                report($exception);
            }
        }

        return $this->sent();
    }

    private function sent(): RedirectResponse
    {
        return redirect()->route('contact')->with('sent', true);
    }
}
