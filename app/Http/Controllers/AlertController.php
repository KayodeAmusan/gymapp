<?php

namespace App\Http\Controllers;

use App\Audit;
use App\MemberMessages;
use App\Models\MemberAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AlertController extends Controller
{
    public function index(Request $r)
    {
        $u = $r->user();
        abort_unless($u->admin(), 403);
        $branch = DB::table('branches')->find($u->branch_id);
        $recent = MemberAlert::whereBranchId($branch->id)->join('members', 'members.id', '=', 'member_alerts.member_id')->select(['member_alerts.id', 'member_no', 'channel', 'topic', 'status', 'reason', 'attempts', 'provider_id', 'member_alerts.created_at'])->latest('member_alerts.id')->paginate(20);

        return ['settings' => MemberMessages::options($branch), 'topics' => MemberMessages::TOPICS, 'ready' => ['email' => MemberMessages::ready('email'), 'sms' => MemberMessages::ready('sms')], 'recent' => $recent];
    }

    public function save(Request $r)
    {
        $u = $r->user();
        abort_unless($u->admin(), 403);
        $topic = Rule::in(array_keys(MemberMessages::TOPICS));
        $data = $r->validate(['email' => 'present|array|list|max:6', 'sms' => 'present|array|list|max:6', 'email.*' => ['string', 'distinct', $topic], 'sms.*' => ['string', 'distinct', $topic], 'days' => 'required|integer|between:1,30', 'visits' => 'required|integer|between:0,50']);
        DB::transaction(function () use ($u, $data) {
            DB::table('branches')->whereId($u->branch_id)->update(['alert_preferences' => json_encode($data)]);
            Audit::record($u, 'notifications.updated', 'branch:'.$u->branch_id, $data);
        });

        return ['ok' => true];
    }
}
