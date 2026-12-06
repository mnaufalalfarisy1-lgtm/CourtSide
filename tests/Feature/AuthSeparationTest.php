<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Login Penyewa dan Pemilik Lapangan terpisah. */
class AuthSeparationTest extends TestCase
{
    use RefreshDatabase;

    private User $renter;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, MasterDataSeeder::class]);

        $this->renter = $this->makeUser('renter', 'renter@t.test');
        $this->owner = $this->makeUser('owner', 'owner@t.test');
    }

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'role_id' => Role::where('name', $role)->value('id'),
            'name' => ucfirst($role), 'email' => $email, 'password' => 'password', 'status' => 'active',
        ]);
    }

    public function test_login_pages_render(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Penyewa')->assertSee('Pemilik Lapangan');
        $this->get(route('login.renter'))->assertOk()->assertSee('Masuk sebagai Penyewa');
        $this->get(route('login.owner'))->assertOk()->assertSee('Masuk sebagai Pemilik Lapangan');
    }

    public function test_owner_logs_in_on_owner_page_and_lands_on_dashboard(): void
    {
        $this->post(route('login.owner.attempt'), ['email' => 'owner@t.test', 'password' => 'password'])
            ->assertRedirect(route('owner.venues.index'));
        $this->assertAuthenticatedAs($this->owner);
    }

    public function test_renter_logs_in_on_renter_page_and_lands_on_catalog(): void
    {
        $this->post(route('login.renter.attempt'), ['email' => 'renter@t.test', 'password' => 'password'])
            ->assertRedirect(route('venues.index'));
        $this->assertAuthenticatedAs($this->renter);
    }

    public function test_renter_cannot_use_owner_login_and_vice_versa(): void
    {
        $this->post(route('login.owner.attempt'), ['email' => 'renter@t.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.renter.attempt'), ['email' => 'owner@t.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_wrong_password_and_inactive_account_are_rejected(): void
    {
        $this->post(route('login.owner.attempt'), ['email' => 'owner@t.test', 'password' => 'salah'])
            ->assertSessionHasErrors('email');

        $this->owner->update(['status' => 'suspended']);
        $this->post(route('login.owner.attempt'), ['email' => 'owner@t.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_sent_to_the_right_login_page(): void
    {
        $this->get(route('owner.venues.index'))->assertRedirect(route('login.owner'));
        $this->get(route('bookings.index'))->assertRedirect(route('login.renter'));
        $this->get(route('communities.index'))->assertRedirect(route('login.renter'));
    }

    public function test_roles_cannot_enter_each_others_area(): void
    {
        $this->actingAs($this->renter)->get(route('owner.venues.index'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('bookings.index'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('communities.index'))->assertForbidden();
    }

    public function test_register_creates_account_with_the_right_role(): void
    {
        $payload = ['name' => 'Budi', 'email' => 'budi@t.test', 'phone' => '081234567890', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];

        // Pemilik baru berstatus pending: tidak langsung login, menunggu verifikasi admin.
        $this->post(route('register.owner.store'), $payload)->assertRedirect(route('login.owner'));
        $budi = User::where('email', 'budi@t.test')->first();
        $this->assertTrue($budi->hasRole('owner'));
        $this->assertSame('pending', $budi->status);
        $this->assertGuest();

        $this->post(route('register.renter.store'), ['email' => 'sari@t.test', 'name' => 'Sari'] + $payload)
            ->assertRedirect(route('venues.index'));
        $this->assertTrue(User::where('email', 'sari@t.test')->first()->hasRole('renter'));
    }

    public function test_register_validates_input(): void
    {
        $this->post(route('register.renter.store'), ['name' => '', 'email' => 'renter@t.test', 'password' => 'pendek', 'password_confirmation' => 'beda'])
            ->assertSessionHasErrors(['name', 'email', 'password']);
    }

    public function test_logout_works_for_owner(): void
    {
        $this->actingAs($this->owner)->post(route('logout'))->assertRedirect(route('venues.index'));
        $this->assertGuest();
    }
}
