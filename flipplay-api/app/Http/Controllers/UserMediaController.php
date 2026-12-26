<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCollectionRequest;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;

class UserMediaController extends Controller
{
    public function index(User $user)
    {
        return new UserResource($user->load('media'));
    }

    public function store(AddToCollectionRequest $request, User $user)
    {
        $user->media()->attach($request->validated('media_id'));

        return (new UserResource($user->load('media')))
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(User $user, Media $media)
    {
        if ($user->media()->detach($media->id) === 0) {
            return response()->json(['message' => 'Media is not in this collection.'], 404);
        }

        return response()->json(['message' => 'Media removed from collection.']);
    }
}
