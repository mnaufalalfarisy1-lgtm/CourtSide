<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\CommunityMember;
use App\Models\Sport;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CommunityController extends Controller
{
    public function index(Request $request)
    {

        $query = Community::with(['sport', 'leader'])
            ->withCount('activeMembers')
            ->where('status', 'active');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('sport_id')) {
            $query->where('sport_id', $request->sport_id);
        }

        if ($request->filled('area')) {
            $query->where('area', 'like', '%' . $request->area . '%');
        }

        $communities = $query->latest()->paginate(9)->withQueryString();
        $sports = Sport::orderBy('name')->get();

        $myInvitations = CommunityMember::with(['community.sport', 'inviter'])
            ->where('user_id', Auth::id())
            ->where('status', 'invited')
            ->whereHas('community', fn ($q) => $q->where('status', 'active'))
            ->get();

        return view('communities.index', compact('communities', 'sports', 'myInvitations'));
    }

    public function create()
    {
        $sports = Sport::orderBy('name')->get();

        return view('communities.create', compact('sports'));
    }

    public function store(Request $request)
    {

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'sport_id' => 'required|exists:sports,id',
            'area' => 'required|string|max:100',
            'type' => 'required|in:open,invite',
            'description' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $logoPath = $request->hasFile('logo')
            ? $request->file('logo')->store('community-logos', 'public')
            : null;

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug . '-' . Str::lower(Str::random(5));

        $community = DB::transaction(function () use ($validated, $logoPath, $slug) {
            $community = Community::create([
                'leader_id' => Auth::id(),
                'sport_id' => $validated['sport_id'],
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'area' => $validated['area'],
                'type' => $validated['type'],
                'logo' => $logoPath,
                'status' => 'active',
            ]);

            CommunityMember::create([
                'community_id' => $community->id,
                'user_id' => Auth::id(),
                'role' => 'leader',
                'status' => 'active',
                'joined_at' => now(),
            ]);

            return $community;
        });

        return redirect()->route('communities.show', $community)
            ->with('success', 'Komunitas berhasil dibuat.');
    }

    public function show(Community $community)
    {

        $community->load(['sport', 'leader']);

        $activeMembers = $community->members()
            ->with('user')
            ->where('status', 'active')
            ->orderByRaw("FIELD(role, 'leader', 'admin', 'member')")
            ->get();

        $pendingRequests = $community->members()
            ->with('user')
            ->where('status', 'requested')
            ->latest()
            ->get();

        $invitedMembers = $community->members()
            ->with('user')
            ->where('status', 'invited')
            ->latest()
            ->get();

        $myMembership = $community->members()
            ->where('user_id', Auth::id())
            ->first();

        $isManager = $community->isManager(Auth::user());
        $isLeader = $community->isLeader(Auth::user());

        $excludedUserIds = $community->members()
            ->whereIn('status', ['active', 'requested', 'invited'])
            ->pluck('user_id');

        $invitableUsers = User::whereHas('role', fn ($q) => $q->where('name', 'renter'))
            ->where('status', 'active')
            ->whereNotIn('id', $excludedUserIds)
            ->orderBy('name')
            ->get();

        return view('communities.show', compact(
            'community',
            'activeMembers',
            'pendingRequests',
            'invitedMembers',
            'myMembership',
            'isManager',
            'isLeader',
            'invitableUsers'
        ));
    }

    public function edit(Community $community)
    {
        abort_unless($community->isManager(Auth::user()), 403);

        $sports = Sport::orderBy('name')->get();

        return view('communities.edit', compact('community', 'sports'));
    }

    public function update(Request $request, Community $community)
    {
        abort_unless($community->isManager(Auth::user()), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'sport_id' => 'required|exists:sports,id',
            'area' => 'required|string|max:100',
            'type' => 'required|in:open,invite',
            'description' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            if ($community->logo) {
                Storage::disk('public')->delete($community->logo);
            }
            $validated['logo'] = $request->file('logo')->store('community-logos', 'public');
        }

        $community->update($validated);

        return redirect()->route('communities.show', $community)
            ->with('success', 'Profil komunitas berhasil diperbarui.');
    }

    public function updateSchedule(Request $request, Community $community)
    {
        abort_unless($community->isManager(Auth::user()), 403);

        $validated = $request->validate([
            'jam_mulai' => 'nullable|date_format:H:i',
            'jam_selesai' => 'nullable|date_format:H:i',
        ]);

        $community->update($validated);

        return back()->with('success', 'Jadwal main berhasil diperbarui.');
    }

    public function destroy(Community $community)
    {
        abort_unless($community->isLeader(Auth::user()), 403);

        $community->update(['status' => 'disbanded']);
        $community->delete();

        return redirect()->route('communities.index')
            ->with('success', 'Komunitas berhasil dibubarkan.');
    }
}