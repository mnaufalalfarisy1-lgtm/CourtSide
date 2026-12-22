<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** [NAUFAL] Ringkasan untuk dashboard admin. */
class DashboardController extends Controller
{
    /** GET /api/admin/dashboard */
    public function index(): JsonResponse
    {
        $pending = User::with('role')
            ->where('status', User::STATUS_PENDING)
            ->oldest('id')
            ->limit(8)
            ->get();

        return response()->json(['data' => [
            'totals' => [
                'users'          => User::count(),
                'pending_owners' => User::where('status', User::STATUS_PENDING)->count(),
                'suspended'      => User::where('status', User::STATUS_SUSPENDED)->count(),
            ],
            'by_role' => Role::withCount('users')->orderBy('id')->get()
                ->map(fn ($r) => ['name' => $r->name, 'label' => $r->label, 'total' => $r->users_count])
                ->values(),
            'pending_owners' => UserResource::collection($pending)->resolve(),
            // Tabel milik modul lain; bernilai null selama migration-nya belum dijalankan.
            'modules' => [
                'venues'         => $this->countTable('venues', true),
                'bookings'       => $this->countTable('bookings', false),
                'communities'    => $this->countTable('communities', true),
                'blocked_venues' => Schema::hasTable('venues')
                    ? DB::table('venues')->whereNull('deleted_at')->where('status', 'blocked')->count()
                    : null,
                'sports'         => $this->countTable('sports', false),
                'facilities'     => $this->countTable('facilities', false),
                'vouchers'       => $this->countTable('vouchers', false),
                'events'         => $this->countTable('events', false),
            ],
        ]]);
    }

    private function countTable(string $table, bool $softDeletes): ?int
    {
        if (! Schema::hasTable($table)) {
            return null;
        }

        $query = DB::table($table);

        return $softDeletes ? $query->whereNull('deleted_at')->count() : $query->count();
    }
}
