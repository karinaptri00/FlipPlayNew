<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'genre' => $this->genre,
            'synopsis' => $this->synopsis,
            'release_year' => $this->release_year,
            'creator_id' => $this->user_id,
            'cover_url' => $this->cover_path ? asset('storage/'.$this->cover_path) : null,
            'users' => UserResource::collection($this->whenLoaded('users')),
        ];
    }
}
