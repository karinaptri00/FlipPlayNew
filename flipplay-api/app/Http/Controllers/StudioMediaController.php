<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Requests\UploadCoverRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudioMediaController extends Controller
{
    public function index(Request $request)
    {
        return MediaResource::collection($request->user()->createdMedia()->get());
    }

    public function store(StoreMediaRequest $request)
    {
        $media = $request->user()->createdMedia()->create(
            $request->safe()->except('cover')
        );

        if ($request->hasFile('cover')) {
            $media->forceFill([
                'cover_path' => $request->file('cover')->store('covers', 'public'),
            ])->save();
        }

        return (new MediaResource($media))->response()->setStatusCode(201);
    }

    public function show(Request $request, Media $media)
    {
        $this->ensureOwner($request, $media);

        return new MediaResource($media);
    }

    public function update(UpdateMediaRequest $request, Media $media)
    {
        $this->ensureOwner($request, $media);
        $media->update($request->safe()->except('cover'));

        if ($request->hasFile('cover')) {
            $oldPath = $media->cover_path;
            $media->forceFill([
                'cover_path' => $request->file('cover')->store('covers', 'public'),
            ])->save();

            if ($oldPath) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        return new MediaResource($media);
    }

    public function destroy(Request $request, Media $media)
    {
        $this->ensureOwner($request, $media);

        if ($media->cover_path) {
            Storage::disk('public')->delete($media->cover_path);
        }

        $media->delete();

        return response()->noContent();
    }

    public function uploadCover(UploadCoverRequest $request, Media $media)
    {
        $this->ensureOwner($request, $media);

        $oldPath = $media->cover_path;
        $media->forceFill([
            'cover_path' => $request->file('cover')->store('covers', 'public'),
        ])->save();

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return new MediaResource($media);
    }

    private function ensureOwner(Request $request, Media $media): void
    {
        abort_if($media->user_id !== $request->user()->id, 403, 'This content is not yours.');
    }
}
