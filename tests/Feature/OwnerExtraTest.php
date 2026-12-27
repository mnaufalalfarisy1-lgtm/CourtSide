<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Equipment;
use App\Models\Role;
use App\Models\Sport;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueBlock;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** CRUD Blokir Jadwal, CRUD Perlengkapan, dan 3 endpoint API pemilik. */
class OwnerExtraTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $other;
    private User $renter;
    private Venue $venue;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-23 10:00:00');
        $this->seed([RoleSeeder::class, MasterDataSeeder::class]);

        $this->owner = $this->makeUser('owner', 'o@t.test');
        $this->other = $this->makeUser('owner', 'x@t.test');
        $this->renter = $this->makeUser('renter', 'r@t.test');
        $this->venue = Venue::create([
            'owner_id' => $this->owner->id, 'sport_id' => Sport::value('id'), 'name' => 'Arena', 'slug' => 'arena',
            'address' => 'Jl. Uji', 'city' => 'Bandung', 'price_per_hour' => 100000,
            'open_time' => '08:00:00', 'close_time' => '22:00:00', 'status' => 'active',
        ]);
    }

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'role_id' => Role::where('name', $role)->value('id'),
            'name' => $email, 'email' => $email, 'password' => 'password', 'status' => 'active',
        ]);
    }

    private function booking(): Booking
    {
        return Booking::create([
            'code' => 'CS-TEST-1', 'user_id' => $this->renter->id, 'venue_id' => $this->venue->id,
            'booking_date' => '2026-11-24', 'start_time' => '10:00:00', 'end_time' => '11:00:00',
            'price_per_hour' => 100000, 'total_price' => 100000,
            'payment_status' => 'paid', 'payment_method' => 'transfer', 'status' => 'waiting_confirmation',
        ]);
    }

    public function test_crud_blokir(): void
    {
        $this->actingAs($this->owner);
        $data = ['venue_id' => $this->venue->id, 'block_date' => '2026-11-24', 'start_time' => '13:00', 'end_time' => '15:00'];

        $this->get('/pemilik/blokir/create')->assertOk();
        $this->post('/pemilik/blokir', $data)->assertRedirect('/pemilik/blokir');
        $block = VenueBlock::firstOrFail();
        $this->get('/pemilik/blokir')->assertOk()->assertSee('13:00');
        $this->get("/pemilik/blokir/{$block->id}/edit")->assertOk();
        $this->put("/pemilik/blokir/{$block->id}", ['end_time' => '16:00'] + $data)->assertSessionHasNoErrors();
        $this->assertSame('16:00:00', $block->fresh()->end_time);
        $this->post('/pemilik/blokir', $data)->assertSessionHasErrors('start_time');
        $this->booking();
        $this->post('/pemilik/blokir', ['start_time' => '10:00', 'end_time' => '11:00'] + $data)->assertSessionHasErrors('start_time');

        $this->actingAs($this->other)->delete("/pemilik/blokir/{$block->id}")->assertForbidden();
        $this->post('/pemilik/blokir', $data)->assertNotFound();
        $this->actingAs($this->owner)->delete("/pemilik/blokir/{$block->id}");
        $this->assertDatabaseCount('venue_blocks', 0);
    }

    public function test_crud_perlengkapan(): void
    {
        $this->actingAs($this->owner);
        $data = ['venue_id' => $this->venue->id, 'name' => 'Rompi', 'price' => 5000, 'stock' => 10, 'is_available' => '1'];

        $this->get('/pemilik/perlengkapan/create')->assertOk();
        $this->post('/pemilik/perlengkapan', $data)->assertRedirect('/pemilik/perlengkapan');
        $item = Equipment::firstOrFail();
        $this->get('/pemilik/perlengkapan')->assertOk()->assertSee('Rompi');
        $this->get("/pemilik/perlengkapan/{$item->id}/edit")->assertOk();
        $this->put("/pemilik/perlengkapan/{$item->id}", ['stock' => 8] + $data);
        $this->assertSame(8, $item->fresh()->stock);

        $this->actingAs($this->other)->put("/pemilik/perlengkapan/{$item->id}", $data)->assertForbidden();
        $this->actingAs($this->renter)->get('/pemilik/perlengkapan')->assertForbidden();
        $this->actingAs($this->owner)->delete("/pemilik/perlengkapan/{$item->id}");
        $this->assertDatabaseCount('equipment', 0);
    }

    public function test_endpoint_owner(): void
    {
        $this->booking();
        Sanctum::actingAs($this->owner);

        $this->getJson("/api/owner/venues/{$this->venue->id}/availability?date=2026-11-24")
            ->assertOk()->assertJsonPath('slots.2.status', 'booked')->assertJsonPath('slots.0.status', 'available');
        $this->patchJson('/api/owner/bookings/CS-TEST-1/status', ['status' => 'confirmed'])
            ->assertOk()->assertJsonPath('data.status', 'confirmed');
        $this->patchJson('/api/owner/bookings/CS-TEST-1/status', ['status' => 'confirmed'])->assertStatus(422);
        $this->getJson('/api/owner/reports/revenue')
            ->assertOk()->assertJsonPath('total_revenue', 100000)->assertJsonPath('total_bookings', 1);

        Sanctum::actingAs($this->other);
        $this->getJson("/api/owner/venues/{$this->venue->id}/availability")->assertForbidden();
        $this->patchJson('/api/owner/bookings/CS-TEST-1/status', ['status' => 'cancelled'])->assertNotFound();
        $this->getJson('/api/owner/reports/revenue')->assertJsonPath('total_bookings', 0);

        Sanctum::actingAs($this->renter);
        $this->getJson('/api/owner/reports/revenue')->assertForbidden();
    }
}
