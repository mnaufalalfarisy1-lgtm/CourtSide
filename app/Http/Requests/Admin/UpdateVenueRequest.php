<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** [NAUFAL] Admin mengubah data lapangan milik pemilik (mis. membersihkan deskripsi yang melanggar). */
class UpdateVenueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'           => ['sometimes', 'required', 'string', 'max:150'],
            'description'    => ['nullable', 'string', 'max:2000'],
            'address'        => ['sometimes', 'required', 'string', 'max:255'],
            'city'           => ['sometimes', 'required', 'string', 'max:80'],
            'sport_id'       => ['sometimes', 'required', 'integer', Rule::exists('sports', 'id')],
            'price_per_hour' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999999'],
            'open_time'      => ['sometimes', 'required', 'date_format:H:i'],
            'close_time'     => ['sometimes', 'required', 'date_format:H:i'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->hasAny(['open_time', 'close_time'])) {
                return;
            }

            $venue = $this->route('venue');
            $open  = $this->input('open_time', substr((string) $venue->open_time, 0, 5));
            $close = $this->input('close_time', substr((string) $venue->close_time, 0, 5));

            if ($close <= $open) {
                $v->errors()->add('close_time', 'Jam tutup harus lebih akhir dari jam buka.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required'           => 'Nama lapangan wajib diisi.',
            'address.required'        => 'Alamat wajib diisi.',
            'city.required'           => 'Kota wajib diisi.',
            'sport_id.exists'         => 'Jenis olahraga tidak ditemukan.',
            'price_per_hour.required' => 'Harga per jam wajib diisi.',
            'price_per_hour.numeric'  => 'Harga per jam harus berupa angka.',
            'price_per_hour.min'      => 'Harga per jam tidak boleh negatif.',
            'open_time.date_format'   => 'Format jam buka harus JJ:MM.',
            'close_time.date_format'  => 'Format jam tutup harus JJ:MM.',
        ];
    }
}
