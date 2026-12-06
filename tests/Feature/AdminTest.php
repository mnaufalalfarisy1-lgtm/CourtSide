<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Sport;
use App\Models\User;
use App\Models\Venue;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Modul Admin (Naufal): login admin, verifikasi pemilik, kelola pengguna, moderasi lapangan, API token. */
class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $owner;
    private User $renter;
    private Venue $venue;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, MasterDataSeeder::class]);

        $this->admin  = $this->makeUser('admin', 'admin@t.test');
        $this->owner  = $this->makeUser('owner', 'owner@t.test');
        $this->renter = $this->makeUser('renter', 'renter@t.test');

        $this->venue = Venue::create([
            'owner_id' => $this->owner->id, 'sport_id' => Sport::first()->id,
            'name' => 'GOR Uji', 'slug' => 'gor-uji', 'address' => 'Jl. Uji 1', 'city' => 'Bandung',
            'price_per_hour' => 100000, 'open_time' => '08:00:00', 'close_time' => '22:00:00', 'status' => 'active',
        ]);
    }

    private function makeUser(string $role, string $email, string $status = 'active'): User
    {
        return User::create([
            'role_id' => Role::where('name', $role)->value('id'),
            'name' => ucfirst($role) . ' ' . $email, 'email' => $email, 'password' => 'password', 'status' => $status,
        ]);
    }

    /** Keluar dari pengguna hasil actingAs() dan kembali memakai guard web (API admin memakai guard sanctum). */
    private function signOut(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
        $this->flushSession();
    }

    // ---------------------------------------------------------- login & akses halaman

    public function test_admin_logs_in_on_admin_page_and_lands_on_dashboard(): void
    {
        $this->get(route('login.admin'))->assertOk()->assertSee('Masuk sebagai Admin');

        $this->post(route('login.admin.attempt'), ['email' => 'admin@t.test', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_admin_cannot_use_renter_login_page(): void
    {
        $this->post(route('login.renter.attempt'), ['email' => 'admin@t.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_home_redirects_admin_to_dashboard(): void
    {
        $this->actingAs($this->admin)->get('/')->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_pages_render_for_admin_only(): void
    {
        foreach (['admin.dashboard', 'admin.users', 'admin.venues'] as $name) {
            $this->actingAs($this->admin)->get(route($name))->assertOk();
            $this->actingAs($this->owner)->get(route($name))->assertForbidden();
            $this->actingAs($this->renter)->get(route($name))->assertForbidden();
        }

        $this->signOut();
        $this->get(route('admin.users'))->assertRedirect(route('login.admin'));
    }

    // ---------------------------------------------------------- verifikasi pemilik

    public function test_pending_owner_cannot_login_until_verified(): void
    {
        $pending = $this->makeUser('owner', 'baru@t.test', 'pending');

        $this->post(route('login.owner.attempt'), ['email' => 'baru@t.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->admin)->patchJson("/api/admin/users/{$pending->id}/verify")
            ->assertOk()->assertJsonPath('data.status', 'active');
        $this->assertNotNull($pending->fresh()->verified_at);

        $this->signOut();
        $this->post(route('login.owner.attempt'), ['email' => 'baru@t.test', 'password' => 'password'])
            ->assertRedirect(route('owner.venues.index'));
    }

    // ---------------------------------------------------------- API pengguna

    public function test_user_api_requires_admin(): void
    {
        $this->getJson('/api/admin/users')->assertUnauthorized();
        $this->actingAs($this->renter)->getJson('/api/admin/users')->assertForbidden();
        $this->actingAs($this->admin)->getJson('/api/admin/users')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_admin_can_create_update_and_filter_users(): void
    {
        $this->actingAs($this->admin);

        $this->postJson('/api/admin/users', [
            'name' => 'Baru', 'email' => 'baru2@t.test', 'password' => 'rahasia123',
            'role_id' => Role::where('name', 'renter')->value('id'), 'status' => 'active',
        ])->assertCreated();

        $this->getJson('/api/admin/users?role=renter')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/admin/users?search=baru2')->assertOk()->assertJsonCount(1, 'data');

        $id = User::where('email', 'baru2@t.test')->value('id');
        $this->patchJson("/api/admin/users/{$id}", ['name' => 'Nama Ubah'])->assertOk()->assertJsonPath('data.name', 'Nama Ubah');
    }

    public function test_suspended_user_is_kicked_from_other_modules(): void
    {
        $this->actingAs($this->admin)->patchJson("/api/admin/users/{$this->renter->id}/status", ['status' => 'suspended'])->assertOk();

        $this->signOut();
        $this->actingAs($this->renter->fresh())->get(route('bookings.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_cannot_lock_own_account(): void
    {
        $this->actingAs($this->admin)->patchJson("/api/admin/users/{$this->admin->id}/status", ['status' => 'suspended'])
            ->assertUnprocessable();
        $this->actingAs($this->admin)->deleteJson("/api/admin/users/{$this->admin->id}")->assertUnprocessable();
    }

    public function test_delete_user_is_refused_when_user_still_has_data(): void
    {
        $this->actingAs($this->admin)->deleteJson("/api/admin/users/{$this->owner->id}")->assertStatus(409);
        $this->assertNotSoftDeleted($this->owner);

        $this->actingAs($this->admin)->deleteJson("/api/admin/users/{$this->renter->id}")->assertOk();
        $this->assertSoftDeleted($this->renter);
    }

    // ---------------------------------------------------------- moderasi lapangan

    public function test_blocking_requires_reason_and_hides_venue_from_catalog(): void
    {
        $this->actingAs($this->admin);

        $this->patchJson("/api/admin/venues/{$this->venue->id}/status", ['status' => 'blocked'])
            ->assertUnprocessable()->assertJsonValidationErrors('note');

        $this->patchJson("/api/admin/venues/{$this->venue->id}/status", ['status' => 'blocked', 'note' => 'Foto tidak sesuai kondisi asli.'])
            ->assertOk()->assertJsonPath('data.status', 'blocked');

        $fresh = $this->venue->fresh();
        $this->assertSame($this->admin->id, $fresh->moderated_by);
        $this->assertSame('Foto tidak sesuai kondisi asli.', $fresh->moderation_note);

        // katalog penyewa tidak menampilkannya lagi
        $this->signOut();
        $this->get(route('venues.index'))->assertOk()->assertDontSee('GOR Uji');

        // pemilik melihat alasan blokir dan tidak bisa mengaktifkannya sendiri
        $this->actingAs($this->owner)->get(route('owner.venues.show', $this->venue))->assertOk()->assertSee('Foto tidak sesuai kondisi asli.');
        $this->actingAs($this->owner)->patch(route('owner.venues.toggle', $this->venue));
        $this->assertSame('blocked', $this->venue->fresh()->status);
    }

    public function test_unblocking_clears_moderation_note(): void
    {
        $this->venue->update(['status' => 'blocked', 'moderation_note' => 'x alasan', 'moderated_by' => $this->admin->id, 'moderated_at' => now()]);

        $this->actingAs($this->admin)->patchJson("/api/admin/venues/{$this->venue->id}/status", ['status' => 'active'])->assertOk();

        $fresh = $this->venue->fresh();
        $this->assertSame('active', $fresh->status);
        $this->assertNull($fresh->moderation_note);
    }

    public function test_admin_can_edit_delete_and_restore_venue(): void
    {
        $this->actingAs($this->admin);

        $this->patchJson("/api/admin/venues/{$this->venue->id}", ['description' => 'Deskripsi dibersihkan'])
            ->assertOk()->assertJsonPath('data.description', 'Deskripsi dibersihkan');

        $this->patchJson("/api/admin/venues/{$this->venue->id}", ['open_time' => '23:00', 'close_time' => '09:00'])
            ->assertUnprocessable()->assertJsonValidationErrors('close_time');

        $this->deleteJson("/api/admin/venues/{$this->venue->id}")->assertOk();
        $this->assertSoftDeleted($this->venue);
        $this->getJson('/api/admin/venues?trashed=1')->assertOk()->assertJsonCount(1, 'data');

        $this->postJson("/api/admin/venues/{$this->venue->id}/restore")->assertOk();
        $this->assertNull($this->venue->fresh()->deleted_at);
    }

    public function test_dashboard_api_summary(): void
    {
        $this->makeUser('owner', 'pending@t.test', 'pending');

        $this->actingAs($this->admin)->getJson('/api/admin/dashboard')->assertOk()
            ->assertJsonPath('data.totals.users', 4)
            ->assertJsonPath('data.totals.pending_owners', 1)
            ->assertJsonPath('data.modules.venues', 1);
    }

    // ---------------------------------------------------------- API token (Sanctum)

    public function test_api_login_returns_token_that_works_for_me_and_logout(): void
    {
        $login = $this->postJson('/api/login', ['email' => 'admin@t.test', 'password' => 'password'])->assertOk();
        $token = $login->json('token');
        $this->assertNotEmpty($token);

        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('data.email', 'admin@t.test');
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_api_register_owner_is_pending_without_token(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Owner API', 'email' => 'api@t.test', 'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123', 'role' => 'owner',
        ])->assertCreated()->assertJsonMissingPath('token');

        $this->assertSame('pending', User::where('email', 'api@t.test')->value('status'));
    }
}
