<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\OrderService;
use App\Support\Enums\PaymentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesMarketplace;
use Tests\TestCase;

class ApiAdminTest extends TestCase
{
    use CreatesMarketplace;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::flush();
    }

    private function admin(string $token = 'admin-token'): User
    {
        $admin = User::factory()->admin()->create();
        $admin->update(['api_token' => $token]);

        return $admin;
    }

    public function test_an_admin_can_load_the_dashboard(): void
    {
        $this->admin();

        $this->withToken('admin-token')
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['stats', 'chart', 'recent_orders']]);
    }

    public function test_an_admin_can_verify_a_provider(): void
    {
        $this->admin();
        $provider = $this->makeProvider('cook', ['is_verified' => false]);

        $this->withToken('admin-token')
            ->postJson("/api/v1/admin/providers/{$provider->id}/verify")
            ->assertOk()
            ->assertJsonPath('data.provider.is_verified', true);

        $this->assertTrue($provider->cookProfile->fresh()->is_verified);
    }

    public function test_an_admin_can_list_users_and_suspend_one(): void
    {
        $this->admin();
        $customer = $this->makeCustomer();

        $this->withToken('admin-token')
            ->getJson('/api/v1/admin/users')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->withToken('admin-token')
            ->patchJson("/api/v1/admin/users/{$customer->id}/status", ['status' => 'suspended'])
            ->assertOk();

        $this->assertSame('suspended', $customer->fresh()->status->value);
    }

    public function test_an_admin_cannot_suspend_themselves(): void
    {
        $admin = $this->admin();

        $this->withToken('admin-token')
            ->patchJson("/api/v1/admin/users/{$admin->id}/status", ['status' => 'suspended'])
            ->assertStatus(422);
    }

    public function test_an_admin_can_verify_a_upi_payment(): void
    {
        $this->admin();
        $customer = $this->makeCustomer();
        $item = $this->makeMenuItem($this->makeProvider());

        $order = app(OrderService::class)->createFromCart(
            $customer,
            $this->addressOf($customer),
            [$item->id => 1],
            ['payment_method' => 'upi'],
        );

        $payment = $order->payments()->firstOrFail();

        $this->withToken('admin-token')
            ->postJson("/api/v1/admin/payments/{$payment->id}/verify", ['reference' => 'UTR-12345'])
            ->assertOk();

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_an_admin_can_reply_to_and_resolve_a_support_ticket(): void
    {
        $this->admin();
        $customer = $this->makeCustomer();

        $ticket = SupportTicket::create([
            'user_id' => $customer->id,
            'ticket_number' => 'ST-TEST-001',
            'category' => 'ordering',
            'subject' => 'Wrong item',
            'description' => 'I received the wrong dish.',
            'priority' => 'medium',
            'status' => 'open',
        ]);

        $this->withToken('admin-token')
            ->postJson("/api/v1/admin/support/{$ticket->id}/reply", ['message' => 'We are on it.'])
            ->assertOk();

        $this->assertDatabaseHas('support_messages', [
            'support_ticket_id' => $ticket->id,
            'message' => 'We are on it.',
        ]);

        $this->withToken('admin-token')
            ->patchJson("/api/v1/admin/support/{$ticket->id}/status", ['status' => 'resolved'])
            ->assertOk()
            ->assertJsonPath('data.ticket.status', 'resolved');
    }

    public function test_an_admin_can_update_platform_settings(): void
    {
        $this->admin();

        $this->withToken('admin-token')
            ->putJson('/api/v1/admin/settings', [
                'settings' => [
                    'delivery_fee' => 45,
                    'platform_fee_percent' => 7,
                ],
            ])
            ->assertOk();

        Setting::flush();

        $this->assertSame('45', (string) Setting::get('delivery_fee'));
        $this->assertSame('7', (string) Setting::get('platform_fee_percent'));
    }

    public function test_a_non_admin_cannot_access_admin_endpoints(): void
    {
        $customer = $this->makeCustomer();
        $customer->update(['api_token' => 'customer-token']);

        $this->withToken('customer-token')
            ->getJson('/api/v1/admin/dashboard')
            ->assertForbidden();
    }
}