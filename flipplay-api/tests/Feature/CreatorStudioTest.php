<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreatorStudioTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $email, string $role): User
    {
        $user = new User([
            'name' => ucfirst($role),
            'email' => $email,
            'password' => 'password123',
        ]);
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function tokenFor(User $user): string
    {
        return auth('api')->login($user);
    }

    public function test_regular_user_cannot_access_creator_studio(): void
    {
        $user = $this->createUserWithRole('user@example.com', 'user');
        $token = $this->tokenFor($user);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/studio/media')
            ->assertForbidden();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/studio/media', [
                'title' => 'Blocked Media',
                'type' => 'anime',
                'genre' => 'Action',
            ])
            ->assertForbidden();
    }

    public function test_creator_can_create_update_with_method_patch_and_delete_media_with_cover(): void
    {
        Storage::fake('public');

        $creator = $this->createUserWithRole('creator1@example.com', 'creator');
        $token = $this->tokenFor($creator);

        $cover1 = UploadedFile::fake()->image('cover1.jpg', 300, 400);

        $create = $this->withHeader('Authorization', "Bearer {$token}")
            ->post('/api/studio/media', [
                'title' => 'Langit Kedua',
                'type' => 'anime',
                'genre' => 'Fantasy',
                'release_year' => 2026,
                'cover' => $cover1,
            ], ['Accept' => 'application/json']);

        $create->assertCreated()
            ->assertJsonPath('data.title', 'Langit Kedua')
            ->assertJsonPath('data.creator_id', $creator->id);

        $mediaId = $create->json('data.id');
        $media = Media::findOrFail($mediaId);
        $firstCoverPath = $media->cover_path;

        $this->assertNotNull($firstCoverPath);
        Storage::disk('public')->assertExists($firstCoverPath);

        // Konten tampil di halaman utama publik
        $this->getJson('/api/media')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Langit Kedua']);

        // Update dengan POST + _method=PATCH dan file cover baru
        $cover2 = UploadedFile::fake()->image('cover2.png', 300, 400);
        $update = $this->withHeader('Authorization', "Bearer {$token}")
            ->post("/api/studio/media/{$mediaId}", [
                '_method' => 'PATCH',
                'title' => 'Langit Kedua Season 2',
                'cover' => $cover2,
            ], ['Accept' => 'application/json']);

        $update->assertOk()
            ->assertJsonPath('data.title', 'Langit Kedua Season 2');

        $media->refresh();
        $this->assertNotEquals($firstCoverPath, $media->cover_path);
        Storage::disk('public')->assertMissing($firstCoverPath);
        Storage::disk('public')->assertExists($media->cover_path);

        // Delete juga menghapus cover
        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/studio/media/{$mediaId}")
            ->assertNoContent();

        Storage::disk('public')->assertMissing($media->cover_path);
        $this->assertDatabaseMissing('media', ['id' => $mediaId]);
    }

    public function test_creator_cannot_modify_or_delete_another_creators_media(): void
    {
        $creatorA = $this->createUserWithRole('a@example.com', 'creator');
        $creatorB = $this->createUserWithRole('b@example.com', 'creator');

        $media = $creatorA->createdMedia()->create([
            'title' => 'Milik Creator A',
            'type' => 'manga',
            'genre' => 'Mystery',
            'release_year' => 2025,
        ]);

        $tokenB = $this->tokenFor($creatorB);

        $this->withHeader('Authorization', "Bearer {$tokenB}")
            ->getJson("/api/studio/media/{$media->id}")
            ->assertForbidden();

        $this->withHeader('Authorization', "Bearer {$tokenB}")
            ->patchJson("/api/studio/media/{$media->id}", ['title' => 'Dibajak'])
            ->assertForbidden();

        $this->withHeader('Authorization', "Bearer {$tokenB}")
            ->deleteJson("/api/studio/media/{$media->id}")
            ->assertForbidden();
    }

    public function test_cover_upload_validates_file_type_and_size(): void
    {
        Storage::fake('public');

        $creator = $this->createUserWithRole('creator@example.com', 'creator');
        $token = $this->tokenFor($creator);

        $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $this->withHeader('Authorization', "Bearer {$token}")
            ->post('/api/studio/media', [
                'title' => 'Invalid Cover Type',
                'type' => 'drama',
                'genre' => 'Drama',
                'cover' => $invalidFile,
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cover']);

        $oversizedFile = UploadedFile::fake()->image('huge.jpg')->size(3000);
        $this->withHeader('Authorization', "Bearer {$token}")
            ->post('/api/studio/media', [
                'title' => 'Oversized Cover',
                'type' => 'drama',
                'genre' => 'Drama',
                'cover' => $oversizedFile,
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cover']);
    }
}
