<?php

namespace App\Http\Controllers\Dashboard;

use App\Mail\TeamInvite;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class TeamController extends DashboardController
{
    private const MAX_PEOPLE = 25;

    public function index(Request $request): View
    {
        $business = $this->business($request);

        return view('app.team', [
            'members' => $business->members()->orderBy('id')->get(),
            'invitations' => $business->invitations()->where('expires_at', '>', now())->latest('id')->get(),
            'roles' => User::ROLES,
        ]);
    }

    public function invite(Request $request): RedirectResponse
    {
        $this->authorizeArea($request, 'team');
        $business = $this->business($request);
        $request->merge(['email' => Str::lower(trim((string) $request->string('email')))]);

        $data = $request->validate([
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->whereNotNull('business_id')],
            'role' => ['required', Rule::in(['admin', 'developer', 'viewer'])],
        ], [
            'email.required' => 'Enter an email address.',
            'email.email' => 'Enter a full email address, like name@example.com.',
            'email.unique' => 'This address cannot be invited. It may already belong to a business.',
        ]);

        if ($business->members()->count() + $business->invitations()->count() >= self::MAX_PEOPLE) {
            return back()->withErrors(['email' => 'Your team can have '.self::MAX_PEOPLE.' people.']);
        }

        $invitation = $business->invitations()->updateOrCreate(
            ['email' => $data['email']],
            ['role' => $data['role'], 'expires_at' => now()->addDays(7)],
        );

        try {
            Mail::to($data['email'])->send(new TeamInvite($business->name, $data['email'], User::ROLES[$data['role']]['name']));
        } catch (Throwable $exception) {
            report($exception);
            $invitation->delete();

            return back()->withInput()->withErrors(['email' => 'We could not send the invitation. Check the address and try again.']);
        }

        return redirect()->route('app.team')->with('status', 'The invitation is sent. It works for 7 days.');
    }

    public function role(Request $request, int $member): RedirectResponse
    {
        $this->authorizeArea($request, 'team');
        $person = $this->changeable($request, $member);
        $data = $request->validate(['role' => ['required', Rule::in(['admin', 'developer', 'viewer'])]]);
        $person->forceFill($data)->save();

        return redirect()->route('app.team')->with('status', $person->name.' is now '.Str::lower(User::ROLES[$data['role']]['name']).'.');
    }

    public function remove(Request $request, int $member): RedirectResponse
    {
        $this->authorizeArea($request, 'team');
        $person = $this->changeable($request, $member);
        $person->forceFill(['business_id' => null, 'role' => 'owner'])->save();

        return redirect()->route('app.team')->with('status', $person->name.' can no longer open this account.');
    }

    public function cancel(Request $request, int $invitation): RedirectResponse
    {
        $this->authorizeArea($request, 'team');
        $this->business($request)->invitations()->findOrFail($invitation)->delete();

        return redirect()->route('app.team')->with('status', 'The invitation is cancelled.');
    }

    /** Nobody can change the owner or themselves. */
    private function changeable(Request $request, int $member): User
    {
        $person = $this->business($request)->members()->findOrFail($member);
        abort_if($person->role === 'owner' || $person->is($request->user()), 403);

        return $person;
    }
}
