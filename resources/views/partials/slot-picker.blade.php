{{--
    Pemilih slot. Variabel: $slots, $selected (array "HH:MM"), $price (harga per jam).
    Slot dipilih lewat checkbox (btn-check); total diperbarui oleh skrip kecil di bawah.
--}}
@if(count($slots) === 0)
    <p class="small text-muted mb-0">Lapangan tidak memiliki slot pada jam operasional ini.</p>
@else
    <div id="slot-grid" data-price="{{ (float) $price }}" class="row row-cols-2 row-cols-sm-3 g-2">
        @foreach($slots as $slot)
            <div class="col">
                @if($slot['available'])
                    <input type="checkbox" class="btn-check slot-input" id="slot-{{ str_replace(':', '', $slot['start']) }}"
                           name="slots[]" value="{{ $slot['start'] }}" autocomplete="off"
                           @checked(in_array($slot['start'], $selected, true))>
                    <label class="btn btn-outline-dark btn-sm w-100" for="slot-{{ str_replace(':', '', $slot['start']) }}">
                        {{ $slot['start'] }}–{{ $slot['end'] }}
                    </label>
                @else
                    @php
                        $why = ['booked' => 'Terisi', 'blocked' => 'Ditutup', 'past' => 'Lewat'][$slot['status']] ?? 'Tidak tersedia';
                    @endphp
                    <button type="button" class="btn btn-light btn-sm w-100 text-muted lh-sm" disabled title="{{ $why }}">
                        <span class="text-decoration-line-through">{{ $slot['start'] }}–{{ $slot['end'] }}</span><br>
                        <small class="text-uppercase" style="font-size:.65rem;">{{ $why }}</small>
                    </button>
                @endif
            </div>
        @endforeach
    </div>

    <p class="mt-3 mb-0 fw-semibold small" id="slot-summary">Belum ada slot dipilih</p>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var grid = document.getElementById('slot-grid');
            if (!grid) return;
            var price = parseFloat(grid.getAttribute('data-price')) || 0;
            var inputs = grid.querySelectorAll('.slot-input');
            var summary = document.getElementById('slot-summary');
            var button = document.getElementById('slot-submit');

            function rupiah(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }

            function update() {
                var count = 0;
                inputs.forEach(function (input) { if (input.checked) count++; });
                summary.textContent = count ? (count + ' jam · ' + rupiah(count * price)) : 'Belum ada slot dipilih';
                if (button) button.disabled = count === 0;
            }

            inputs.forEach(function (input) { input.addEventListener('change', update); });
            update();
        });
    </script>
@endif
