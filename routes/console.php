<?php

use App\Mail\VerificationResult;
use App\Models\Business;
use App\Models\ContactMessage;
use App\Models\LedgerEntry;
use App\Models\User;
use App\Support\Format;
use App\Support\SampleAccount;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

Artisan::command('contact:list {--limit=20}', function () {
    /** @var \Illuminate\Foundation\Console\ClosureCommand $this */
    $rows = ContactMessage::query()
        ->latest('id')
        ->limit((int) $this->option('limit'))
        ->get(['id', 'created_at', 'name', 'email', 'phone', 'topic', 'message'])
        ->map(fn (ContactMessage $message) => [
            $message->id,
            $message->created_at->format('Y-m-d H:i'),
            $message->name,
            $message->email,
            $message->phone,
            $message->topic,
            str($message->message)->squish()->limit(60),
        ]);

    $this->table(['ID', 'Received', 'Name', 'Email', 'Phone', 'Topic', 'Message'], $rows);
})->purpose('Show the latest messages sent from the contact page');

Artisan::command('business:verify {email : Email of someone in the business} {result : approved or rejected} {--note= : Reason, sent to the owner}', function () {
    /** @var \Illuminate\Foundation\Console\ClosureCommand $this */
    $business = User::query()->where('email', $this->argument('email'))->firstOrFail()->business;
    $result = $this->argument('result');

    if ($business === null || ! in_array($result, ['approved', 'rejected'], true)) {
        $this->error('Give the email of someone in a business, then "approved" or "rejected".');

        return 1;
    }

    $business->update(['verification' => $result, 'verification_note' => $this->option('note')]);

    if ($owner = $business->members()->where('role', 'owner')->first()) {
        Mail::to($owner)->send(new VerificationResult($business->name, $result === 'approved', $this->option('note')));
    }

    $this->info("{$business->name}: {$result}");
})->purpose('Approve or reject a business after checking its documents');

Artisan::command('business:plan {email} {plan : pay-as-you-go, starter, growth or scale}', function () {
    /** @var \Illuminate\Foundation\Console\ClosureCommand $this */
    $business = User::query()->where('email', $this->argument('email'))->firstOrFail()->business;
    $plan = \App\Support\Plans::find($this->argument('plan'));

    if ($business === null || $plan === null) {
        $this->error('The business or the plan was not found.');

        return 1;
    }

    $business->update(['plan' => $plan['id'], 'requested_plan' => null]);

    if ($plan['monthly'] > 0) {
        $business->post('plan', $plan['name'].' plan for '.now()->format('F Y'), -$plan['monthly'] * 100);
    }

    $this->info("{$business->name} is now on {$plan['name']}.");
})->purpose('Change the plan of a business and charge the first month to its wallet');

Artisan::command('wallet:add {email} {rupees} {description=Added to your wallet} {--status=completed : completed, pending or failed} {--method=bank : bank, fonepay, dynamic_qr, esewa or khalti}', function () {
    /** @var \Illuminate\Foundation\Console\ClosureCommand $this */
    $business = User::query()->where('email', $this->argument('email'))->firstOrFail()->business;
    $paisa = (int) round((float) $this->argument('rupees') * 100);
    $status = $this->option('status');

    if ($business === null || $paisa <= 0 || ! in_array($status, LedgerEntry::STATUSES, true) || ! isset(LedgerEntry::METHODS[$this->option('method')])) {
        $this->error('The business was not found, the amount is not more than 0, or the status or method is unknown.');

        return 1;
    }

    $entry = DB::transaction(function () use ($business, $paisa, $status) {
        // A result replaces the pending line for the same amount.
        if ($status !== 'pending') {
            $business->ledger()->where(['type' => 'top_up', 'status' => 'pending', 'amount' => $paisa])->oldest('id')->first()?->delete();
        }

        return $business->post('top_up', $this->argument('description'), $paisa, $status, $this->option('method'));
    });
    $this->info("{$business->name}: balance ".Format::rupees($entry->balance_after));
})->purpose('Add money to the wallet of a business after you receive it');

