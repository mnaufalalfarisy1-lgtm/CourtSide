<?php

namespace App\Http\Controllers;

use App\Models\OpenPlay;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OpenPlayController extends Controller
{
    private const WIB = 'Asia/Jakarta';

    public function index(Request $request)
    {
        $userId = (string) Auth::id();
        $filter = $request->get('filter', 'semua');
        $search = trim((string) $request->get('search', ''));

        $query = OpenPlay::query();

        if ($filter === 'open') {
            $query->where('status', 'open');
        } elseif ($filter === 'mine') {
            $query->where('user_id', $userId);
        }

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('judul', 'like', '%' . $search . '%')
                    ->orWhere('deskripsi', 'like', '%' . $search . '%')
                    ->orWhere('lokasi', 'like', '%' . $search . '%');
            });
        }

        $openPlays = $query->get();
        $now = Carbon::now(self::WIB);

        if ($filter === 'open') {
            $openPlays = $openPlays->filter(function (OpenPlay $openPlay) use ($now) {
                $jamMain = $this->parseJamMain($openPlay);

                return $jamMain
                    && $jamMain->greaterThan($now)
                    && (string) $openPlay->status === 'open'
                    && !$openPlay->isDitutupManual()
                    && !$openPlay->isFull();
            });
        } elseif ($filter !== 'mine') {
            $openPlays = $openPlays->filter(function (OpenPlay $openPlay) use ($now) {
                $jamMain = $this->parseJamMain($openPlay);

                return $jamMain && $jamMain->greaterThan($now);
            });
        }

        $openPlays = $openPlays->sortBy(function (OpenPlay $openPlay) use ($now) {
            $jamMain = $this->parseJamMain($openPlay);

            return $jamMain ? $jamMain->timestamp : $now->timestamp;
        })->values();

        foreach ($openPlays as $openPlay) {
            $jamMain = $this->parseJamMain($openPlay);
            $openPlay->setAttribute('_jam_main_parsed', $jamMain);
            $openPlay->setAttribute('_jam_main_is_past', $openPlay->isLewat());
            $openPlay->setAttribute('_tipe_kuota', $openPlay->getTipeKuotaNormalized());
            $openPlay->setAttribute('_kuota_maksimal', $openPlay->getKuotaMaksimalNormalized());
            $openPlay->setAttribute('_peserta_ids', $openPlay->getPesertaIdsNormalized());
            $openPlay->setAttribute('_ditutup_manual', $openPlay->isDitutupManual());
        }

        $ownerIds = $openPlays->pluck('user_id')->map(fn ($id) => (string) $id)->unique()->values()->all();
        $owners = User::whereIn('id', $ownerIds)->get()->mapWithKeys(
            fn (User $user) => [(string) $user->getKey() => $user]
        );

        return view('open-plays.index', compact('openPlays', 'owners', 'filter', 'search'));
    }

    public function create()
    {
        return view('open-plays.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul_aktivitas' => 'required|string|max:120',
            'deskripsi' => 'nullable|string|max:1000',
            'nama_lokasi' => 'nullable|string|max:150',
            'jam_main' => 'required|date_format:Y-m-d\\TH:i',
            'tipe_kuota' => 'required|in:terbatas,bebas',
            'kuota_maksimal' => 'nullable|required_if:tipe_kuota,terbatas|integer|min:1|max:100',
        ]);

        OpenPlay::create([
            'user_id' => (string) Auth::id(),
            'judul_aktivitas' => $validated['judul_aktivitas'],
            'deskripsi' => $validated['deskripsi'],
            'nama_lokasi' => $validated['nama_lokasi'],
            'jam_main' => $this->parseInputJamMain($validated['jam_main']),
            'status' => 'open',
            'tipe_kuota' => $validated['tipe_kuota'],
            'kuota_maksimal' => $validated['tipe_kuota'] === 'terbatas' ? (int) $validated['kuota_maksimal'] : null,
            'peserta_ids' => [],
            'ditutup_manual' => false,
        ]);

        return redirect()->route('open-plays.index')->with('success', 'Open play berhasil dibuat.');
    }

    public function show(string $id)
    {
        $openPlay = $this->findOpenPlay($id);
        $owner = User::find($openPlay->user_id);
        $jamMain = $this->parseJamMain($openPlay);
        $jamMainIsPast = $jamMain ? $jamMain->lessThanOrEqualTo(Carbon::now(self::WIB)) : false;
        $pesertaIds = $openPlay->getPesertaIdsNormalized();
        $participants = User::whereIn('id', $pesertaIds)
            ->get()
            ->mapWithKeys(fn (User $user) => [(string) $user->getKey() => $user]);

        $tipeKuota = $openPlay->getTipeKuotaNormalized();
        $kuotaMaksimal = $openPlay->getKuotaMaksimalNormalized();
        $ditutupManual = $openPlay->isDitutupManual();
        $isJoined = in_array((string) Auth::id(), $pesertaIds, true);

        return view('open-plays.show', compact(
            'openPlay',
            'owner',
            'jamMain',
            'jamMainIsPast',
            'pesertaIds',
            'participants',
            'tipeKuota',
            'kuotaMaksimal',
            'ditutupManual',
            'isJoined'
        ));
    }

    public function edit(string $id)
    {
        $openPlay = $this->findOpenPlay($id);
        abort_unless((string) $openPlay->user_id === (string) Auth::id(), 403);
        $jamMain = $this->parseJamMain($openPlay);
        $jamMainValue = $jamMain ? $jamMain->format('Y-m-d\TH:i') : '';
        $tipeKuota = $openPlay->getTipeKuotaNormalized();
        $kuotaMaksimal = $openPlay->getKuotaMaksimalNormalized();

        return view('open-plays.edit', compact('openPlay', 'jamMainValue', 'tipeKuota', 'kuotaMaksimal'));
    }

    public function update(Request $request, string $id)
    {
        $openPlay = $this->findOpenPlay($id);
        abort_unless((string) $openPlay->user_id === (string) Auth::id(), 403);

        $validated = $request->validate([
            'judul_aktivitas' => 'required|string|max:120',
            'deskripsi' => 'nullable|string|max:1000',
            'nama_lokasi' => 'nullable|string|max:150',
            'jam_main' => 'required|date_format:Y-m-d\\TH:i',
            'status' => 'required|in:open,full',
            'tipe_kuota' => 'required|in:terbatas,bebas',
            'kuota_maksimal' => 'nullable|required_if:tipe_kuota,terbatas|integer|min:1|max:100',
        ]);

        $pesertaIds = $openPlay->getPesertaIdsNormalized();
        $participantCount = count($pesertaIds);
        $existingManual = $openPlay->isDitutupManual();

        if ($validated['tipe_kuota'] === 'terbatas') {
            $quota = (int) $validated['kuota_maksimal'];
            if ($quota < $participantCount) {
                return back()->withInput()->withErrors([
                    'kuota_maksimal' => 'Kuota tidak boleh kurang dari jumlah peserta yang sudah bergabung (' . $participantCount . ').',
                ]);
            }

            if ($validated['status'] === 'open' && $participantCount >= $quota) {
                return back()->withInput()->with('error', 'Peserta sudah mencapai kuota. Naikkan kuota terlebih dahulu sebelum membuka kembali.');
            }

            $manualClosed = $validated['status'] === 'full' && $participantCount < $quota;
            $status = $validated['status'] === 'open' && $participantCount < $quota
                ? 'open'
                : 'full';
            $ditutupManual = $manualClosed || ($existingManual && $validated['status'] === 'full');
        } else {
            $quota = null;
            $status = $validated['status'] === 'full' ? 'full' : 'open';
            $ditutupManual = $status === 'full';
        }

        $openPlay->update([
            'judul_aktivitas' => $validated['judul_aktivitas'],
            'deskripsi' => $validated['deskripsi'],
            'nama_lokasi' => $validated['nama_lokasi'],
            'jam_main' => $this->parseInputJamMain($validated['jam_main']),
            'status' => $status,
            'tipe_kuota' => $validated['tipe_kuota'],
            'kuota_maksimal' => $quota,
            'ditutup_manual' => $ditutupManual,
        ]);

        return redirect()->route('open-plays.show', (string) $openPlay->getKey())
            ->with('success', 'Open play berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $openPlay = $this->findOpenPlay($id);
        abort_unless((string) $openPlay->user_id === (string) Auth::id(), 403);

        $openPlay->delete();

        return redirect()->route('open-plays.index')->with('success', 'Open play berhasil dihapus.');
    }

    public function toggleStatus(string $id)
    {
        $openPlay = $this->findOpenPlay($id);
        abort_unless((string) $openPlay->user_id === (string) Auth::id(), 403);

        if ($openPlay->isLewat()) {
            return back()->with('error', 'Open play sudah lewat dan tidak dapat diubah statusnya.');
        }

        if ((string) $openPlay->status === 'open') {
            $openPlay->update([
                'status' => 'full',
                'ditutup_manual' => true,
            ]);

            return back()->with('success', 'Open play ditutup secara manual.');
        }

        $quota = $openPlay->getKuotaMaksimalNormalized();

        if ($openPlay->getTipeKuotaNormalized() === 'terbatas'
            && is_int($quota)
            && $openPlay->getJumlahPeserta() >= $quota) {
            return back()->with('error', 'Peserta sudah mencapai kuota. Naikkan kuota terlebih dahulu sebelum membuka kembali.');
        }

        $openPlay->update([
            'status' => 'open',
            'ditutup_manual' => false,
        ]);

        return back()->with('success', 'Open play dibuka kembali.');
    }

    public function join(string $id)
    {
        $userId = (string) Auth::id();
        $result = DB::transaction(function () use ($id, $userId): array {
            $openPlay = OpenPlay::whereKey($id)->lockForUpdate()->firstOrFail();
            $kelayakan = $openPlay->cekKelayakanGabung($userId);
            if (!$kelayakan['boleh']) {
                return ['error' => $kelayakan['pesan']];
            }

            $pesertaIds = $openPlay->getPesertaIdsNormalized();
            $quota = $openPlay->getKuotaMaksimalNormalized();

            if ($openPlay->getTipeKuotaNormalized() === 'terbatas'
                && (!is_int($quota) || $quota < 1)) {
                return ['error' => 'Kuota open play tidak valid.'];
            }

            $pesertaIds[] = $userId;
            $openPlay->peserta_ids = $pesertaIds;

            if ($openPlay->getTipeKuotaNormalized() === 'terbatas'
                && count($pesertaIds) >= $quota) {
                $openPlay->status = 'full';
            }

            $openPlay->save();

            return ['success' => true];
        });

        if (!($result['success'] ?? false)) {
            return back()->with('error', $result['error']);
        }

        return back()->with('success', 'Anda berhasil bergabung sebagai peserta.');
    }

    public function leave(string $id)
    {
        $userId = (string) Auth::id();
        $result = DB::transaction(function () use ($id, $userId): array {
            $openPlay = OpenPlay::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($openPlay->isLewat()) {
                return ['error' => 'Open play sudah lewat dan tidak dapat dibatalkan.'];
            }

            $pesertaIds = $openPlay->getPesertaIdsNormalized();
            if (!in_array($userId, $pesertaIds, true)) {
                return ['error' => 'Anda belum tergabung dalam open play ini.'];
            }

            $pesertaIds = array_values(array_filter(
                $pesertaIds,
                fn (string $pesertaId): bool => $pesertaId !== $userId
            ));
            $openPlay->peserta_ids = $pesertaIds;

            $quota = $openPlay->getKuotaMaksimalNormalized();
            if ($openPlay->getTipeKuotaNormalized() === 'terbatas'
                && !$openPlay->isDitutupManual()
                && is_int($quota)
                && count($pesertaIds) < $quota) {
                $openPlay->status = 'open';
            }

            $openPlay->save();

            return ['success' => true];
        });

        if (!($result['success'] ?? false)) {
            return back()->with('error', $result['error']);
        }

        return back()->with('success', 'Partisipasi Anda berhasil dibatalkan.');
    }

    private function findOpenPlay(string $id): OpenPlay
    {
        return OpenPlay::whereKey($id)->firstOrFail();
    }

    private function parseJamMain(OpenPlay $openPlay): ?CarbonInterface
    {
        return $openPlay->getJamMainWib();
    }

    private function parseInputJamMain(string $jamMain): Carbon
    {
        return Carbon::createFromFormat('Y-m-d\TH:i', $jamMain, self::WIB)->utc();
    }
}
