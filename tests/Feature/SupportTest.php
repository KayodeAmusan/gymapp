<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SupportTest extends TestCase
{
    use RefreshDatabase;

    private function account($role)
    {
        return User::create(['role'=>$role, 'branch_id'=>1, 'name'=>'Example '.$role,
            'email'=>uniqid().'@example.invalid', 'password'=>bin2hex(random_bytes(12))]);
    }

    private function loginAs($user)
    {
        $this->flushSession();
        $this->actingAs($user);
    }

    public function test_private_feedback_role_boundaries_and_staff_audit(): void
    {
        $member = $this->account('member');
        $desk = $this->account('receptionist');
        $admin = $this->account('admin');
        $this->loginAs($member);
        foreach (['feedback','complaint','chat'] as $kind) {
            $ids[$kind] = $this->postJson('/api/support', ['kind'=>$kind, 'body'=>'Private initial text'])->assertOk()->json('id');
        }
        $url = '/api/support/'.$ids['complaint'];
        $this->assertNotSame('Private initial text', DB::table('support_messages')->value('body'));
        $this->loginAs($this->account('member'));
        $this->getJson($url)->assertNotFound();
        $this->postJson($url.'/reply', ['body'=>'no'])->assertNotFound();
        $this->loginAs($desk);
        $this->getJson('/api/support')->assertOk()->assertJsonCount(1,'threads.data');
        $this->getJson($url)->assertNotFound();
        $this->postJson($url.'/reply',['body'=>'wrong role'])->assertNotFound();
        $this->getJson('/api/audit')->assertForbidden();
        $this->loginAs($admin);
        $this->getJson('/api/support')->assertOk()->assertJsonCount(2,'threads.data');
        $this->getJson('/api/support/'.$ids['chat'])->assertNotFound();
        $this->getJson($url)->assertOk()->assertJsonPath('messages.0.body','Private initial text');
        $this->postJson($url.'/reply',['body'=>'Private staff response'])->assertOk();
        $last = $this->getJson($url)->json('messages.1.id');
        $this->postJson($url.'/resolve',['last'=>$last - 1])->assertConflict();
        $this->postJson($url.'/resolve',['last'=>$last])->assertOk();
        $this->getJson('/api/audit?actor='.$admin->id.'&action=support.replied&date='.now('Africa/Lagos')->toDateString())
            ->assertOk()->assertJsonPath('rows.total',1)->assertJsonPath('rows.data.0.actor_id',$admin->id)
            ->assertDontSee('Private staff response')->assertDontSee('Private initial text');
        $this->loginAs($member);
        $this->getJson($url)->assertJsonPath('status','resolved');
        $this->postJson($url.'/reply',['body'=>'test'])->assertConflict();
        $this->getJson('/api/audit')->assertForbidden();
    }

    public function test_visitor_messages_are_session_scoped_and_only_reception_can_reply(): void
    {
        $this->postJson('/api/support',['kind'=>'feedback','body'=>'test','adult'=>true])->assertUnprocessable();
        $this->postJson('/api/support',['kind'=>'chat','body'=>'test'])->assertUnprocessable();
        $this->withCredentials()->withCookie(config('session.cookie'), $this->app['session']->getId());
        $url = '/api/support/'.$this->postJson('/api/support', ['kind'=>'chat','adult'=>true,
            'body'=>'Visitor question','contact'=>'guest@example.invalid'])->assertOk()->json('id');
        $this->assertNotSame('guest@example.invalid', DB::table('support_threads')->value('contact'));
        $this->getJson($url)->assertOk()->assertJsonPath('messages.0.body','Visitor question');
        $this->withCookie(config('session.cookie'), \Illuminate\Support\Str::random(40));
        $this->getJson($url)->assertNotFound();
        $this->postJson($url.'/reply',['body'=>'unrelated'])->assertNotFound();
        $this->loginAs($this->account('receptionist'));
        $this->getJson($url)->assertOk()->assertJsonPath('contact','guest@example.invalid');
        $this->postJson($url.'/reply',['body'=>'Reception answer'])->assertOk();
        $this->getJson($url)->assertJsonPath('messages.1.role','receptionist');
        $this->assertDatabaseHas('audit_logs',['action'=>'support.replied']);
    }
}
