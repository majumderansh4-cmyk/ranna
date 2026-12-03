<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Enums\Role;
use App\Support\Enums\UserStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welcome back');
    }

    public function test_customer_can_login_and_reaches_the_customer_dashboard(): void
    {
        $customer = User::factory()->customer()->create([
            'email' => 'customer@example.test',
            'password' => 'secret-password',
        ]);

        $response = $this->post('/login', [
            'email' => 'customer@example.test',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->customer()->create(['email' => 'customer@example.test']);

        $response = $this->from('/login')->post('/login', [
            'email' => 'customer@example.test',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_registration_creates_a_profile_and_logs_the_user_in(): void
    {
        $response = $this->post('/register', [
            'name' => 'Nabanita Roy',
            'email' => 'nabanita@example.test',
            'phone' => '9812345678',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'role' => 'customer',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('customer.dashboard'));

        $user = User::where('email', 'nabanita@example.test')->firstOrFail();

        $this->assertSame(Role::Customer, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertNotNull($user->customerProfile);
        $this->assertAuthenticatedAs($user);
    }

    public function test_public_registration_cannot_create_an_admin(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Sneaky User',
            'email' => 'sneaky@example.test',
            'phone' => '9812345679',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'role' => 'admin',
            'terms' => '1',
        ]);

        $response->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.test']);
        $this->assertGuest();
    }

    public function test_customer_cannot_access_the_admin_area(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->get('/admin')->assertForbidden();
    }

    public function test_cook_cannot_access_the_customer_area(): void
    {
        $cook = User::factory()->cook()->create();

        $this->actingAs($cook)->get('/customer')->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_from_a_protected_area(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_suspended_user_is_logged_out_by_the_active_middleware(): void
    {
        $suspended = User::factory()->customer()->inactive()->create();

        $this->actingAs($suspended)
            ->get('/customer')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->post('/logout')->assertRedirect(route('home'));

        $this->assertGuest();
    }
}
