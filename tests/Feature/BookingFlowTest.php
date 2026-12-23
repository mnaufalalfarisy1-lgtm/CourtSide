<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Review;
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

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $renter;
    private User $renter2;
    private User $owner;
    private Venue $venue;
    private string $tomorrow;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-23 10:00:00'));
        $this->tomorrow = '2026-11-24';

        $this->seed([RoleSeeder::class, MasterDataSeeder::class]);

        $this->renter = $this->makeUser('renter', 'renter@t.test');
        $this->renter2 = $this->makeUser('renter', 'renter2@t.test');
        $this->owner = $this->makeUser('owner', 'owner@t.test');

        $this->venue = Venue::create([
            'owner_id' => $this->owner->id,
            'sport_id' => Sport::where('name', 'Futsal')->value('id'),
            'name' => 'Arena Uji', 'slug' => 'arena-uji', 'address' => 'Jl. Uji 1', 'city' => 'Bandung',
            'price_per_hour' => 100000, 'open_time' => '08:00:00', 'close_time' => '22:00:00', 'status' => 'active',
        ]);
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
            'name' => ucfirst($role) . ' ' . $email, 'email' => $email,
            'password' => 'password', 'status' => 'active',
        ]);
    }

    private function book(array $slots = ['19:00', '20:00'], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->renter)->post(route('bookings.store', $this->venue->slug), [
            'date' => $this->tomorrow, 'slots' => $slots,
        ]);
    }

    public function test_public_catalog_and_detail_render(): void
    {
        $this->get(route('venues.index'))->assertOk()->assertSee('Arena Uji');
        $this->get(route('venues.index', ['q' => 'tidak-ada']))->assertOk()->assertSee('Belum ada lapangan');
        $this->get(route('venues.show', ['venue' => 'arena-uji', 'date' => $this->tomorrow]))
            ->assertOk()->assertSee('Masuk untuk memesan')->assertSee('19:00');
        $this->get(route('login'))->assertOk();
    }

    public function test_catalog_filters_by_sport_price_and_sort(): void
    {
        Venue::create([
            'owner_id' => $this->owner->id, 'sport_id' => Sport::where('name', 'Basket')->value('id'),
            'name' => 'Basket Mahal', 'slug' => 'basket-mahal', 'address' => 'x', 'city' => 'Jakarta', 'price_per_hour' => 500000,
        ]);

        $this->get(route('venues.index', ['sport_id' => Sport::where('name', 'Basket')->value('id')]))
            ->assertOk()->assertSee('Basket Mahal')->assertDontSee('Arena Uji');
        $this->get(route('venues.index', ['max_price' => 200000, 'sort' => 'price_asc']))
            ->assertOk()->assertSee('Arena Uji')->assertDontSee('Basket Mahal');
    }

    public function test_guest_and_wrong_role_cannot_book(): void
    {
        $this->post(route('bookings.store', $this->venue->slug), ['date' => $this->tomorrow, 'slots' => ['19:00']])
            ->assertRedirect(route('login.renter'));
        $this->actingAs($this->owner)->get(route('bookings.index'))->assertForbidden();
        $this->actingAs($this->renter)->get(route('owner.bookings.index'))->assertForbidden();
    }

    public function test_full_flow_book_pay_confirm_complete_review(): void
    {
        $this->book()->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();

        $this->assertSame('waiting_payment', $booking->status);
        $this->assertEquals(200000, $booking->total_price);
        $this->assertSame('19:00:00', $booking->start_time);
        $this->assertSame('21:00:00', $booking->end_time);
        $this->assertMatchesRegularExpression('/^CS-20261123-0001$/', $booking->code);

        $this->actingAs($this->renter)->get(route('bookings.show', $booking->code))
            ->assertOk()->assertSee('Bayar Sekarang')->assertSee('Rp 200.000');
        $this->actingAs($this->renter)->get(route('bookings.index'))->assertOk()->assertSee($booking->code);

        // bayar (simulasi)
        $this->actingAs($this->renter)->post(route('bookings.pay', $booking->code), ['method' => 'transfer'])
            ->assertRedirect(route('bookings.show', $booking->code));
        $booking->refresh();
        $this->assertSame('waiting_confirmation', $booking->status);
        $this->assertSame('paid', $booking->payment_status);

        // pemilik menerima
        $this->actingAs($this->owner)->get(route('owner.bookings.index'))->assertOk()->assertSee($booking->code)->assertSee('Terima');
        $this->actingAs($this->owner)->post(route('owner.bookings.confirm', $booking->code))->assertSessionHas('success');
        $this->assertSame('confirmed', $booking->refresh()->status);

        // waktu main lewat -> selesai -> ulasan
        Carbon::setTestNow(Carbon::parse('2026-11-24 21:30:00'));
        $this->actingAs($this->renter)->get(route('bookings.show', $booking->code))->assertOk()->assertSee('Beri Ulasan');
        $this->assertSame('completed', $booking->refresh()->status);

        $this->actingAs($this->renter)->post(route('reviews.store', $booking->code), ['rating' => 5, 'comment' => 'Mantap'])
            ->assertRedirect(route('bookings.show', $booking->code));
        $this->assertSame(1, Review::count());

        // ulasan kedua ditolak
        $this->actingAs($this->renter)->post(route('reviews.store', $booking->code), ['rating' => 1])->assertSessionHas('error');
        $this->assertSame(1, Review::count());

        $this->get(route('venues.show', 'arena-uji'))->assertOk()->assertSee('Mantap');
    }

    public function test_double_booking_and_blocked_schedule_are_rejected(): void
    {
        $this->book(['19:00', '20:00'])->assertSessionHasNoErrors();

        $this->book(['20:00', '21:00'], $this->renter2)->assertSessionHas('error');
        $this->assertSame(1, Booking::count());

        VenueBlock::create(['venue_id' => $this->venue->id, 'block_date' => $this->tomorrow, 'start_time' => '10:00:00', 'end_time' => '12:00:00']);
        $this->book(['11:00'], $this->renter2)->assertSessionHas('error');
        $this->assertSame(1, Booking::count());

        // slot bersebelahan boleh
        $this->book(['21:00'], $this->renter2)->assertSessionHasNoErrors();
        $this->assertSame(2, Booking::count());
    }

    public function test_validation_rejects_gaps_too_many_hours_and_past_dates(): void
    {
        $this->book(['09:00', '11:00'])->assertSessionHas('error');
        $this->book(['09:00', '10:00', '11:00', '12:00', '13:00'])->assertSessionHasErrors('slots');
        $this->actingAs($this->renter)->post(route('bookings.store', $this->venue->slug), ['date' => '2026-11-20', 'slots' => ['19:00']])
            ->assertSessionHas('error');
        $this->actingAs($this->renter)->post(route('bookings.store', $this->venue->slug), ['slots' => ['19:00']])
            ->assertSessionHasErrors('date');
        $this->assertSame(0, Booking::count());
    }

    public function test_unpaid_booking_expires_and_frees_slot(): void
    {
        $this->book(['19:00']);
        $booking = Booking::firstOrFail();

        Carbon::setTestNow(Carbon::parse('2026-11-23 10:31:00'));
        $this->actingAs($this->renter)->get(route('bookings.show', $booking->code))->assertOk()->assertSee('Batas waktu pembayaran habis');
        $this->assertSame('cancelled', $booking->refresh()->status);

        $this->book(['19:00'], $this->renter2)->assertSessionHasNoErrors();
        $this->assertSame(2, Booking::count());
    }

    public function test_cancel_refunds_paid_booking_and_blocks_late_cancel_of_confirmed(): void
    {
        $this->book(['19:00']);
        $booking = Booking::firstOrFail();
        $this->actingAs($this->renter)->post(route('bookings.pay', $booking->code), ['method' => 'ewallet']);

        $this->actingAs($this->renter)->delete(route('bookings.destroy', $booking->code), ['reason' => 'Berhalangan'])->assertSessionHas('success');
        $booking->refresh();
        $this->assertSame('cancelled', $booking->status);
        $this->assertSame('refunded', $booking->payment_status);
        $this->assertSame('Berhalangan', $booking->cancel_reason);

        // booking terkonfirmasi < 6 jam sebelum main tidak boleh dibatalkan
        $second = $this->actingAs($this->renter2)->post(route('bookings.store', $this->venue->slug), ['date' => '2026-11-23', 'slots' => ['14:00']]);
        $b2 = Booking::where('user_id', $this->renter2->id)->firstOrFail();
        $this->actingAs($this->renter2)->post(route('bookings.pay', $b2->code), ['method' => 'cash']);
        $this->actingAs($this->owner)->post(route('owner.bookings.confirm', $b2->code));
        $this->actingAs($this->renter2)->delete(route('bookings.destroy', $b2->code))->assertSessionHas('error');
        $this->assertSame('confirmed', $b2->refresh()->status);
    }

    public function test_owner_can_reject_and_only_own_venue(): void
    {
        $this->book(['19:00']);
        $booking = Booking::firstOrFail();
        $this->actingAs($this->renter)->post(route('bookings.pay', $booking->code), ['method' => 'transfer']);

        $otherOwner = $this->makeUser('owner', 'other@t.test');
        $this->actingAs($otherOwner)->post(route('owner.bookings.confirm', $booking->code))->assertNotFound();

        $this->actingAs($this->owner)->post(route('owner.bookings.reject', $booking->code), ['reason' => 'Lapangan penuh'])->assertSessionHas('success');
        $booking->refresh();
        $this->assertSame('cancelled', $booking->status);
        $this->assertSame('refunded', $booking->payment_status);
        $this->assertSame('Lapangan penuh', $booking->cancel_reason);

        // konfirmasi ulang booking yang sudah batal ditolak
        $this->actingAs($this->owner)->post(route('owner.bookings.confirm', $booking->code))->assertSessionHas('error');
    }

    public function test_reschedule_flow(): void
    {
        $this->book(['19:00']);
        $booking = Booking::firstOrFail();

        $this->actingAs($this->renter)->get(route('bookings.edit', $booking->code))->assertOk()->assertSee('Ubah Jadwal');
        $this->actingAs($this->renter)->put(route('bookings.update', $booking->code), ['date' => '2026-11-25', 'slots' => ['10:00', '11:00']])
            ->assertRedirect(route('bookings.show', $booking->code));
        $booking->refresh();
        $this->assertSame('2026-11-25', $booking->booking_date->format('Y-m-d'));
        $this->assertSame('10:00:00', $booking->start_time);
        $this->assertEquals(200000, $booking->total_price);

        // booking yang sudah dibayar hanya boleh durasi sama
        $this->actingAs($this->renter)->post(route('bookings.pay', $booking->code), ['method' => 'transfer']);
        $this->actingAs($this->renter)->put(route('bookings.update', $booking->code), ['date' => '2026-11-25', 'slots' => ['10:00']])
            ->assertSessionHas('error');
    }

    public function test_cash_payment_stays_unpaid_and_cannot_be_refunded(): void
    {
        $this->book(['19:00']);
        $booking = Booking::firstOrFail();

        $this->actingAs($this->renter)->post(route('bookings.pay', $booking->code), ['method' => 'cash'])->assertSessionHas('success');
        $booking->refresh();
        $this->assertSame('waiting_confirmation', $booking->status);
        $this->assertSame('unpaid', $booking->payment_status);
        $this->assertSame('cash', $booking->payment_method);
        $this->assertNull($booking->paid_at);

        // waktu main lewat tanpa konfirmasi: batal, tetapi tidak ditandai refund
        Carbon::setTestNow(Carbon::parse('2026-11-24 23:00:00'));
        $this->actingAs($this->renter)->get(route('bookings.show', $booking->code))->assertOk();
        $booking->refresh();
        $this->assertSame('cancelled', $booking->status);
        $this->assertSame('unpaid', $booking->payment_status);
    }

    public function test_change_payment_method_and_cancel_payment(): void
    {
        $this->book(['19:00']);
        $booking = Booking::firstOrFail();
        $pay = route('bookings.pay', $booking->code);
        $payChange = route('bookings.pay.update', $booking->code);
        $payCancel = route('bookings.pay.cancel', $booking->code);

        // belum bayar: belum bisa ganti / batalkan pembayaran
        $this->actingAs($this->renter)->put($payChange, ['method' => 'ewallet'])->assertSessionHas('error');
        $this->actingAs($this->renter)->delete($payCancel)->assertSessionHas('error');

        // bayar transfer -> lunas, lalu ganti ke cash -> belum dibayar, ganti lagi ke e-wallet -> lunas
        $this->actingAs($this->renter)->post($pay, ['method' => 'transfer']);
        $this->assertSame('paid', $booking->refresh()->payment_status);

        $this->actingAs($this->renter)->put($payChange, ['method' => 'cash'])->assertSessionHas('success');
        $booking->refresh();
        $this->assertSame('cash', $booking->payment_method);
        $this->assertSame('unpaid', $booking->payment_status);

        $this->actingAs($this->renter)->put($payChange, ['method' => 'cash'])->assertSessionHas('error'); // metode sama
        $this->actingAs($this->renter)->put($payChange, ['method' => 'ewallet'])->assertSessionHas('success');
        $this->assertSame('paid', $booking->refresh()->payment_status);

        // batalkan pembayaran: kembali menunggu pembayaran
        $this->actingAs($this->renter)->delete($payCancel)->assertSessionHas('success');
        $booking->refresh();
        $this->assertSame('waiting_payment', $booking->status);
        $this->assertSame('unpaid', $booking->payment_status);
        $this->assertNull($booking->payment_method);
        $this->assertNull($booking->paid_at);

        // bisa bayar lagi
        $this->actingAs($this->renter)->post($pay, ['method' => 'transfer'])->assertSessionHas('success');

        // penyewa lain tidak boleh, dan booking terkonfirmasi tidak bisa diubah
        $this->actingAs($this->renter2)->put($payChange, ['method' => 'cash'])->assertNotFound();
        $this->actingAs($this->owner)->post(route('owner.bookings.confirm', $booking->code));
        $this->actingAs($this->renter)->put($payChange, ['method' => 'cash'])->assertSessionHas('error');
        $this->actingAs($this->renter)->delete($payCancel)->assertSessionHas('error');
        $this->assertSame('confirmed', $booking->refresh()->status);
    }

    public function test_renter_cannot_see_other_renters_booking(): void
    {
        $this->book(['19:00']);
        $booking = Booking::firstOrFail();

        $this->actingAs($this->renter2)->get(route('bookings.show', $booking->code))->assertNotFound();
        $this->actingAs($this->renter2)->delete(route('bookings.destroy', $booking->code))->assertNotFound();
    }

    public function test_demo_login_and_logout(): void
    {
        $this->post(route('login.renter.attempt'), ['email' => 'renter@t.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post(route('login.renter.attempt'), ['email' => 'renter@t.test', 'password' => 'password'])->assertRedirect(route('venues.index'));
        $this->assertAuthenticatedAs($this->renter);
        $this->post(route('logout'))->assertRedirect(route('venues.index'));
        $this->assertGuest();
    }

    public function test_arkan_community_pages_still_render_with_shared_layout(): void
    {
        $this->actingAs($this->renter)->get(route('communities.index'))->assertOk()->assertSee('Booking Saya');
    }

    public function test_every_page_renders_with_demo_seed_data(): void
    {
        $this->seed(\Database\Seeders\DemoDataSeeder::class);

        $renter = User::where('email', 'renter@courtside.test')->firstOrFail();
        $owner = User::where('email', 'owner@courtside.test')->firstOrFail();

        foreach (Venue::all() as $venue) {
            $this->get(route('venues.show', $venue->slug))->assertOk();
        }

        foreach (['all', 'active', 'completed', 'cancelled'] as $tab) {
            $this->actingAs($renter)->get(route('bookings.index', ['tab' => $tab]))->assertOk();
        }
        foreach (Booking::where('user_id', $renter->id)->get() as $b) {
            $this->actingAs($renter)->get(route('bookings.show', $b->code))->assertOk();
        }

        foreach (['pending', 'confirmed', 'history', 'all'] as $tab) {
            $this->actingAs($owner)->get(route('owner.bookings.index', ['tab' => $tab]))->assertOk();
        }
    }
}
