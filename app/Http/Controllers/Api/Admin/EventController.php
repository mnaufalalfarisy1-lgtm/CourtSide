<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRUD data event dan turnamen untuk admin.
 */
class EventController extends Controller
{
    /** GET /api/admin/events */
    public function index(Request $request): JsonResponse
    {
        $query = Event::with(['sport:id,name', 'venue:id,name,city'])->latest('id');

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where('title', 'like', "%{$search}%");
        }

        if ($request->filled('sport_id')) {
            $query->where('sport_id', $request->query('sport_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $perPage = (int) $request->query('per_page', 10);
        $perPage = min(max($perPage, 1), 50);

        return response()->json($query->paginate($perPage));
    }

    /** POST /api/admin/events */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title'            => ['required', 'string', 'max:150'],
            'sport_id'         => ['required', 'exists:sports,id'],
            'venue_id'         => ['nullable', 'exists:venues,id'],
            'event_date'       => ['required', 'date'],
            'registration_fee' => ['nullable', 'integer', 'min:0'],
            'max_participants' => ['required', 'integer', 'min:1'],
            'status'           => ['sometimes', Rule::in(['draft', 'open', 'closed'])],
            'description'      => ['nullable', 'string'],
        ], [
            'title.required'            => 'Judul event wajib diisi.',
            'title.max'                 => 'Judul event maksimal 150 karakter.',
            'sport_id.required'         => 'Cabang olahraga wajib dipilih.',
            'sport_id.exists'           => 'Cabang olahraga tidak ditemukan.',
            'venue_id.exists'           => 'Lapangan tidak ditemukan.',
            'event_date.required'       => 'Tanggal event wajib diisi.',
            'event_date.date'           => 'Format tanggal event tidak valid.',
            'registration_fee.integer'  => 'Biaya pendaftaran harus berupa angka bulat.',
            'registration_fee.min'      => 'Biaya pendaftaran tidak boleh negatif.',
            'max_participants.required' => 'Kuota peserta wajib diisi.',
            'max_participants.integer'  => 'Kuota peserta harus berupa angka bulat.',
            'max_participants.min'      => 'Kuota peserta minimal 1.',
            'status.in'                 => 'Status event harus draft, open, atau closed.',
        ]);

        $data['registration_fee'] = (int) ($data['registration_fee'] ?? 0);
        $data['status'] = $data['status'] ?? 'draft';

        $event = Event::create($data);
        $event->load(['sport:id,name', 'venue:id,name,city']);

        return response()->json([
            'message' => 'Event berhasil ditambahkan.',
            'data'    => $event,
        ], 201);
    }

    /** GET /api/admin/events/{event} */
    public function show(Event $event): JsonResponse
    {
        $event->load(['sport:id,name', 'venue:id,name,city']);

        return response()->json(['data' => $event]);
    }

    /** PUT|PATCH /api/admin/events/{event} */
    public function update(Request $request, Event $event): JsonResponse
    {
        $data = $request->validate([
            'title'            => ['required', 'string', 'max:150'],
            'sport_id'         => ['required', 'exists:sports,id'],
            'venue_id'         => ['nullable', 'exists:venues,id'],
            'event_date'       => ['required', 'date'],
            'registration_fee' => ['nullable', 'integer', 'min:0'],
            'max_participants' => ['required', 'integer', 'min:1'],
            'status'           => ['sometimes', Rule::in(['draft', 'open', 'closed'])],
            'description'      => ['nullable', 'string'],
        ], [
            'title.required'            => 'Judul event wajib diisi.',
            'title.max'                 => 'Judul event maksimal 150 karakter.',
            'sport_id.required'         => 'Cabang olahraga wajib dipilih.',
            'sport_id.exists'           => 'Cabang olahraga tidak ditemukan.',
            'venue_id.exists'           => 'Lapangan tidak ditemukan.',
            'event_date.required'       => 'Tanggal event wajib diisi.',
            'event_date.date'           => 'Format tanggal event tidak valid.',
            'registration_fee.integer'  => 'Biaya pendaftaran harus berupa angka bulat.',
            'registration_fee.min'      => 'Biaya pendaftaran tidak boleh negatif.',
            'max_participants.required' => 'Kuota peserta wajib diisi.',
            'max_participants.integer'  => 'Kuota peserta harus berupa angka bulat.',
            'max_participants.min'      => 'Kuota peserta minimal 1.',
            'status.in'                 => 'Status event harus draft, open, atau closed.',
        ]);

        if (array_key_exists('registration_fee', $data) && $data['registration_fee'] === null) {
            $data['registration_fee'] = 0;
        }

        $event->update($data);
        $event->load(['sport:id,name', 'venue:id,name,city']);

        return response()->json([
            'message' => 'Event berhasil diperbarui.',
            'data'    => $event,
        ]);
    }

    /** DELETE /api/admin/events/{event} */
    public function destroy(Event $event): JsonResponse
    {
        $event->delete();

        return response()->json([
            'message' => "Event {$event->title} berhasil dihapus.",
        ]);
    }
}
