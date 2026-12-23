@extends('layouts.app')

@section('title', 'Booking ' . $booking->code . ' - Courtside')

@section('content')
@php
    use App\Support\Format;
    $steps = ['waiting_payment' => 'Menunggu Pembayaran', 'waiting_confirmation' => 'Menunggu Konfirmasi', 'confirmed' => 'Dikonfirmasi', 'completed' => 'Selesai'];
    $order = array_keys($steps);
    $currentIndex = array_search($booking->status, $order, true);
@endphp

<a href="{{ route('bookings.index') }}" class="btn btn-sm btn-outline-secondary mb-3">&larr; Kembali ke Booking Saya</a>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <div class="small text-muted font-monospace">{{ $booking->code }}</div>
                        <h3 class="fw-bold mb-1">{{ $booking->venue->name ?? 'Lapangan' }}</h3>
                        <div class="text-muted small">{{ $booking->venue->address ?? '' }}{{ $booking->venue ? ', ' . $booking->venue->city : '' }}</div>
                    </div>
                    @include('partials.status-badge', ['booking' => $booking])
                </div>

                {{-- Alur status --}}
                @if($booking->status === 'cancelled')
                    <div class="alert alert-danger mt-4 mb-0">
                        <div class="fw-semibold">Booking dibatalkan</div>
                        @if($booking->cancel_reason)<div>Alasan: {{ $booking->cancel_reason }}</div>@endif
                        @if($booking->cancelled_at)<div class="small">{{ Format::dateTime($booking->cancelled_at) }}</div>@endif
                    </div>
                @else
                    <div class="row g-2 mt-3 text-center small">
                        @foreach($steps as $key => $label)
                            @php $idx = array_search($key, $order, true); $done = $currentIndex !== false && $idx <= $currentIndex; @endphp
                            <div class="col-3">
                                <div class="progress" style="height:6px;"><div class="progress-bar bg-dark" style="width:{{ $done ? 100 : 0 }}%"></div></div>
                                <div class="mt-1 {{ $done ? 'fw-semibold' : 'text-muted' }}">{{ $label }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <hr>
                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-muted fw-normal">Tanggal</dt><dd class="col-sm-8 fw-semibold">{{ Format::date($booking->booking_date) }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">Jam</dt><dd class="col-sm-8 fw-semibold">{{ Format::time($booking->start_time) }}–{{ Format::time($booking->end_time) }} ({{ rtrim(rtrim(number_format($booking->duration_hours, 1), '0'), '.') }} jam)</dd>
                    <dt class="col-sm-4 text-muted fw-normal">Olahraga</dt><dd class="col-sm-8 fw-semibold">{{ $booking->venue->sport->name ?? '-' }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">Pemilik</dt><dd class="col-sm-8 fw-semibold">{{ $booking->venue->owner->name ?? '-' }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">Harga per jam</dt><dd class="col-sm-8 fw-semibold">{{ Format::rupiah($booking->price_per_hour) }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">Total</dt><dd class="col-sm-8 fw-bold fs-5">{{ Format::rupiah($booking->total_price) }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">Status pembayaran</dt><dd class="col-sm-8 fw-semibold">{{ $booking->payment_label }}</dd>
                    <dt class="col-sm-4 text-muted fw-normal">Metode</dt><dd class="col-sm-8 fw-semibold">{{ $booking->method_label }}</dd>
                    @if($booking->paid_at)
                        <dt class="col-sm-4 text-muted fw-normal">Dibayar pada</dt><dd class="col-sm-8 fw-semibold">{{ Format::dateTime($booking->paid_at) }}</dd>
                    @endif
                    @if($booking->confirmed_at)
                        <dt class="col-sm-4 text-muted fw-normal">Dikonfirmasi pada</dt><dd class="col-sm-8 fw-semibold">{{ Format::dateTime($booking->confirmed_at) }}</dd>
                    @endif
                    @if($booking->notes)
                        <dt class="col-sm-4 text-muted fw-normal">Catatan</dt><dd class="col-sm-8 fw-semibold">{{ $booking->notes }}</dd>
                    @endif
                </dl>
                @if($booking->payment_method === 'cash' && $booking->payment_status === 'unpaid')
                    <div class="alert alert-warning small mt-3 mb-0">Bayar di Tempat: silakan bayar langsung di lapangan saat datang.</div>
                @endif
            </div>
        </div>

        {{-- Ulasan --}}
        @if($booking->review)
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                    <span>Ulasan Anda</span>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-outline-dark" type="button" data-bs-toggle="collapse" data-bs-target="#edit-review">Edit</button>
                        <form method="POST" action="{{ route('reviews.destroy', $booking->code) }}" onsubmit="return confirm('Hapus ulasan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    @include('partials.stars', ['rating' => $booking->review->rating])
                    @if($booking->review->comment)
                        <p class="small mb-0 mt-1">{{ $booking->review->comment }}</p>
                    @endif

                    <div class="collapse mt-3 {{ $errors->has('rating') ? 'show' : '' }}" id="edit-review">
                        <form method="POST" action="{{ route('reviews.update', $booking->code) }}">
                            @csrf
                            @method('PUT')
                            <div class="mb-3">
                                <label class="form-label small fw-semibold d-block">Rating</label>
                                @for($i = 1; $i <= 5; $i++)
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="rating" id="edit-rating-{{ $i }}" value="{{ $i }}" @checked((int) old('rating', $booking->review->rating) === $i) required>
                                        <label class="form-check-label" for="edit-rating-{{ $i }}">{{ $i }} ★</label>
                                    </div>
                                @endfor
                            </div>
                            <div class="mb-3">
                                <label for="edit-comment" class="form-label small fw-semibold">Komentar (opsional)</label>
                                <textarea id="edit-comment" name="comment" rows="3" maxlength="1000" class="form-control">{{ old('comment', $booking->review->comment) }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-dark btn-sm">Simpan Perubahan</button>
                        </form>
                    </div>
                </div>
            </div>
        @elseif($booking->canReview())
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-semibold">Beri Ulasan</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('reviews.store', $booking->code) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label small fw-semibold d-block">Rating</label>
                            @for($i = 1; $i <= 5; $i++)
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="rating" id="rating-{{ $i }}" value="{{ $i }}" @checked((int) old('rating') === $i) required>
                                    <label class="form-check-label" for="rating-{{ $i }}">{{ $i }} ★</label>
                                </div>
                            @endfor
                        </div>
                        <div class="mb-3">
                            <label for="comment" class="form-label small fw-semibold">Komentar (opsional)</label>
                            <textarea id="comment" name="comment" rows="3" maxlength="1000" class="form-control">{{ old('comment') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-dark">Kirim Ulasan</button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    {{-- Aksi --}}
    <div class="col-lg-4">
        @if($booking->canPay())
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-dark text-white fw-semibold">Pembayaran</div>
                <div class="card-body">
                    <div class="small text-warning-emphasis">Bayar sebelum {{ Format::dateTime($booking->paymentDeadline()) }}, atau booking batal otomatis.</div>
                    <div class="my-2">Total: <span class="fw-bold">{{ Format::rupiah($booking->total_price) }}</span></div>
                    <form method="POST" action="{{ route('bookings.pay', $booking->code) }}">
                        @csrf
                        @foreach(\App\Models\Booking::METHOD_LABELS as $value => $label)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="method" id="method-{{ $value }}" value="{{ $value }}" @checked(old('method', 'transfer') === $value) required>
                                <label class="form-check-label" for="method-{{ $value }}">{{ $label }}</label>
                            </div>
                        @endforeach
                        <div class="d-grid mt-3"><button type="submit" class="btn btn-dark">Bayar Sekarang</button></div>
                        <div class="form-text">Transfer Bank dan E-Wallet disimulasikan langsung lunas. Bayar di Tempat tetap "Belum dibayar" sampai Anda membayar di lapangan.</div>
                    </form>
                </div>
            </div>
        @endif

        @if($booking->canChangeMethod())
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold">Kelola Pembayaran</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('bookings.pay.update', $booking->code) }}">
                        @csrf
                        @method('PUT')
                        <label class="form-label small fw-semibold d-block">Ganti metode</label>
                        @foreach(\App\Models\Booking::METHOD_LABELS as $value => $label)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="method" id="chg-method-{{ $value }}" value="{{ $value }}" @checked($booking->payment_method === $value) required>
                                <label class="form-check-label" for="chg-method-{{ $value }}">{{ $label }}</label>
                            </div>
                        @endforeach
                        <div class="d-grid mt-2"><button type="submit" class="btn btn-outline-dark btn-sm">Simpan Metode</button></div>
                    </form>
                    <hr>
                    <form method="POST" action="{{ route('bookings.pay.cancel', $booking->code) }}" onsubmit="return confirm('Batalkan pembayaran ini?')">
                        @csrf
                        @method('DELETE')
                        <div class="d-grid"><button type="submit" class="btn btn-outline-danger btn-sm">Batalkan Pembayaran</button></div>
                        @if($booking->payment_status === 'paid')
                            <div class="form-text">Dana akan dikembalikan.</div>
                        @endif
                    </form>
                </div>
            </div>
        @endif

        @if($booking->canReschedule())
            <div class="d-grid mb-3"><a href="{{ route('bookings.edit', $booking->code) }}" class="btn btn-outline-dark">Ubah Jadwal</a></div>
        @endif

        @if($booking->canCancel())
            <div class="card border-danger mb-3">
                <div class="card-header bg-white text-danger fw-semibold">Batalkan Booking</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('bookings.destroy', $booking->code) }}" onsubmit="return confirm('Yakin membatalkan booking ini?')">
                        @csrf
                        @method('DELETE')
                        <input type="text" name="reason" maxlength="200" placeholder="Alasan (opsional)" class="form-control form-control-sm mb-2">
                        <div class="d-grid"><button type="submit" class="btn btn-danger btn-sm">Batalkan</button></div>
                        @if($booking->payment_status === 'paid')
                            <div class="form-text">Dana akan dikembalikan.</div>
                        @endif
                    </form>
                </div>
            </div>
        @endif

        @if($booking->venue)
            <a href="{{ route('venues.show', $booking->venue->slug) }}" class="btn btn-link btn-sm text-dark">Lihat halaman lapangan</a>
        @endif
    </div>
</div>
@endsection
