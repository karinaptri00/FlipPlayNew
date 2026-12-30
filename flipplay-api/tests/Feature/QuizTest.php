<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $email, string $role = 'user'): User
    {
        $user = new User([
            'name' => ucfirst(explode('@', $email)[0]),
            'email' => $email,
            'password' => 'password123',
        ]);
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function seedMediaCatalog(int $count = 5): array
    {
        $items = [];
        for ($i = 1; $i <= $count; $i++) {
            $items[] = Media::create([
                'title' => "Judul Rahasia {$i}",
                'type' => 'anime',
                'genre' => 'Mystery',
                'synopsis' => "Sinopsis unik untuk cerita nomor {$i} tanpa menyebut nama aslinya.",
                'release_year' => 2020 + $i,
            ]);
        }

        return $items;
    }

    public function test_quiz_endpoints_require_authentication(): void
    {
        $this->postJson('/api/quiz/question')->assertUnauthorized();
        $this->postJson('/api/quiz/questions/1/answer', ['media_id' => 1])->assertUnauthorized();
        $this->getJson('/api/quiz/score')->assertUnauthorized();
    }

    public function test_question_creation_hides_answer_and_allows_fetching_new_question_before_answering(): void
    {
        $user = $this->createUser('player@example.com');
        $this->seedMediaCatalog(5);
        $token = auth('api')->login($user);

        $res1 = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/quiz/question')
            ->assertCreated();

        $data1 = $res1->json('data');
        $this->assertArrayHasKey('id', $data1);
        $this->assertArrayHasKey('synopsis', $data1);
        $this->assertCount(4, $data1['choices']);

        // Kerahasiaan jawaban dan tanpa cover
        $this->assertArrayNotHasKey('correct_media_id', $data1);
        $this->assertArrayNotHasKey('is_correct', $data1);
        $this->assertArrayNotHasKey('correct_title', $data1);
        foreach ($data1['choices'] as $choice) {
            $this->assertArrayHasKey('id', $choice);
            $this->assertArrayHasKey('title', $choice);
            $this->assertArrayNotHasKey('cover_url', $choice);
        }
        $this->assertCount(4, collect($data1['choices'])->pluck('id')->unique());

        // Boleh mengambil soal baru sebelum soal sebelumnya dijawab
        $res2 = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/quiz/question')
            ->assertCreated();
        $this->assertNotEquals($data1['id'], $res2->json('data.id'));
    }

    public function test_correct_and_wrong_answers_update_score_and_reveal_title(): void
    {
        $user = $this->createUser('scorer@example.com');
        $this->seedMediaCatalog(5);
        $token = auth('api')->login($user);

        // Soal 1: jawab benar
        $q1Id = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/quiz/question')
            ->json('data.id');
        $q1 = QuizQuestion::findOrFail($q1Id);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/quiz/questions/{$q1Id}/answer", [
                'media_id' => $q1->correct_media_id,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_correct', true)
            ->assertJsonPath('data.correct_media_id', $q1->correct_media_id)
            ->assertJsonPath('data.correct_title', $q1->correctMedia->title)
            ->assertJsonPath('data.score', 1);

        // Soal 2: jawab salah (pilih pengecoh)
        $q2Id = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/quiz/question')
            ->json('data.id');
        $q2 = QuizQuestion::findOrFail($q2Id);
        $wrongId = collect($q2->choice_ids)->first(fn ($id) => (int) $id !== (int) $q2->correct_media_id);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/quiz/questions/{$q2Id}/answer", [
                'media_id' => $wrongId,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_correct', false)
            ->assertJsonPath('data.correct_title', $q2->correctMedia->title)
            ->assertJsonPath('data.score', 1);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/quiz/score')
            ->assertOk()
            ->assertJsonPath('data.score', 1);
    }

    public function test_invalid_media_id_is_rejected_and_out_of_choices_valid_id_is_marked_wrong(): void
    {
        $user = $this->createUser('validator@example.com');
        $media = $this->seedMediaCatalog(5);
        $token = auth('api')->login($user);

        $qId = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/quiz/question')
            ->json('data.id');
        $question = QuizQuestion::findOrFail($qId);

        // ID media tidak ada di katalog -> 422
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/quiz/questions/{$qId}/answer", [
                'media_id' => 999999,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['media_id']);

        // ID media valid tetapi di luar 4 pilihan -> dihitung salah
        $outsideChoice = collect($media)
            ->pluck('id')
            ->first(fn ($id) => ! in_array($id, $question->choice_ids, true));

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/quiz/questions/{$qId}/answer", [
                'media_id' => $outsideChoice,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_correct', false)
            ->assertJsonPath('data.score', 0);
    }

    public function test_second_answer_and_concurrent_answer_are_rejected_with_409(): void
    {
        $user = $this->createUser('once@example.com');
        $this->seedMediaCatalog(5);
        $token = auth('api')->login($user);

        $qId = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/quiz/question')
            ->json('data.id');
        $question = QuizQuestion::findOrFail($qId);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/quiz/questions/{$qId}/answer", [
                'media_id' => $question->correct_media_id,
            ])
            ->assertOk();

        // Jawaban kedua ditolak 409
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/quiz/questions/{$qId}/answer", [
                'media_id' => $question->correct_media_id,
            ])
            ->assertStatus(409);

        // Simulasi race condition: atomic update gagal bila sudah terisi
        $affected = QuizQuestion::where('id', $qId)
            ->whereNull('selected_media_id')
            ->whereNull('is_correct')
            ->update(['selected_media_id' => $question->correct_media_id, 'is_correct' => false]);

        $this->assertSame(0, $affected);
    }

    public function test_user_cannot_answer_another_users_question_and_scores_are_isolated(): void
    {
        $userA = $this->createUser('a@example.com');
        $userB = $this->createUser('b@example.com');
        $this->seedMediaCatalog(5);

        $qId = $this->actingAs($userA, 'api')
            ->postJson('/api/quiz/question')
            ->json('data.id');
        $question = QuizQuestion::findOrFail($qId);
        $this->assertSame($userA->id, $question->user_id);

        $this->actingAs($userB, 'api')
            ->postJson("/api/quiz/questions/{$qId}/answer", [
                'media_id' => $question->correct_media_id,
            ])
            ->assertForbidden();

        $this->actingAs($userA, 'api')
            ->postJson("/api/quiz/questions/{$qId}/answer", [
                'media_id' => $question->correct_media_id,
            ])
            ->assertOk()
            ->assertJsonPath('data.score', 1);

        $this->actingAs($userB, 'api')
            ->getJson('/api/quiz/score')
            ->assertOk()
            ->assertJsonPath('data.score', 0);
    }
}
