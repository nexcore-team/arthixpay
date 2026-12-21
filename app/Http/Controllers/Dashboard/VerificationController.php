<?php

namespace App\Http\Controllers\Dashboard;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\View\View;

class VerificationController extends DashboardController
{
    public const TYPES = ['Sole proprietorship', 'Partnership', 'Private limited company', 'Public limited company', 'Non-profit organisation'];

    public const DOCUMENTS = [
        'registration' => 'Company or business registration certificate',
        'pan' => 'PAN/VAT certificate',
        'identity' => 'Citizenship or passport of the owner',
    ];

    public function index(Request $request): View
    {
        return view('app.verification', [
            'types' => self::TYPES,
            'documents' => self::DOCUMENTS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeArea($request, 'verification');
        $business = $this->business($request);
        abort_if($business->verification === 'review', 409);

        $saved = $business->documents ?? [];
        $rules = [
            'legal_name' => ['required', 'string', 'max:150'],
            'business_type' => ['required', Rule::in(self::TYPES)],
            'registration_number' => ['required', 'string', 'max:50'],
            'pan_number' => ['required', 'digits:9'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\- ]{7,20}$/'],
        ];
        $messages = ['required' => 'Fill in this field.', 'pan_number.digits' => 'A PAN/VAT number has 9 digits.', 'phone.regex' => 'Enter a phone number.'];

        foreach (array_keys(self::DOCUMENTS) as $key) {
            $rules[$key] = [isset($saved[$key]) ? 'nullable' : 'required', File::types(['pdf', 'jpg', 'jpeg', 'png'])->max('5mb')];
            $messages["{$key}.required"] = 'Choose a file.';
        }

        $data = $request->validate($rules, $messages);

        // Files go to private storage. They have no public address.
        foreach (array_keys(self::DOCUMENTS) as $key) {
            if ($request->hasFile($key)) {
                $old = $saved[$key] ?? null;
                $saved[$key] = $request->file($key)->store("verification/{$business->id}", 'local');

                if ($old !== null) {
                    Storage::disk('local')->delete($old);
                }
            }

            unset($data[$key]);
        }

        $business->update([
            ...$data,
            'documents' => $saved,
            'verification' => 'review',
            'verification_note' => null,
            'submitted_at' => now(),
        ]);

        return redirect()->route('app.verification')->with('status', 'Your details are sent. We will email you when the check is done.');
    }
}
