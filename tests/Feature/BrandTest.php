<?php

namespace Tests\Feature;

use App\Brand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandTest extends TestCase
{
    use RefreshDatabase;

    private function role(string $role)
    {
        $this->flushSession();
        $this->actingAs(User::create(['branch_id' => 1, 'role' => $role, 'name' => 'Owner', 'email' => $role.'@example.org', 'password' => bin2hex(random_bytes(10))]));
    }

    public function test_public_identity_and_protected_updates()
    {
        $this->getJson('/api/branding')->assertOk()->assertJsonPath('name', 'Soho24 Gym')->assertJsonMissingPath('merchant')->assertJsonMissingPath('token');
        $this->postJson('/api/branding', [])->assertUnauthorized();
        foreach (['member', 'receptionist', 'admin'] as $role) {
            $this->role($role);
            $this->postJson('/api/branding', ['name' => 'Test', 'revision' => 1])->assertForbidden();
        }
    }

    public function test_save_conflict_reset_and_receipt()
    {
        $this->role('super');
        $this->postJson('/api/branding', ['name' => 'Studio Test', 'tagline' => "Take action\r\nToday", 'revision' => 1, 'accent' => '#133456', 'merchant' => 'Other'])->assertOk()->assertJsonPath('revision', 2)->assertJsonMissingPath('merchant');
        $saved = Brand::receipt();
        $this->assertSame('Studio Test', $saved['name']);
        $this->getJson('/api/branding')->assertJsonPath('accent', '#133456');
        $this->postJson('/api/branding', ['name' => 'Changed', 'revision' => 1])->assertConflict();
        $this->postJson('/api/branding', ['reset' => true, 'revision' => 2])->assertJsonPath('name', 'Soho24 Gym');
        $this->assertDatabaseHas('audit_logs', ['action' => 'branding.updated']);
    }

    public function test_unsafe_input_and_low_contrast_rejected()
    {
        $this->role('super');
        foreach (['name' => '<img>', 'sidebar' => 'red', 'website' => 'javascript:void(0)', 'text' => '#ffffff', 'link' => '#fafafa', 'font' => 'url(test)'] as $k => $v) {
            $this->postJson('/api/branding', ['revision' => 1, $k => $v])->assertUnprocessable();
        }
        $this->assertSame(1, Brand::current()['revision']);
    }

    public function test_image_upload_and_removal()
    {
        Storage::fake('local');
        $this->role('super');
        $res = $this->postJson('/api/branding', ['revision' => 1, 'logo' => UploadedFile::fake()->image('logo.png', 90, 90), 'logo_only' => true])->assertOk();
        $url = $res['logo'];
        $this->assertStringStartsWith('/brand-images/', $url);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->postJson('/api/branding', ['revision' => 2, 'remove_logo' => true])->assertJsonPath('logo', null)->assertJsonPath('logo_only', false);
        $this->get($url)->assertNotFound();
    }
}
