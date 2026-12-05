<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_log_mode_simulates_sms_without_calling_philsms(): void
    {
        config(['services.philsms.mode' => 'log']);
        Http::fake();

        $sent = app(SmsService::class)->sendSms('09 1234-56789', 'Test message', 'Test Customer');

        $this->assertTrue($sent);
        $this->assertDatabaseHas('sms_logs', [
            'recipient_name' => 'Test Customer',
            'phone_number' => '639123456789',
            'message' => 'Test message',
            'status' => 'Simulated',
        ]);
        Http::assertNothingSent();
    }

    public function test_live_mode_sends_normalized_phone_and_logs_raw_response(): void
    {
        config([
            'services.philsms.mode' => 'live',
            'services.philsms.api_token' => 'test-token',
            'services.philsms.sender_id' => 'OhaiyoTest',
        ]);
        Http::fake([
            'https://app.philsms.com/api/v3/sms/send' => Http::response(['status' => 'success'], 200),
        ]);

        $sent = app(SmsService::class)->sendSms('+639123456789', 'Test message');

        $this->assertTrue($sent);
        $log = SmsLog::sole();
        $this->assertSame('639123456789', $log->phone_number);
        $this->assertSame('Sent', $log->status);
        $this->assertSame('{"status":"success"}', $log->api_response);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://app.philsms.com/api/v3/sms/send'
                && $request->hasHeader('Authorization', 'Bearer test-token')
                && $request->hasHeader('Accept', 'application/json')
                && $request->hasHeader('Content-Type', 'application/json')
                && $request['recipient'] === '639123456789'
                && $request['sender_id'] === 'OhaiyoTest'
                && $request['type'] === 'plain'
                && $request['message'] === 'Test message';
        });
    }

    public function test_live_api_failure_is_logged_and_returns_false(): void
    {
        config([
            'services.philsms.mode' => 'live',
            'services.philsms.api_token' => 'test-token',
        ]);
        Http::fake([
            'https://app.philsms.com/api/v3/sms/send' => Http::response(['status' => 'error'], 200),
        ]);

        $sent = app(SmsService::class)->sendSms('09123456789', 'Test message');

        $this->assertFalse($sent);
        $this->assertDatabaseHas('sms_logs', [
            'phone_number' => '639123456789',
            'status' => 'Failed',
            'api_response' => '{"status":"error"}',
        ]);
    }

    public function test_invalid_philippine_number_is_logged_without_calling_api(): void
    {
        config([
            'services.philsms.mode' => 'live',
            'services.philsms.api_token' => 'test-token',
        ]);
        Http::fake();

        $sent = app(SmsService::class)->sendSms('09123', 'Test message');

        $this->assertFalse($sent);
        $this->assertDatabaseHas('sms_logs', [
            'phone_number' => '639123',
            'status' => 'Failed',
        ]);
        Http::assertNothingSent();
    }

    public function test_owner_can_send_to_selected_customers_and_manual_number_in_simulation_mode(): void
    {
        config(['services.philsms.mode' => 'log']);
        $branch = Branch::forceCreate(['branch_name' => 'Main Branch']);
        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '09123456789',
            'branch_id' => $branch->id,
        ]);
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)
            ->post(route('admin.sms.send'), [
                'message' => 'Store announcement',
                'customer_ids' => [$customer->id],
                'phone_number' => '09987654321',
            ])
            ->assertRedirect(route('admin.sms.index'))
            ->assertSessionHas('success', '2 SMS message(s) simulated. No PhilSMS credits were used.');

        $this->assertDatabaseCount('sms_logs', 2);
        $this->assertDatabaseHas('sms_logs', [
            'recipient_name' => 'Test Customer',
            'phone_number' => '639123456789',
            'status' => 'Simulated',
        ]);
        $this->assertDatabaseHas('sms_logs', [
            'recipient_name' => null,
            'phone_number' => '639987654321',
            'status' => 'Simulated',
        ]);
    }

    public function test_sms_announcement_page_is_restricted_to_owners(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($owner)
            ->get(route('admin.sms.index'))
            ->assertOk()
            ->assertSee('Choose customers')
            ->assertSee('SMS Broadcast History / Logs')
            ->assertSee('sms-character-progress')
            ->assertDontSee('Simulation Mode (Free Testing)');
        $this->actingAs($staff)->get(route('admin.sms.index'))->assertForbidden();
    }
}
