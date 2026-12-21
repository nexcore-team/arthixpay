<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends DashboardController
{
    public function index(): View
    {
        return view('app.profile', ['roles' => User::ROLES]);
    }

    /** Everyone can change their own name. Only the owner and admins can change the business name and description. */
    public function update(Request $request): RedirectResponse
    {
        $mayRename = $request->user()->mayManage('business');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'business_name' => $mayRename ? ['required', 'string', 'max:100'] : ['exclude'],
            'description' => $mayRename ? ['nullable', 'string', 'max:150'] : ['exclude'],
        ], [
            'name.required' => 'Enter your full name.',
            'business_name.required' => 'Enter your business name.',
            'description.max' => 'Use 150 characters or fewer.',
        ]);

        $request->user()->update(['name' => $data['name']]);

        if ($mayRename) {
            $this->business($request)->update([
                'name' => $data['business_name'],
                'description' => $data['description'] ?? null,
            ]);
        }

        return redirect()->route('app.profile')->with('status', 'Your profile is saved.');
    }

    /** Photos are kept in private storage. Only people in the same business can open them. */
    public function avatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', File::types(['jpg', 'jpeg', 'png', 'webp'])->max('2mb'), 'dimensions:min_width=64,min_height=64,max_width=6000,max_height=6000'],
        ], [
            'avatar.dimensions' => 'The photo must be at least 64 pixels wide and high.',
            'avatar.*' => 'Choose a JPG, PNG or WebP photo, up to 2 MB.',
        ]);

        $old = $request->user()->avatar;
        $request->user()->forceFill(['avatar' => $request->file('avatar')->store('avatars', 'local')])->save();
        $this->deleteFile($old);

        return redirect()->route('app.profile')->with('status', 'Your photo is saved.');
    }

    public function removeAvatar(Request $request): RedirectResponse
    {
        $old = $request->user()->avatar;
        $request->user()->forceFill(['avatar' => null])->save();
        $this->deleteFile($old);

        return redirect()->route('app.profile')->with('status', 'Your photo is removed.');
    }

    public function showAvatar(Request $request, int $member): StreamedResponse
    {
        $path = $this->business($request)->members()->findOrFail($member)->avatar;
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    private function deleteFile(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }

    /** Other browsers are signed out by the "auth.session" middleware. */
    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'max:72', 'different:current_password', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.required' => 'Enter your current password.',
            'current_password.current_password' => 'This is not your current password.',
            'password.required' => 'Enter a new password.',
            'password.different' => 'Choose a password that is not the same as the current one.',
        ]);

        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        return redirect()->route('app.profile')->with('status', 'Your password is changed. Other browsers are signed out.');
    }
}
