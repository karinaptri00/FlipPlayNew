<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $media = Media::query()
            ->when($request->query('title'), function ($query, $title) {
                $query->where('title', 'like', "%{$title}%");
            })
            ->get();

        return MediaResource::collection($media);
    }

    public function show(Media $media)
    {
        return new MediaResource($media->load('users'));
    }
}
