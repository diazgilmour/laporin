<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ComplaintResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'ticket_code' => $this->ticket_code,
            'client_ref'  => $this->client_ref,
            'category'    => $this->category,
            'title'       => $this->title,
            'description' => $this->description,
            'photo_url'   => $this->photo_path ? url('/api/v1/files/' . preg_replace('#^/?storage/#', '', $this->photo_path)) : null,
            'priority'    => $this->priority,
            'status'      => $this->status,
            'user'        => $this->whenLoaded('user', function () {
                return [
                    'id'      => $this->user->id,
                    'nim_nip' => $this->user->nim_nip,
                    'name'    => $this->user->name,
                    'role'    => $this->user->role,
                ];
            }),
           'facility' => $this->whenLoaded('facility', function () {
    return [
        'id'       => $this->facility->id,
        'code'     => $this->facility->code,
        'name'     => $this->facility->name,
        'location' => $this->facility->location ?? null,
        'is_vital' => (bool) $this->facility->is_vital,
    ];
}),
            'logs'        => $this->whenLoaded('logs', function () {
                return $this->logs->map(function ($log) {
                    return [
                        'id'         => $log->id,
                        'status'     => $log->status,
                        'notes'      => $log->notes,
                        'actor'      => $log->relationLoaded('actor') && $log->actor ? [
                            'id'   => $log->actor->id,
                            'name' => $log->actor->name,
                            'role' => $log->actor->role,
                        ] : null,
                        'created_at' => $log->created_at?->toIso8601String(),
                    ];
                });
            }),
            'created_at'  => $this->created_at?->toIso8601String(),
            'updated_at'  => $this->updated_at?->toIso8601String(),
        ];
    }
}