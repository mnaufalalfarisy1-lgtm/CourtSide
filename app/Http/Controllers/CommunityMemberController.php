<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\CommunityMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommunityMemberController extends Controller
{
    public function requestJoin(Community $community)
    {
        if ($community->type !== 'open') {
            return back()->with('error', 'Komunitas ini khusus undangan.');
        }

        $existing = CommunityMember::where('community_id', $community->id)
            ->where('user_id', Auth::id())
            ->first();

        if ($existing && in_array($existing->status, ['active', 'requested'])) {
            return back()->with('error', 'Kamu sudah terdaftar atau sedang menunggu persetujuan.');
        }

        CommunityMember::updateOrCreate(
            ['community_id' => $community->id, 'user_id' => Auth::id()],
            [
                'role' => 'member',
                'status' => 'requested',
                'invited_by' => null,
                'joined_at' => null,
            ]
        );

        return back()->with('success', 'Permintaan gabung berhasil dikirim.');
    }

    public function invite(Request $request, Community $community)
    {
        abort_unless($community->isManager(Auth::user()), 403);

        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        CommunityMember::updateOrCreate(
            ['community_id' => $community->id, 'user_id' => $request->user_id],
            [
                'role' => 'member',
                'status' => 'invited',
                'invited_by' => Auth::id(),
                'joined_at' => null,
            ]
        );

        return back()->with('success', 'Undangan berhasil dikirim.');
    }

    public function respondInvite(Request $request, Community $community)
    {
        $request->validate([
            'action' => 'required|in:accept,reject',
        ]);

        $member = CommunityMember::where('community_id', $community->id)
            ->where('user_id', Auth::id())
            ->where('status', 'invited')
            ->firstOrFail();

        if ($request->action === 'accept') {
            $member->update([
                'status' => 'active',
                'joined_at' => now(),
            ]);
            return back()->with('success', 'Kamu resmi bergabung ke komunitas.');
        }

        $member->update(['status' => 'rejected']);
        return back()->with('success', 'Undangan ditolak.');
    }

    public function respondRequest(Request $request, Community $community, CommunityMember $member)
    {
        abort_unless($community->isManager(Auth::user()), 403);
        abort_unless($member->community_id === $community->id && $member->status === 'requested', 404);

        $request->validate([
            'action' => 'required|in:approve,reject',
        ]);

        if ($request->action === 'approve') {
            $member->update([
                'status' => 'active',
                'joined_at' => now(),
            ]);
            return back()->with('success', 'Permintaan gabung disetujui.');
        }

        $member->update(['status' => 'rejected']);
        return back()->with('success', 'Permintaan gabung ditolak.');
    }

    public function updateRole(Request $request, Community $community, CommunityMember $member)
    {
        abort_unless($community->isLeader(Auth::user()), 403);
        abort_unless($member->community_id === $community->id && $member->role !== 'leader', 403);

        $request->validate([
            'role' => 'required|in:admin,member',
        ]);

        $member->update(['role' => $request->role]);

        return back()->with('success', 'Peran anggota diperbarui.');
    }

    public function leave(Community $community)
    {
        if ($community->isLeader(Auth::user())) {
            return back()->with('error', 'Ketua tidak bisa keluar. Bubarkan komunitas jika ingin menutupnya.');
        }

        $member = CommunityMember::where('community_id', $community->id)
            ->where('user_id', Auth::id())
            ->whereIn('status', ['active', 'requested'])
            ->firstOrFail();

        $member->update(['status' => 'left']);

        return redirect()->route('communities.index')->with('success', 'Kamu telah keluar dari komunitas.');
    }

    public function kick(Community $community, CommunityMember $member)
    {
        abort_unless($community->isManager(Auth::user()), 403);
        abort_unless($member->community_id === $community->id && $member->role !== 'leader', 403);

        $member->update(['status' => 'left']);

        return back()->with('success', 'Anggota berhasil dikeluarkan.');
    }
}