<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAndUserSeparationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $operator;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@test.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        $this->operator = User::create([
            'name' => 'Operator Logistik',
            'email' => 'operator@test.com',
            'role' => 'operator',
            'password' => bcrypt('password'),
        ]);

        $this->customer = User::create([
            'name' => 'PT Pelanggan Sejahtera',
            'email' => 'customer@test.com',
            'role' => 'customer',
            'company_name' => 'PT Pelanggan Sejahtera',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_admin_sees_separated_pelanggan_and_user_menus_and_scoped_lists(): void
    {
        $customersResponse = $this->actingAs($this->admin)->get('/customers');
        $customersResponse->assertStatus(200)
            ->assertSee('Manajemen Pelanggan')
            ->assertSee($this->customer->email)
            ->assertDontSee($this->operator->email)
            ->assertDontSee('Pelanggan &amp; User', false);

        $usersResponse = $this->actingAs($this->admin)->get('/users');
        $usersResponse->assertStatus(200)
            ->assertSee('Manajemen User')
            ->assertSee($this->operator->email)
            ->assertSee($this->admin->email)
            ->assertDontSee($this->customer->email);
    }

    public function test_operator_can_access_customers_but_is_forbidden_from_users(): void
    {
        $customersResponse = $this->actingAs($this->operator)->get('/customers');
        $customersResponse->assertStatus(200)
            ->assertSee('Manajemen Pelanggan')
            ->assertSee($this->customer->email);

        $this->actingAs($this->operator)->get('/users')->assertStatus(403);
        $this->actingAs($this->operator)->post('/users', [
            'name' => 'Blocked User',
            'email' => 'blocked@test.com',
            'role' => 'operator',
            'password' => 'password123',
        ])->assertStatus(403);
    }

    public function test_customer_cannot_access_customers_or_users_management(): void
    {
        $this->actingAs($this->customer)->get('/customers')->assertStatus(403);
        $this->actingAs($this->customer)->get('/users')->assertStatus(403);
    }

    public function test_customers_endpoint_creates_customer_role_and_isolates_internal_users(): void
    {
        $this->actingAs($this->operator)->post('/customers', [
            'name' => 'Pelanggan Baru',
            'company_name' => 'CV Logam Jaya',
            'email' => 'baru@test.com',
            'phone' => '+628123456789',
            'role' => 'admin', // Must be ignored and forced to customer
            'password' => 'password123',
        ])->assertRedirect('/customers');

        $this->assertDatabaseHas('users', [
            'email' => 'baru@test.com',
            'role' => 'customer',
            'company_name' => 'CV Logam Jaya',
        ]);

        // Cannot modify or delete internal operator via /customers
        $this->actingAs($this->admin)->put("/customers/{$this->operator->id}", [
            'name' => 'Hacked',
            'email' => $this->operator->email,
            'password' => '',
        ])->assertStatus(404);

        $this->actingAs($this->admin)->delete("/customers/{$this->operator->id}")
            ->assertStatus(404);
    }

    public function test_users_endpoint_only_creates_internal_roles_and_isolates_customers(): void
    {
        $this->actingAs($this->admin)->post('/users', [
            'name' => 'Staff Baru',
            'email' => 'staff@test.com',
            'role' => 'operator',
            'password' => 'password123',
        ])->assertRedirect('/users');

        $this->assertDatabaseHas('users', [
            'email' => 'staff@test.com',
            'role' => 'operator',
        ]);

        // Rejects customer role on /users
        $this->actingAs($this->admin)->post('/users', [
            'name' => 'Wrong Scope',
            'email' => 'wrong@test.com',
            'role' => 'customer',
            'password' => 'password123',
        ])->assertSessionHasErrors('role');

        // Cannot modify or delete customer via /users
        $this->actingAs($this->admin)->put("/users/{$this->customer->id}", [
            'name' => 'Wrong Scope Edit',
            'email' => $this->customer->email,
            'role' => 'operator',
        ])->assertStatus(404);
    }
}
