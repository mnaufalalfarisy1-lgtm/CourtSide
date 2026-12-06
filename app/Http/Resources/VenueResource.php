<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** [NAUFAL] @mixin \App\Models\Venue */
class VenueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'name'            => $this->name,
            'slug'            => $this->slug,
            'description'     => $this->description,
            'address'         => $this->address,
            'city'            => $this->city,
            'price_per_hour'  => (float) $this->price_per_hour,
            'open_time'       => substr((string) $this->open_time, 0, 5),
            'close_time'      => substr((string) $this->close_time, 0, 5),
            'status'          => $this->status,
            'moderation_note' => $this->moderation_note,
            'moderated_at'    => $this->moderated_at?->toIso8601String(),
            'owner'           => $this->whenLoaded('owner', fn () => $this->owner ? [
                'id'    => $this->owner->id,
                'name'  => $this->owner->name,
                'email' => $this->owner->email,
            ] : null),
            'sport'           => $this->whenLoaded('sport', fn () => $this->sport ? [
                'id'   => $this->sport->id,
                'name' => $this->sport->name,
            ] : null),
            'created_at'      => $this->created_at?->toIso8601String(),
            'deleted_at'      => $this->deleted_at?->toIso8601String(),
        ];
    }
}
