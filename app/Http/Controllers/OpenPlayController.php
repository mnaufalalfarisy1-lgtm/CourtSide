<?php

namespace App\Http\Controllers;

use App\Models\OpenPlay;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use MongoDB\BSON\ObjectId;
use Throwable;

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
                $query->where('judul_aktivitas', 'like', '%' . $search . '%')
                    ->orWhere('deskripsi', 'like', '%' . $search . '%')
                    ->orWhere('nama_lokasi', 'like', '%' . $search . '%');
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
            'deskripsi' => 'required|string|max:1000',
            'nama_lokasi' => 'required|string|max:150',
            'jam_main' => 'required|date',
            'tipe_kuota' => 'required|in:terbatas,bebas',
            'kuota_maksimal' => 'nullable|required_if:tipe_kuota,terbatas|integer|min:1|max:100',
        ]);

        OpenPlay::create([
            'user_id' => (string) Auth::id(),
            'judul_aktivitas' => $validated['judul_aktivitas'],
            'deskripsi' => $validated['deskripsi'],
            'nama_lokasi' => $validated['nama_lokasi'],
            'jam_main' => Carbon::createFromFormat('Y-m-d\TH:i', $validated['jam_main'], self::WIB)->utc(),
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
            'deskripsi' => 'required|string|max:1000',
            'nama_lokasi' => 'required|string|max:150',
            'jam_main' => 'required|date',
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
            'jam_main' => Carbon::createFromFormat('Y-m-d\TH:i', $validated['jam_main'], self::WIB)->utc(),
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
        $openPlay = $this->findOpenPlay($id);
        $userId = (string) Auth::id();
        $kelayakan = $openPlay->cekKelayakanGabung($userId);
        if (!$kelayakan['boleh']) {
            return back()->with('error', $kelayakan['pesan']);
        }

        $collection = DB::connection('mongodb')->getCollection('open_plays');
        $objectId = $openPlay->getRawMongoId();
        $pesertaIds = $openPlay->getPesertaIdsNormalized();
        $quota = $openPlay->getKuotaMaksimalNormalized();

        if ($openPlay->getTipeKuotaNormalized() === 'terbatas') {
            if (!is_int($quota) || $quota < 1) {
                return back()->with('error', 'Kuota open play tidak valid.');
            }

            $filter = [
                '_id' => $objectId,
                'status' => 'open',
                'ditutup_manual' => ['$ne' => true],
                'peserta_ids' => ['$ne' => $userId],
                '$expr' => [
                    '$lt' => [
                        ['$size' => ['$ifNull' => ['$peserta_ids', []]]],
                        ['$toInt' => '$kuota_maksimal'],
                    ],
                ],
            ];

            try {
                if (!is_array($openPlay->getRawOriginal('peserta_ids'))
                    && !($openPlay->getRawOriginal('peserta_ids') instanceof \Traversable)) {
                    $collection->updateOne(
                        ['_id' => $objectId],
                        ['$set' => ['peserta_ids' => $pesertaIds]]
                    );
                }
                $result = $collection->updateOne($filter, ['$addToSet' => ['peserta_ids' => $userId]]);
            } catch (Throwable $exception) {
                Log::error('Open Play join failed', [
                    'open_play_id' => (string) $openPlay->getIdString(),
                    'user_id' => $userId,
                    'exception' => $exception->getMessage(),
                ]);
                return back()->with('error', 'Gagal menghubungi database saat bergabung.');
            }

            if ($result->getMatchedCount() !== 1) {
                $current = $collection->findOne(['_id' => $objectId]);
                if ($current) {
                    $latest = OpenPlay::hydrate([$current])[0];
                    $kelayakan = $latest->cekKelayakanGabung($userId);
                    if (!$kelayakan['boleh']) {
                        return back()->with('error', $kelayakan['pesan']);
                    }
                }

                return back()->with('error', 'Open play gagal diperbarui. Silakan coba kembali.');
            }

            if ($result->getModifiedCount() !== 1) {
                return back()->with('error', 'Anda sudah tergabung atau open play gagal diikuti.');
            }

            $current = $collection->findOne(['_id' => $objectId]);
            if ($current) {
                $latest = OpenPlay::hydrate([$current])[0];
                if ($latest->getJumlahPeserta() >= $quota) {
                    $collection->updateOne(
                        ['_id' => $objectId],
                        ['$set' => ['status' => 'full']]
                    );
                }
            }
        } else {
            try {
                $collection->updateOne(
                    ['_id' => $objectId],
                    ['$set' => [
                        'peserta_ids' => $pesertaIds,
                        'kuota_maksimal' => null,
                        'ditutup_manual' => false,
                    ]]
                );
                $result = $collection->updateOne(
                    [
                        '_id' => $objectId,
                        'status' => 'open',
                        '$or' => [
                            ['ditutup_manual' => ['$ne' => true]],
                            ['ditutup_manual' => ['$exists' => false]],
                        ],
                        'peserta_ids' => ['$ne' => $userId],
                    ],
                    ['$addToSet' => ['peserta_ids' => $userId]]
                );
            } catch (Throwable $exception) {
                report($exception);
                return back()->with('error', 'Gagal menghubungi database saat bergabung.');
            }

            if ($result->getMatchedCount() !== 1) {
                return back()->with('error', 'Open play ini sudah ditutup atau Anda sudah tergabung.');
            }

            if ($result->getModifiedCount() !== 1) {
                return back()->with('error', 'Anda sudah tergabung dalam open play ini.');
            }
        }

        return back()->with('success', 'Anda berhasil bergabung sebagai peserta.');
    }

    public function leave(string $id)
    {
        $openPlay = $this->findOpenPlay($id);
        $userId = (string) Auth::id();
        if ($openPlay->isLewat()) {
            return back()->with('error', 'Open play sudah lewat dan tidak dapat dibatalkan.');
        }

        if (!$openPlay->isPeserta($userId)) {
            return back()->with('error', 'Anda belum tergabung dalam open play ini.');
        }

        $collection = DB::connection('mongodb')->getCollection('open_plays');
        $objectId = $openPlay->getRawMongoId();
        $collection->updateOne(
            ['_id' => $objectId],
            ['$pull' => ['peserta_ids' => $userId]]
        );

        $current = $collection->findOne(['_id' => $objectId]);
        if ($current) {
            $latest = OpenPlay::hydrate([$current])[0];
            $quota = $latest->getKuotaMaksimalNormalized();
            if ($latest->getTipeKuotaNormalized() === 'terbatas'
                && !$latest->isDitutupManual()
                && is_int($quota)
                && $latest->getJumlahPeserta() < $quota) {
                $collection->updateOne(
                    ['_id' => $objectId],
                    ['$set' => ['status' => 'open']]
                );
            }
        }

        return back()->with('success', 'Partisipasi Anda berhasil dibatalkan.');
    }

    private function findOpenPlay(string $id): OpenPlay
    {
        try {
            $objectId = new ObjectId($id);
            $openPlay = OpenPlay::where('_id', $objectId)->first();
        } catch (Throwable) {
            $openPlay = OpenPlay::where('_id', $id)->first();
        }

        if (!$openPlay) {
            $openPlay = OpenPlay::where('_id', $id)->first();
        }

        abort_if(!$openPlay, 404);

        return $openPlay;
    }

    private function parseJamMain(OpenPlay $openPlay): ?CarbonInterface
    {
        return $openPlay->getJamMainWib();
    }
}
