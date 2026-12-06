<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** [NAUFAL] @mixin \App\Models\User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'email'       => $this->email,
            'phone'       => $this->phone,
            'status'      => $this->status,
            'role'        => $this->whenLoaded('role', fn () => [
                'id'    => $this->role->id,
                'name'  => $this->role->name,
                'label' => $this->role->label,
            ]),
            'verified_at' => $this->verified_at?->toIso8601String(),
            'verified_by' => $this->verified_by,
            'created_at'  => $this->created_at?->toIso8601String(),
        ];
    }
}
