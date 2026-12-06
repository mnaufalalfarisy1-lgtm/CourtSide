<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\Role;
use App\Models\Sport;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueBlock;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** [BAGJA] CRUD Lapangan: Create, Read, Update, Delete + blokir jadwal. */
class OwnerVenueTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $other;
    private User $renter;
    private Venue $venue;
    private string $tomorrow = '2026-11-24';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-23 10:00:00'));
        $this->seed([RoleSeeder::class, MasterDataSeeder::class]);

        $this->owner = $this->makeUser('owner', 'owner@t.test');
        $this->other = $this->makeUser('owner', 'other@t.test');
        $this->renter = $this->makeUser('renter', 'renter@t.test');
        $this->venue = $this->makeVenue($this->owner, 'Arena Uji', 'arena-uji');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'role_id' => Role::where('name', $role)->value('id'),
            'name' => ucfirst($role) . ' ' . $email, 'email' => $email, 'password' => 'password', 'status' => 'active',
        ]);
    }

    private function makeVenue(User $owner, string $name, string $slug): Venue
    {
        return Venue::create([
            'owner_id' => $owner->id, 'sport_id' => Sport::where('name', 'Futsal')->value('id'),
            'name' => $name, 'slug' => $slug, 'address' => 'Jl. Uji 1', 'city' => 'Bandung',
            'price_per_hour' => 100000, 'open_time' => '08:00:00', 'close_time' => '22:00:00', 'status' => 'active',
        ]);
    }

    private function makeBooking(string $status = 'waiting_confirmation', string $start = '19:00:00', string $end = '20:00:00'): Booking
    {
        return Booking::create([
            'code' => 'CS-T-' . random_int(1000, 9999), 'user_id' => $this->renter->id, 'venue_id' => $this->venue->id,
            'booking_date' => $this->tomorrow, 'start_time' => $start, 'end_time' => $end,
            'price_per_hour' => 100000, 'total_price' => 100000, 'payment_status' => 'paid', 'status' => $status,
        ]);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Lapangan Baru', 'sport_id' => Sport::where('name', 'Basket')->value('id'),
            'description' => 'Deskripsi', 'address' => 'Jl. Baru 2', 'city' => 'Jakarta',
            'price_per_hour' => 250000, 'open_time' => '09:00', 'close_time' => '21:00', 'status' => 'active',
            'facilities' => [Facility::where('name', 'Parkir')->value('id'), Facility::where('name', 'Toilet')->value('id')],
        ], $override);
    }

    // ---------------- READ ----------------

    public function test_index_lists_only_my_venues_with_search_and_filter(): void
    {
        $this->makeVenue($this->other, 'Punya Orang Lain', 'punya-orang-lain');
        $this->makeVenue($this->owner, 'Basket Saya', 'basket-saya')->update(['sport_id' => Sport::where('name', 'Basket')->value('id')]);

        $this->actingAs($this->owner)->get(route('owner.venues.index'))
            ->assertOk()->assertSee('Arena Uji')->assertSee('Basket Saya')->assertDontSee('Punya Orang Lain');

        $this->actingAs($this->owner)->get(route('owner.venues.index', ['q' => 'Basket']))
            ->assertOk()->assertSee('Basket Saya')->assertDontSee('Arena Uji');

        $this->actingAs($this->owner)->get(route('owner.venues.index', ['sport_id' => Sport::where('name', 'Futsal')->value('id')]))
            ->assertOk()->assertSee('Arena Uji')->assertDontSee('Basket Saya');
    }

    public function test_show_displays_detail_and_slots(): void
    {
        VenueBlock::create(['venue_id' => $this->venue->id, 'block_date' => $this->tomorrow, 'start_time' => '08:00', 'end_time' => '10:00', 'reason' => 'Perawatan lantai']);

        $this->actingAs($this->owner)->get(route('owner.venues.show', ['venue' => $this->venue->id, 'date' => $this->tomorrow]))
            ->assertOk()->assertSee('Arena Uji')->assertSee('08:00–09:00')->assertSee('Ditutup')->assertSee('Perawatan lantai');
    }

    public function test_other_owner_cannot_view_or_change_my_venue(): void
    {
        $as = $this->actingAs($this->other);
        $as->get(route('owner.venues.show', $this->venue))->assertForbidden();
        $as->get(route('owner.venues.edit', $this->venue))->assertForbidden();
        $as->put(route('owner.venues.update', $this->venue), $this->payload())->assertForbidden();
        $as->delete(route('owner.venues.destroy', $this->venue))->assertForbidden();
        $as->patch(route('owner.venues.toggle', $this->venue))->assertForbidden();
        $this->assertDatabaseHas('venues', ['id' => $this->venue->id, 'name' => 'Arena Uji', 'deleted_at' => null]);
    }

    // ---------------- CREATE ----------------

    public function test_owner_can_create_venue_with_facilities_and_unique_slug(): void
    {
        $this->actingAs($this->owner)->get(route('owner.venues.create'))->assertOk()->assertSee('Parkir');

        $this->actingAs($this->owner)->post(route('owner.venues.store'), $this->payload(['name' => 'Arena Uji']))->assertRedirect();

        $new = Venue::where('owner_id', $this->owner->id)->where('slug', 'arena-uji-2')->first();
        $this->assertNotNull($new);
        $this->assertSame($this->owner->id, $new->owner_id);
        $this->assertCount(2, $new->facilities);
        $this->assertSame('active', $new->status);
    }

    public function test_create_validates_input(): void
    {
        $this->actingAs($this->owner)->post(route('owner.venues.store'), $this->payload([
            'name' => '', 'price_per_hour' => 'abc', 'open_time' => '22:00', 'close_time' => '08:00', 'sport_id' => 9999,
        ]))->assertSessionHasErrors(['name', 'price_per_hour', 'close_time', 'sport_id']);

        $this->assertSame(1, Venue::count());
    }

    public function test_renter_cannot_create_venue(): void
    {
        $this->actingAs($this->renter)->post(route('owner.venues.store'), $this->payload())->assertForbidden();
        $this->assertSame(1, Venue::count());
    }

    // ---------------- UPDATE ----------------

    public function test_owner_can_update_venue(): void
    {
        $this->actingAs($this->owner)->get(route('owner.venues.edit', $this->venue))->assertOk()->assertSee('Arena Uji');

        $this->actingAs($this->owner)->put(route('owner.venues.update', $this->venue), $this->payload(['name' => 'Arena Baru', 'price_per_hour' => 175000]))
            ->assertRedirect(route('owner.venues.show', $this->venue));

        $fresh = $this->venue->fresh();
        $this->assertSame('Arena Baru', $fresh->name);
        $this->assertSame('arena-uji', $fresh->slug); // slug stabil agar URL katalog tidak berubah
        $this->assertEquals(175000, (int) $fresh->price_per_hour);
        $this->assertSame('09:00:00', $fresh->open_time);
    }

    public function test_hours_cannot_exclude_an_active_booking(): void
    {
        $this->makeBooking('confirmed', '19:00:00', '21:00:00');

        $this->actingAs($this->owner)->put(route('owner.venues.update', $this->venue), $this->payload(['open_time' => '08:00', 'close_time' => '20:00']))
            ->assertSessionHasErrors('open_time');
        $this->assertSame('22:00:00', $this->venue->fresh()->close_time);
    }

    public function test_toggle_status(): void
    {
        $this->actingAs($this->owner)->patch(route('owner.venues.toggle', $this->venue))->assertRedirect();
        $this->assertSame('inactive', $this->venue->fresh()->status);
        $this->actingAs($this->owner)->patch(route('owner.venues.toggle', $this->venue));
        $this->assertSame('active', $this->venue->fresh()->status);
    }

    public function test_blocked_venue_cannot_be_reactivated_by_owner(): void
    {
        $this->venue->update(['status' => 'blocked']);

        $this->actingAs($this->owner)->patch(route('owner.venues.toggle', $this->venue))->assertSessionHas('error');
        $this->actingAs($this->owner)->put(route('owner.venues.update', $this->venue), $this->payload(['status' => 'active']));
        $this->assertSame('blocked', $this->venue->fresh()->status);
    }

    public function test_inactive_venue_is_hidden_from_public_catalog(): void
    {
        $this->get(route('venues.index'))->assertSee('Arena Uji');
        $this->venue->update(['status' => 'inactive']);
        $this->get(route('venues.index'))->assertDontSee('Arena Uji');
    }

    // ---------------- DELETE ----------------

    public function test_owner_can_delete_venue_without_active_bookings_and_history_is_kept(): void
    {
        $done = $this->makeBooking('completed');

        $this->actingAs($this->owner)->delete(route('owner.venues.destroy', $this->venue))->assertRedirect(route('owner.venues.index'));

        $this->assertSoftDeleted('venues', ['id' => $this->venue->id]);
        $this->assertDatabaseHas('bookings', ['id' => $done->id]);
        $this->flushSession(); // buang pesan flash "…dihapus" yang memuat nama lapangan
        $this->get(route('venues.index'))->assertDontSee('Arena Uji');
    }

    public function test_cannot_delete_venue_with_active_booking(): void
    {
        $this->makeBooking('waiting_confirmation');

        $this->actingAs($this->owner)->delete(route('owner.venues.destroy', $this->venue))->assertSessionHas('error');
        $this->assertDatabaseHas('venues', ['id' => $this->venue->id, 'deleted_at' => null]);
    }

    // ---------------- BLOKIR JADWAL ----------------

    public function test_owner_can_block_and_unblock_schedule(): void
    {
        $this->actingAs($this->owner)->post(route('owner.venues.blocks.store', $this->venue), [
            'block_date' => $this->tomorrow, 'start_time' => '10:00', 'end_time' => '12:00', 'reason' => 'Perawatan',
        ])->assertRedirect();

        $block = VenueBlock::firstOrFail();
        $this->assertSame('Perawatan', $block->reason);

        $this->actingAs($this->owner)->delete(route('owner.venues.blocks.destroy', [$this->venue, $block]))->assertRedirect();
        $this->assertSame(0, VenueBlock::count());
    }

    public function test_block_validates_and_rejects_conflicts(): void
    {
        $this->makeBooking('confirmed', '19:00:00', '21:00:00');

        $this->actingAs($this->owner)->post(route('owner.venues.blocks.store', $this->venue), [
            'block_date' => $this->tomorrow, 'start_time' => '20:00', 'end_time' => '22:00',
        ])->assertSessionHasErrors('start_time');

        $this->actingAs($this->owner)->post(route('owner.venues.blocks.store', $this->venue), [
            'block_date' => '2026-11-01', 'start_time' => '10:00', 'end_time' => '09:00',
        ])->assertSessionHasErrors(['block_date', 'end_time']);

        $this->assertSame(0, VenueBlock::count());
    }

    public function test_blocked_hours_are_not_bookable_in_slots(): void
    {
        $this->actingAs($this->owner)->post(route('owner.venues.blocks.store', $this->venue), [
            'block_date' => $this->tomorrow, 'start_time' => '10:00', 'end_time' => '11:00',
        ]);

        $slots = collect(app(\App\Services\BookingService::class)->slotsFor($this->venue->fresh(), $this->tomorrow));
        $this->assertFalse($slots->firstWhere('start', '10:00')['available']);
        $this->assertTrue($slots->firstWhere('start', '11:00')['available']);
    }

    // ---------------- PESANAN MASUK (kontrak dengan Baggas) ----------------

    public function test_owner_can_confirm_incoming_booking(): void
    {
        $booking = $this->makeBooking('waiting_confirmation');

        $this->actingAs($this->owner)->post(route('owner.bookings.confirm', $booking->code))->assertSessionHas('success');
        $this->assertSame('confirmed', $booking->fresh()->status);
    }
}
