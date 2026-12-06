<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** [BAGJA] Validasi tambah/ubah lapangan. Akses dibatasi middleware role owner + VenuePolicy. */
class VenueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('owner');
    }

    public function rules(): array
    {
        return [
            'name'           => ['required', 'string', 'max:150'],
            'sport_id'       => ['required', 'integer', 'exists:sports,id'],
            'description'    => ['nullable', 'string', 'max:2000'],
            'address'        => ['required', 'string', 'max:255'],
            'city'           => ['required', 'string', 'max:80'],
            'price_per_hour' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'open_time'      => ['required', 'date_format:H:i'],
            'close_time'     => ['required', 'date_format:H:i', 'after:open_time'],
            'status'         => ['required', Rule::in(['active', 'inactive'])],
            'facilities'     => ['nullable', 'array'],
            'facilities.*'   => ['integer', 'exists:facilities,id'],
            'photos'         => ['nullable', 'array', 'max:8'],
            'photos.*'       => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'           => 'Nama lapangan wajib diisi.',
            'name.max'                => 'Nama lapangan maksimal 150 karakter.',
            'sport_id.required'       => 'Pilih jenis olahraga.',
            'sport_id.exists'         => 'Jenis olahraga tidak valid.',
            'address.required'        => 'Alamat wajib diisi.',
            'city.required'           => 'Kota wajib diisi.',
            'price_per_hour.required' => 'Harga per jam wajib diisi.',
            'price_per_hour.integer'  => 'Harga per jam harus berupa angka bulat.',
            'price_per_hour.min'      => 'Harga per jam minimal Rp 1.000.',
            'price_per_hour.max'      => 'Harga per jam terlalu besar.',
            'open_time.required'      => 'Jam buka wajib diisi.',
            'open_time.date_format'   => 'Format jam buka tidak valid.',
            'close_time.required'     => 'Jam tutup wajib diisi.',
            'close_time.date_format'  => 'Format jam tutup tidak valid.',
            'close_time.after'        => 'Jam tutup harus setelah jam buka.',
            'status.in'               => 'Status tidak valid.',
            'photos.max'              => 'Maksimal 8 foto sekali unggah.',
            'photos.*.image'          => 'Berkas foto harus berupa gambar.',
            'photos.*.mimes'          => 'Format foto harus JPG, PNG, atau WEBP.',
            'photos.*.max'            => 'Ukuran tiap foto maksimal 2 MB.',
        ];
    }
}
