<?php
namespace Tests\Feature;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class PrivacyTest extends TestCase
{
    use RefreshDatabase;
    public function test_adult_notice_and_optional_channels(): void
    {
        $pw=bin2hex(random_bytes(12));
        $d=['name'=>'Example','email'=>'test@example.org','phone'=>'08012345678','password'=>$pw,'password_confirmation'=>$pw];
        $this->get('/privacy')->assertOk()->assertSee('NG-preview-1');
        $this->postJson('/api/register',$d)->assertUnprocessable()->assertJsonValidationErrors(['adult','privacy_seen']);
        $d+=['adult'=>true,'privacy_seen'=>true];
        $this->postJson('/api/register',$d+['dob'=>now()->subYears(16)->toDateString()])->assertUnprocessable()->assertJsonValidationErrors('dob');
        $this->postJson('/api/register',$d)->assertOk();
        $m=Member::sole();
        $this->assertFalse((bool)$m->email_alerts);
        $this->assertNull($m->sms_opted_at);
        $this->assertNull($m->emergency);
        $this->assertDatabaseHas('audit_logs',['action'=>'privacy.notice','subject'=>'member:'.$m->id]);
    }
}
