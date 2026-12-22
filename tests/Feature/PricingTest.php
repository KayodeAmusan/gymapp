<?php
namespace Tests\Feature;

use App\Models\{Member,Plan,Subscription,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingTest extends TestCase
{
    use RefreshDatabase;
    public function test_sample_catalogue_is_public_but_only_adult_options_can_be_selected(): void
    {
        $this->seed(\Database\Seeders\DemoPricingSeeder::class);
        $this->getJson('/api/prices')->assertOk()->assertJsonCount(20, 'plans');
        $this->assertSame(13, Plan::whereEnabled(true)->count());
        $this->assertSame(7, Plan::whereEnabled(false)->where('enquiry_only', true)->count());
        $this->assertDatabaseHas('plans', ['name' => 'Corporate Family · Minimum 8', 'price_minor' => 30000000]);
        $this->expectException(\LogicException::class);
        (new \Database\Seeders\DemoPricingSeeder)->run();
    }

    private function user($role)
    {
        return User::create(['name'=>'Test','email'=>uniqid().'@example.org','branch_id'=>1,'role'=>$role,'password'=>bin2hex(random_bytes(16))]);
    }
    private function plan($name, $amount=5000000, $enabled=true, $enquiry=false)
    {
        return Plan::create(['branch_id'=>1,'name'=>$name,'kind'=>'period','duration'=>1,'unit'=>'month','currency'=>'NGN','price_minor'=>$amount,'enabled'=>$enabled,'enquiry_only'=>$enquiry]);
    }
    public function test_catalogue_and_permissions(): void
    {
        $p=$this->plan('Single');
        $this->plan('Private',0);
        $this->plan('Archived',500,false);
        $q=$this->plan('Corporate',30000000,false,true);
        $this->getJson('/api/prices')->assertOk()->assertJsonCount(2,'plans')->assertJsonMissingPath('plans.0.id')->assertJsonMissingPath('plans.0.branch_id');
        $url="/api/plans/$q->id/price";
        $data=['previous_price'=>30000000,'price_minor'=>31000000];
        $this->actingAs($this->user('receptionist'))->patchJson($url,$data)->assertForbidden();
        $this->flushSession();
        $this->actingAs($this->user('admin'))->patchJson($url,$data)->assertOk();
        $this->patchJson($url,$data)->assertStatus(409);
        $this->assertFalse($q->refresh()->enabled);
        $this->getJson('/api/prices')->assertJsonPath('plans.0.price_minor',31000000);
        $this->patchJson("/api/plans/$p->id",[])->assertOk();
        $this->getJson('/api/prices')->assertJsonCount(1,'plans');
    }

    public function test_price_revision_preserves_original_amount_and_renewal(): void
    {
        $admin=$this->user('super');
        $m=Member::create(['user_id'=>$this->user('member')->id,'member_no'=>'TEST01']);
        $p=$this->plan('Couples');
        $s=Subscription::create(['plan_id'=>$p->id,'member_id'=>$m->id,'change_kind'=>'new','status'=>'active','payment_status'=>'paid','starts_at'=>now(),'ends_at'=>now()->addMonth()]);
        $url="/api/plans/$p->id/price";
        $new=$this->actingAs($admin)->patchJson($url,['previous_price'=>5000000,'price_minor'=>6000000])->assertCreated()->json('id');
        $this->assertSame(5000000,$s->refresh()->plan->price_minor);
        $this->getJson('/api/prices')->assertJsonCount(1,'plans')->assertJsonPath('plans.0.price_minor',6000000);
        $this->postJson("/api/members/$m->id/subscriptions",['plan_id'=>$new,'previous_id'=>$s->id,'change_kind'=>'renew'])->assertSuccessful();
    }
}
