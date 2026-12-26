<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCollectionRequest;
use App\Http\Resources\UserResource;
use App\Models\Media;
use Illuminate\Http\Request;

class UserMediaController extends Controller
{
    public function index(Request $request)
    {
        return new UserResource($request->user()->load('media'));
    }

    public function store(AddToCollectionRequest $request)
    {
        $user = $request->user();
        $user->media()->attach($request->validated('media_id'));

        return (new UserResource($user->load('media')))
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(Request $request, Media $media)
    {
        if ($request->user()->media()->detach($media->id) === 0) {
            return response()->json(['message' => 'Media is not in this collection.'], 404);
        }

        return response()->json(['message' => 'Media removed from collection.']);
    }
}
