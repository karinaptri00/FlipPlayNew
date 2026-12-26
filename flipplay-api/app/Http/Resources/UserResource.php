<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            // Email hanya terlihat oleh pemiliknya
            'email' => $this->when(auth('api')->id() === $this->id, $this->email),
            'role' => $this->role,
            'media' => MediaResource::collection($this->whenLoaded('media')),
        ];
    }
}
