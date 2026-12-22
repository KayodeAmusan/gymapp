<?php

namespace App\Http\Controllers;

use App\Audit;
use App\Billing\Gateways;
use App\Billing\Settlement;
use App\Jobs\VerifyCharge;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Subscription;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    private function order($user, $id)
    {
        $memberId = Subscription::findOrFail($id)->member_id;
        $m = Member::at($user->branch_id)->lockForUpdate()->findOrFail($memberId);
        abort_if($user->role === 'member' && $m->user_id !== $user->id, 403);
        $s = $m->subscriptions()->lockForUpdate()->findOrFail($id);
        abort_if($s->status !== 'pending' || $s->payment_status !== 'pending' || ! $s->plan->price_minor, 409, 'No payment due.');

        return [$m, $s];
    }

    private function payment($user, $reference)
    {
        $p = Payment::whereBranchId($user->branch_id)->whereReference($reference)->firstOrFail();
        abort_if($user->role === 'member' && $p->subscription->member_id !== $user->member->id, 403);

        return $p;
    }

    public function options(Request $r)
    {
        $u = $r->user();
        abort_unless($u->role === 'super', 403);
        $values = $r->validate(['paystack' => 'required|boolean', 'flutterwave' => 'required|boolean']);
        DB::transaction(function () use ($u, $values) {
            DB::table('branches')->whereId($u->branch_id)->update($values);
            Audit::record($u, 'billing.options', 'branch:'.$u->branch_id, $values);
        });

        return ['ok' => true];
    }

    public function checkout(Request $r, $id, Gateways $gateways)
    {
        $u = $r->user();
        $r->validate(['provider' => 'required|in:paystack,flutterwave']);
        $g = $r->provider;
        abort_unless(in_array($g, Gateways::options(DB::table('branches')->find($u->branch_id)), true), 422, 'Provider unavailable.');
        [$p,$email,$new] = DB::transaction(function () use ($id, $u, $g) {
            [$m,$s] = $this->order($u, $id);
            $existing = Payment::whereSubscriptionId($id)->whereIn('status', ['pending', 'review'])->first();
            if ($existing) {
                abort_if($existing->status === 'review' || $existing->provider !== $g || ! $existing->checkout_url, 409, 'Check the existing transaction before starting a new payment.');

                return [$existing, null, false];
            }

            return [Settlement::create($s, $u, $g), $m->user->email, true];
        });
        if ($new) {
            try {
                $url = $gateways->start($p, $email);
            } catch (\Throwable $e) {
                Payment::whereKey($p->id)->whereStatus('pending')->update(['status' => 'failed']);
                abort(502, 'Could not start checkout. Please retry.');
            }
            $p->update(['checkout_url' => $url]);
        }

        return ['url' => $p->checkout_url, 'reference' => $p->reference];
    }

    public function manual(Request $r, $id, Settlement $service)
    {
        $u = $r->user();
        abort_if($u->role === 'member', 403);
        $r->validate(['provider' => 'required|in:cash,transfer', 'evidence' => 'required|string|min:4|max:120', 'confirmed' => 'accepted', 'amount_minor' => 'required|integer|min:1']);
        try {
            return DB::transaction(function () use ($r, $id, $u, $service) {
                [$m,$s] = $this->order($u, $id);
                abort_if(Payment::whereSubscriptionId($id)->whereIn('status', ['pending', 'review'])->exists(), 409, 'Resolve the online payment first.');
                abort_unless($r->integer('amount_minor') === $s->plan->price_minor, 422, 'Amount does not match.');
                $ref = mb_strtoupper(trim($r->evidence));
                $p = Settlement::create($s, $u, $r->provider, $ref);
                $service->activate($p, $m, $s, $ref);
                abort_unless($p->status === 'paid', 409, 'Resolve the subscription conflict first.');

                return $p;
            });
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Reference already recorded.');
        }
    }

    public function check(Request $r, $ref, Settlement $service)
    {
        $p = $this->payment($r->user(), $ref);
        try {
            return $service->verify($p);
        } catch (\RuntimeException $e) {
            abort(503, 'Verification unavailable. Check again later.');
        }
    }

    public function webhook(Request $r, string $provider, Gateways $gateways)
    {
        abort_unless($gateways->authentic($r, $provider), 401);
        $body = json_decode($r->getContent(), true);
        $ref = data_get($body, $provider === 'paystack' ? 'data.reference' : 'data.tx_ref');
        if (is_string($ref) && str_starts_with($ref, 'AU-')) {
            $p = Payment::whereProvider($provider)->whereReference($ref)->whereIn('status', ['pending', 'failed'])->first();
            if ($p) {
                VerifyCharge::dispatch($p->id);
            }
        }

        return response('OK', 200);
    }

    public function receipt(Request $r, $ref)
    {
        $p = $this->payment($r->user(), $ref);
        $receipt = $p->receipt;
        abort_unless($receipt, 404);
        $data = $receipt->snapshot;

        return response()->view('receipt', compact('p', 'receipt', 'data'))->header('Content-Disposition', 'attachment; filename="'.$receipt->number.'.html"');
    }

    public function history(Request $r)
    {
        $u = $r->user();
        abort_if($u->role === 'receptionist', 403);
        $base = Payment::whereBranchId($u->branch_id);
        if ($u->role === 'member') {
            $base->whereIn('subscription_id', $u->member->subscriptions()->reorder()->select('id'));
        }
        $rows = (clone $base)->with(['receipt', 'refunds', 'subscription.plan'])->latest('id')->paginate(20);
        $totals = null;
        if ($u->admin()) {
            $now = now(DB::table('branches')->find($u->branch_id)->timezone);
            foreach (['today' => $now->copy()->startOfDay()->utc(), 'month' => $now->copy()->startOfMonth()->utc()] as $period => $start) {
                $gross = (clone $base)->whereHas('receipt', fn ($q) => $q->where('issued_at', '>=', $start))->sum('amount_minor');
                $refund = Refund::whereIn('payment_id', (clone $base)->select('id'))->where('created_at', '>=', $start)->sum('amount_minor');
                $totals[$period] = $gross - $refund;
            }
        }

        return compact('rows', 'totals');
    }

    public function refund(Request $r, $ref)
    {
        $u = $r->user();
        abort_unless($u->admin(), 403);
        $r->validate(['reference' => 'required|string|min:4|max:120', 'reason' => 'required|string|min:3|max:250', 'amount_minor' => 'required|integer|min:1', 'confirmed' => 'accepted']);
        try {
            return DB::transaction(function () use ($u, $r, $ref) {
                $p = Payment::whereBranchId($u->branch_id)->whereReference($ref)->whereStatus('paid')->lockForUpdate()->firstOrFail();
                abort_if($p->refunds()->sum('amount_minor') + $r->integer('amount_minor') > $p->amount_minor, 422, 'Refund exceeds collected balance.');
                $refund = $p->refunds()->create(['amount_minor' => $r->integer('amount_minor'), 'recorded_by' => $u->id, 'reference' => $r->reference, 'reason' => $r->reason]);
                Audit::record($u, 'refund.recorded', 'payment:'.$p->id, ['refund' => $refund->id]);

                return $refund;
            });
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Refund already recorded.');
        }
    }
}
