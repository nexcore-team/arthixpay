<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\VerificationResult;
use App\Models\ApiKey;
use App\Models\Business;
use App\Models\GatewayConnection;
use App\Models\Transaction;
use App\Models\User;
use App\Support\PlanBilling;
use App\Support\Plans;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * Platform admin panel for ARTHIXPAY operators: every client business, their
 * users, connected gateways, submitted business details, and the approvals
 * that need attention.
 */
class AdminController extends Controller
{
    private const GATEWAY_CHANNELS = ['fonepay', 'dynamic_qr'];

    public function index(): View
    {
        $paid = Transaction::query()->where('status', 'paid');

        $stats = [
            'clients' => Business::query()->count(),
            'clients_7d' => Business::query()->where('created_at', '>', now()->subDays(7))->count(),
            'users' => User::query()->count(),
            'connected' => Business::query()->whereHas('gateways', fn ($q) => $this->connected($q))->count(),
            'verified' => Business::query()->where('verification', 'approved')->count(),
            'review' => Business::query()->where('verification', 'review')->count(),
            'plan_requests' => Business::query()->whereNotNull('requested_plan')->count(),
            'gateway_failed' => GatewayConnection::query()->where('status', 'failed')->count(),
            'live_keys' => ApiKey::query()->where('mode', 'live')->count(),
            'test_keys' => ApiKey::query()->where('mode', 'test')->count(),
            'paid_count' => (clone $paid)->count(),
            'paid_volume' => (int) (clone $paid)->sum('amount'),
            'paid_30d' => (int) (clone $paid)->where('paid_at', '>', now()->subDays(30))->sum('amount'),
            'paid_today' => (int) (clone $paid)->where('paid_at', '>=', now()->startOfDay())->sum('amount'),
        ];

        return view('admin.overview', [
            'stats' => $stats,
            'reviews' => Business::query()->where('verification', 'review')->with($this->owner())->orderBy('submitted_at')->limit(10)->get(),
            'planRequests' => Business::query()->whereNotNull('requested_plan')->with($this->owner())->latest('updated_at')->limit(10)->get(),
            'failedGateways' => GatewayConnection::query()->where('status', 'failed')->with('business')->latest('updated_at')->limit(10)->get(),
            'newest' => Business::query()->with($this->owner())->latest()->limit(6)->get(),
            'planCounts' => Business::query()->selectRaw('plan, count(*) as n')->groupBy('plan')->pluck('n', 'plan'),
            'plans' => Plans::all(),
            'statusCounts' => Transaction::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function approvals(): View
    {
        return view('admin.approvals', [
            'reviews' => Business::query()->where('verification', 'review')->with($this->owner())->orderBy('submitted_at')->get(),
            'planRequests' => Business::query()->whereNotNull('requested_plan')->with($this->owner())->latest('updated_at')->get(),
        ]);
    }

    public function clients(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'verification' => (string) $request->query('verification', ''),
            'gateway' => (string) $request->query('gateway', ''),
            'plan' => (string) $request->query('plan', ''),
        ];

        $clients = Business::query()
            ->with($this->owner())
            ->withCount([
                'members',
                'transactions as created_count',
                'transactions as paid_count' => fn ($q) => $q->where('status', 'paid'),
                'transactions as failed_count' => fn ($q) => $q->whereIn('status', ['failed', 'expired']),
                'transactions as pending_count' => fn ($q) => $q->where('status', 'pending'),
            ])
            ->withSum(['transactions as paid_sum' => fn ($q) => $q->where('status', 'paid')], 'amount')
            ->withExists(['gateways as gateway_connected' => fn ($q) => $this->connected($q)])
            ->when($filters['q'] !== '', function (Builder $q) use ($filters) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['q']).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('code', 'like', $like)
                    ->orWhere('legal_name', 'like', $like)->orWhere('pan_number', 'like', $like)
                    ->orWhereHas('members', fn ($m) => $m->where('email', 'like', $like)->orWhere('name', 'like', $like)));
            })
            ->when(in_array($filters['verification'], ['none', 'review', 'approved', 'rejected'], true), fn ($q) => $q->where('verification', $filters['verification']))
            ->when($filters['verification'] === 'suspended', fn ($q) => $q->whereNotNull('suspended_at'))
            ->when(in_array($filters['plan'], Plans::ids(), true), fn ($q) => $q->where('plan', $filters['plan']))
            ->when($filters['gateway'] === 'connected', fn ($q) => $q->whereHas('gateways', fn ($g) => $this->connected($g)))
            ->when($filters['gateway'] === 'none', fn ($q) => $q->whereDoesntHave('gateways', fn ($g) => $this->connected($g)))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.clients', ['clients' => $clients, 'filters' => $filters, 'plans' => collect(Plans::all())->keyBy('id')]);
    }

    public function client(Business $business): View
    {
        $business->load(['members' => fn ($q) => $q->orderByRaw("role = 'owner' desc")->orderBy('created_at'), 'gateways', 'apiKeys' => fn ($q) => $q->latest()]);

        // Counts only: admins see how many payments, not the payments themselves.
        $byStatus = $business->transactions()->selectRaw('status, count(*) as n, sum(amount) as total')->groupBy('status')->get()->keyBy('status');
        $count = fn (string $s) => (int) ($byStatus[$s]->n ?? 0);

        return view('admin.client', [
            'client' => $business,
            'payments' => [
                'created' => (int) $byStatus->sum('n'),
                'paid' => $count('paid'),
                'pending' => $count('pending'),
                'review' => $count('review'),
                'failed' => $count('failed'),
                'expired' => $count('expired'),
                'paid_sum' => (int) ($byStatus['paid']->total ?? 0),
                'test' => $business->transactions()->where('mode', 'test')->count(),
                'last' => $business->transactions()->max('created_at'),
            ],
            'plans' => Plans::all(),
            'balance' => $business->balance(),
            'canGenerate' => \App\Support\WalletGuard::allows($business, 100),
            'documents' => \App\Http\Controllers\Dashboard\VerificationController::DOCUMENTS,
        ]);
    }

    /** Opens an uploaded verification document from private storage. */
    public function document(Business $business, string $key): BinaryFileResponse
    {
        $path = ($business->documents ?? [])[$key] ?? null;
        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Disposition' => 'inline; filename="'.$business->code.'-'.$key.'.'.pathinfo($path, PATHINFO_EXTENSION).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function verify(Request $request, Business $business): RedirectResponse
    {
        $data = $request->validate([
            'result' => ['required', Rule::in(['approved', 'rejected'])],
            'note' => ['nullable', 'required_if:result,rejected', 'string', 'max:500'],
        ], ['note.required_if' => 'Tell the business what to change when you reject.']);

        $business->update(['verification' => $data['result'], 'verification_note' => $data['note'] ?? null]);

        $mailed = false;
        if ($owner = $business->members()->where('role', 'owner')->first()) {
            try {
                Mail::to($owner)->send(new VerificationResult($business->name, $data['result'] === 'approved', $data['note'] ?? null));
                $mailed = true;
            } catch (Throwable $e) {
                report($e);
            }
        }

        $word = $data['result'] === 'approved' ? 'approved — live keys are now available to them' : 'sent back for changes';

        return back()->with('status', "{$business->name} {$word}.".($mailed ? ' The owner was emailed.' : ''));
    }

    public function plan(Request $request, Business $business): RedirectResponse
    {
        $data = $request->validate(['action' => ['required', Rule::in(['approve', 'dismiss'])]]);
        $plan = Plans::find($business->requested_plan);

        if ($data['action'] === 'dismiss' || $plan === null) {
            $business->update(['requested_plan' => null]);

            return back()->with('status', "Plan request from {$business->name} dismissed.");
        }

        PlanBilling::start($business, $plan, true);

        return back()->with('status', "{$business->name} is now on the {$plan['name']} plan.");
    }

    /** Add money a client paid you, or remove money (refund, correction), on their ARTHIXPAY wallet. */
    public function wallet(Request $request, Business $business): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['add', 'remove'])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'note' => ['required', 'string', 'max:120'],
        ], ['note.required' => 'Add a short note, for example the bank reference or the reason.']);

        $paisa = (int) round($data['amount'] * 100);
        if ($data['action'] === 'add') {
            $business->post('top_up', trim($data['note']), $paisa, 'completed', 'admin');
        } else {
            $business->post('adjustment', trim($data['note']), -$paisa, 'completed', 'admin');
        }

        $word = $data['action'] === 'add' ? 'Added' : 'Removed';

        return back()->with('status', "{$word} ".\App\Support\Format::rupees($paisa)." for {$business->name}. Wallet balance: ".\App\Support\Format::rupees($business->balance()).'.');
    }

    /** Give a client extra time on their monthly plan, free of charge. */
    public function extend(Request $request, Business $business): RedirectResponse
    {
        $data = $request->validate([
            'count' => ['required', 'integer', 'min:1', 'max:36'],
            'unit' => ['required', Rule::in(['days', 'months'])],
        ]);
        $plan = Plans::find($business->plan);
        if (! $plan || (int) $plan['monthly'] <= 0) {
            return back()->withErrors(['count' => 'Pay as you go has no subscription to extend. Move the client to a monthly plan first.']);
        }

        $from = $business->plan_renews_at && $business->plan_renews_at->isFuture() ? $business->plan_renews_at->copy() : now();
        $until = $data['unit'] === 'months' ? $from->addMonthsNoOverflow($data['count']) : $from->addDays($data['count']);
        $business->forceFill(['plan_renews_at' => $until])->save();

        return back()->with('status', "{$business->name}'s {$plan['name']} plan now runs until ".$until->format('j M Y').'. Nothing was charged.');
    }

    /** Suspend a client from ARTHIXPAY, or lift the suspension. */
    public function suspend(Request $request, Business $business): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['suspend', 'restore'])],
            'reason' => ['nullable', 'required_if:action,suspend', 'string', 'max:300'],
        ], ['reason.required_if' => 'Write why you are suspending this account. Only admins see it.']);

        if ($data['action'] === 'restore') {
            $business->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();

            return back()->with('status', "{$business->name} is active again. They can sign in, use the API and make QRs.");
        }

        if ($business->members()->get()->contains(fn (User $u) => $u->isPlatformAdmin())) {
            return back()->withErrors(['reason' => 'This business includes a ARTHIXPAY admin, so it cannot be suspended.']);
        }

        $business->forceFill(['suspended_at' => now(), 'suspension_reason' => trim($data['reason'])])->save();

        return back()->with('status', "{$business->name} is suspended. Their team is signed out, API keys are refused and no QRs can be made.");
    }

    /** Switch a client's subscription right away, from the admin panel. */
    public function setPlan(Request $request, Business $business): RedirectResponse
    {
        $data = $request->validate([
            'plan' => ['required', Rule::in(Plans::ids())],
            'charge' => ['nullable', 'boolean'],
        ]);
        $plan = Plans::find($data['plan']);

        $charged = PlanBilling::start($business, $plan, ! empty($data['charge']) && (int) $plan['monthly'] > 0);

        return back()->with('status', "{$business->name} is now on the {$plan['name']} plan.".($charged ? ' The first month was charged to their wallet.' : ''));
    }

    public function plans(): View
    {
        $counts = Business::query()->selectRaw('plan, count(*) as n')->groupBy('plan')->pluck('n', 'plan');

        return view('admin.plans', ['plans' => Plans::all(), 'counts' => $counts]);
    }

    public function savePlans(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (Plans::ids() as $id) {
            $rules["plans.{$id}.name"] = ['required', 'string', 'max:40'];
            $rules["plans.{$id}.monthly"] = ['required', 'integer', 'min:0', 'max:10000000'];
            $rules["plans.{$id}.limit"] = ['nullable', 'integer', 'min:0', 'max:10000000000'];
            $rules["plans.{$id}.fee_percent"] = ['required', 'numeric', 'min:0', 'max:10'];
            $rules["plans.{$id}.features"] = ['nullable', 'string', 'max:1000'];
            $rules["plans.{$id}.featured"] = ['nullable', 'boolean'];
        }
        $data = $request->validate($rules, [], ['plans.*.monthly' => 'monthly price', 'plans.*.limit' => 'monthly limit', 'plans.*.fee_percent' => 'fee per payment']);

        $overrides = [];
        foreach (Plans::ids() as $id) {
            $in = $data['plans'][$id];
            $overrides[$id] = [
                'name' => trim($in['name']),
                'monthly' => (int) $in['monthly'],
                'limit' => ($in['limit'] ?? null) === null ? null : (int) $in['limit'],
                'fee_percent' => round((float) $in['fee_percent'], 2),
                'features' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($in['features'] ?? ''))), fn ($f) => $f !== '')),
                'featured' => ! empty($in['featured']),
            ];
        }
        Plans::save($overrides);

        return back()->with('status', 'Plans saved. New QRs, fees, the pricing page and every client dashboard use the new rates from now on.');
    }

    public function providers(): View
    {
        $gateways = GatewayConnection::query()
            ->with(['business' => fn ($q) => $q->withCount(['transactions as paid_count' => fn ($t) => $t->where('status', 'paid')])])
            ->orderByRaw("status = 'verified' desc")
            ->latest('updated_at')
            ->get();

        $walletConfigured = DB::table('platform_settings')->where('key', 'wallet_fonepay_credentials')->exists();
        $walletEnabled = json_decode((string) DB::table('platform_settings')->where('key', 'wallet_fonepay_enabled')->value('value'), true) === true;

        return view('admin.providers', [
            'gateways' => $gateways,
            'walletConfigured' => $walletConfigured,
            'walletEnabled' => $walletEnabled,
        ]);
    }

    public function users(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $users = User::query()
            ->with('business')
            ->when($q !== '', function (Builder $b) use ($q) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
                $b->where(fn ($w) => $w->where('email', 'like', $like)->orWhere('name', 'like', $like));
            })
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.users', ['users' => $users, 'q' => $q]);
    }

    private function connected(Builder|\Illuminate\Database\Eloquent\Relations\Relation $q): void
    {
        $q->whereIn('channel', self::GATEWAY_CHANNELS)->where('enabled', true)->where('status', 'verified');
    }

    /** @return array<string, \Closure> */
    private function owner(): array
    {
        return ['members' => fn ($q) => $q->where('role', 'owner')];
    }
}