Artisan::command('dashboard:sample {email : An account that has signed in once and has no payments}', function () {
    /** @var \Illuminate\Foundation\Console\ClosureCommand $this */
    $user = User::query()->where('email', $this->argument('email'))->firstOrFail();
    $business = Business::forUser($user);

    if ($business->transactions()->exists() || $business->ledger()->exists()) {
        $this->error('This account already has records. Sample records are only added to an empty account.');

        return 1;
    }

    if (! $this->confirm("Fill \"{$business->name}\" with invented payments and team members?")) {
        return 1;
    }

    DB::transaction(function () use ($business) {
        $sample = new SampleAccount(now()->toDateTimeImmutable());
        $business->update($sample->business);

        foreach ($sample->transactions as $row) {
            // The reference must be unique across all accounts.
            $business->transactions()->create(['reference' => 'pay_'.Str::lower(Str::random(14))] + $row);
        }
        foreach ($sample->ledger as $row) {
            $business->ledger()->create($row);
        }
        foreach ($sample->keys as $row) {
            $business->apiKeys()->forceCreate($row + ['hash' => hash('sha256', Str::random(60))]);
        }
        foreach ($sample->gateways as $row) {
            $business->gateways()->updateOrCreate(['channel' => $row['channel']], $row + ['credentials' => array_map(fn (array $field) => $field['secret'] ? Str::random(20) : 'SAMPLE', Format::gatewayFields($row['channel']))]);
        }
        foreach ($sample->members as $row) {
            $business->members()->forceCreate(['email' => Str::lower(Str::random(6)).'.'.$row['email'], 'password' => Str::random(40), 'email_verified_at' => now()] + $row);
        }
        foreach ($sample->invitations as $row) {
            $business->invitations()->create($row);
        }
    });

    $this->info('Done. Sign in to see it.');
})->purpose('Fill one empty account with invented records, for presentations');


Artisan::command('fonepay:sweep', function () {
    /** @var \Illuminate\Console\Command $this */
    $businesses = Business::whereHas('gateways', function ($q) {
        $q->whereIn('channel', ['fonepay', 'dynamic_qr'])->where('enabled', true)->where('status', 'verified');
    })->get();

    $total = 0;
    foreach ($businesses as $business) {
        $pay = \App\Support\Fonepay\FonepayPayments::for($business);
        if (! $pay) {
            continue;
        }
        try {
            $paid = $pay->sweep();
            $total += count($paid);
        } catch (\Throwable $e) {
            $this->warn("Business {$business->id}: ".$e->getMessage());
        }
    }

    $this->info("Checked Fonepay payments. {$total} newly paid.");
})->purpose('Re-check pending Fonepay payments so paid orders still settle (run every 1-2 min by cron)');

Artisan::command('fonepay:warm', function () {
    /** @var \Illuminate\Console\Command $this */
    $businesses = Business::whereHas('gateways', function ($q) {
        $q->whereIn('channel', ['fonepay', 'dynamic_qr'])->where('enabled', true)->where('status', 'verified');
    })->whereNull('suspended_at')->get();

    $ok = 0;
    foreach ($businesses as $business) {
        try {
            \App\Support\Fonepay\FonepayPayments::for($business)?->warm();
            $ok++;
        } catch (\Throwable $e) {
            $this->warn("Business {$business->id}: ".$e->getMessage());
        }
    }
    $this->info(now()->toDateTimeString()." Fonepay ready for {$ok} of {$businesses->count()} merchants.");
})->purpose('Keep every merchant signed in to Fonepay so QRs are made in one fast call (run every 3-5 min by cron)');

Artisan::command('webhook:retry {--limit=20 : Max attempts to retry}', function () {
    /** @var \Illuminate\Console\Command $this */
    $pending = \App\Models\WebhookAttempt::query()->where('status', 'pending')->count();
    $due = \App\Models\WebhookAttempt::query()->due()->retriable()->count();

    $this->info("Pending: {$pending}, due now: {$due}");

    $count = \App\Support\Webhook::retryDue((int) $this->option('limit'));

    $this->info("Retried {$count} webhook attempt(s).");
})->purpose('Retry pending webhook deliveries that are due (exponential backoff)');

Artisan::command('webhook:stats', function () {
    /** @var \Illuminate\Console\Command $this */
    $rows = [
        ['pending', \App\Models\WebhookAttempt::query()->where('status', 'pending')->count()],
        ['sent', \App\Models\WebhookAttempt::query()->where('status', 'sent')->count()],
        ['failed', \App\Models\WebhookAttempt::query()->where('status', 'failed')->count()],
        ['due now', \App\Models\WebhookAttempt::query()->due()->retriable()->count()],
    ];
    $this->table(['Status', 'Count'], $rows);
})->purpose('Show webhook delivery counts by status');
