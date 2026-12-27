<?php

namespace App\Http\Controllers;

use App\Models\Connection;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use MongoDB\BSON\ObjectId;
use Throwable;

class ConnectionController extends Controller
{
    public function index()
    {
        $userId = (string) Auth::id();

        $friends = Connection::where('status', 'accepted')
            ->where(function ($query) use ($userId) {
                $query->where('user_id', $userId)->orWhere('target_user_id', $userId);
            })
            ->latest()
            ->get();

        $incoming = Connection::where('status', 'pending')
            ->where('target_user_id', $userId)
            ->latest()
            ->get();

        $sent = Connection::where('status', 'pending')
            ->where('user_id', $userId)
            ->latest()
            ->get();

        $participantIds = $friends->flatMap(fn (Connection $connection) => [
            (string) $connection->user_id,
            (string) $connection->target_user_id,
        ])
            ->merge($incoming->pluck('user_id')->map(fn ($id) => (string) $id))
            ->merge($sent->pluck('target_user_id')->map(fn ($id) => (string) $id))
            ->reject(fn ($id) => $id === $userId)
            ->unique()
            ->values()
            ->all();

        $profiles = User::whereIn('id', $participantIds)
            ->get()
            ->mapWithKeys(fn (User $user) => [(string) $user->getKey() => $user]);

        $excludedIds = $friends->flatMap(fn (Connection $connection) => [
            (string) $connection->user_id,
            (string) $connection->target_user_id,
        ])
            ->merge($incoming->pluck('user_id')->map(fn ($id) => (string) $id))
            ->merge($sent->pluck('target_user_id')->map(fn ($id) => (string) $id))
            ->push($userId)
            ->unique()
            ->values()
            ->all();

        $nearbyUsers = User::whereHas('role', fn ($query) => $query->where('name', 'renter'))
            ->where('status', 'active')
            ->whereNotIn('id', $excludedIds)
            ->orderBy('name')
            ->limit(12)
            ->get();

        return view('connections.index', compact(
            'friends',
            'incoming',
            'sent',
            'profiles',
            'nearbyUsers'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'target_user_id' => 'required|string',
            'catatan' => 'nullable|string|max:255',
        ]);

        $userId = (string) Auth::id();
        $targetId = (string) $validated['target_user_id'];

        if ($targetId === $userId) {
            return back()->with('error', 'Anda tidak dapat menambahkan diri sendiri.');
        }

        $targetUser = User::find($targetId);
        if (!$targetUser) {
            return back()->with('error', 'Pengguna tujuan tidak ditemukan.');
        }

        $duplicate = Connection::where(function ($query) use ($userId, $targetId) {
            $query->where(function ($firstDirection) use ($userId, $targetId) {
                $firstDirection->where('user_id', $userId)
                    ->where('target_user_id', $targetId);
            })->orWhere(function ($secondDirection) use ($userId, $targetId) {
                $secondDirection->where('user_id', $targetId)
                    ->where('target_user_id', $userId);
            });
        })->exists();

        if ($duplicate) {
            return back()->with('error', 'Permintaan atau hubungan pertemanan sudah ada.');
        }

        Connection::create([
            'user_id' => $userId,
            'target_user_id' => $targetId,
            'status' => 'pending',
            'catatan' => $validated['catatan'] ?? null,
            'catatan_pengirim' => $validated['catatan'] ?? null,
            'catatan_penerima' => null,
        ]);

        return redirect()->route('connections.index')->with('success', 'Permintaan teman main terkirim.');
    }

    public function accept(string $id)
    {
        $connection = $this->findConnection($id);
        $userId = (string) Auth::id();

        abort_unless($connection->isPenerima($userId), 403);
        abort_unless($connection->isPending(), 422);

        $connection->update(['status' => 'accepted']);

        return redirect()->route('connections.index')->with('success', 'Permintaan teman main diterima.');
    }

    public function updateNote(Request $request, string $id)
    {
        $connection = $this->findConnection($id);
        $userId = (string) Auth::id();

        abort_unless($connection->isPengirim($userId) || $connection->isPenerima($userId), 403);

        $validated = $request->validate([
            'catatan' => 'nullable|string|max:255',
        ]);

        $field = $connection->isPengirim($userId) ? 'catatan_pengirim' : 'catatan_penerima';
        $connection->update([
            $field => $validated['catatan'] ?? null,
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return back()->with('success', 'Catatan teman main diperbarui.');
    }

    public function destroy(string $id)
    {
        $connection = $this->findConnection($id);
        $userId = (string) Auth::id();
        $isSender = $connection->isPengirim($userId);
        $isTarget = $connection->isPenerima($userId);
        $status = $connection->getStatusNormalized();

        $allowed = $status === 'accepted' && ($isSender || $isTarget)
            || $status === 'pending' && (($isSender) || $isTarget);

        abort_unless($allowed, 403);
        $connection->delete();

        $message = $status === 'accepted'
            ? 'Teman main berhasil dihapus.'
            : ($isSender ? 'Permintaan terkirim dibatalkan.' : 'Permintaan masuk ditolak.');

        return redirect()->route('connections.index')->with('success', $message);
    }

    private function findConnection(string $id): Connection
    {
        try {
            $objectId = new ObjectId($id);
            $connection = Connection::where('_id', $objectId)->first();
        } catch (Throwable) {
            $connection = Connection::where('_id', $id)->first();
        }

        if (!$connection) {
            $connection = Connection::where('_id', $id)->first();
        }
        abort_if(!$connection, 404);

        return $connection;
    }
}
