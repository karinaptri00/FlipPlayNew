<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnswerQuizRequest;
use App\Models\Media;
use App\Models\QuizQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuizController extends Controller
{
    public function question(Request $request)
    {
        $correct = Media::query()
            ->whereNotNull('synopsis')
            ->where('synopsis', '!=', '')
            ->inRandomOrder()
            ->first();

        if (! $correct) {
            return response()->json([
                'message' => 'Minimal 4 media berbeda dengan sinopsis diperlukan untuk memulai kuis.',
            ], 422);
        }

        $distractors = Media::query()
            ->where('id', '!=', $correct->id)
            ->inRandomOrder()
            ->limit(3)
            ->get();

        if ($distractors->count() < 3) {
            return response()->json([
                'message' => 'Minimal 4 media berbeda dengan sinopsis diperlukan untuk memulai kuis.',
            ], 422);
        }

        $choices = collect([$correct])->merge($distractors)->shuffle()->values();

        $question = QuizQuestion::create([
            'user_id' => $request->user()->id,
            'correct_media_id' => $correct->id,
            'choice_ids' => $choices->pluck('id')->all(),
        ]);

        return response()->json([
            'data' => [
                'id' => $question->id,
                'synopsis' => $correct->synopsis,
                'choices' => $choices->map(fn (Media $media) => [
                    'id' => $media->id,
                    'title' => $media->title,
                ])->all(),
            ],
        ], 201);
    }

    public function answer(AnswerQuizRequest $request, QuizQuestion $question)
    {
        abort_if($question->user_id !== $request->user()->id, 403, 'Anda tidak berhak menjawab soal ini.');

        $selectedMediaId = (int) $request->validated('media_id');

        $result = DB::transaction(function () use ($question, $selectedMediaId) {
            $locked = QuizQuestion::query()
                ->where('id', $question->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->selected_media_id !== null || $locked->is_correct !== null) {
                return null;
            }

            $isCorrect = $selectedMediaId === (int) $locked->correct_media_id;

            $updated = QuizQuestion::query()
                ->where('id', $question->id)
                ->whereNull('selected_media_id')
                ->whereNull('is_correct')
                ->update([
                    'selected_media_id' => $selectedMediaId,
                    'is_correct' => $isCorrect,
                    'updated_at' => now(),
                ]);

            if ($updated === 0) {
                return null;
            }

            return $isCorrect;
        });

        if ($result === null) {
            return response()->json(['message' => 'Soal ini sudah dijawab.'], 409);
        }

        $correct = $question->correctMedia()->firstOrFail();
        $score = $this->userScore($request->user()->id);

        return response()->json([
            'data' => [
                'question_id' => $question->id,
                'selected_media_id' => $selectedMediaId,
                'is_correct' => $result,
                'correct_media_id' => $correct->id,
                'correct_title' => $correct->title,
                'score' => $score,
            ],
        ]);
    }

    public function score(Request $request)
    {
        return response()->json([
            'data' => [
                'score' => $this->userScore($request->user()->id),
            ],
        ]);
    }

    private function userScore(int $userId): int
    {
        return QuizQuestion::query()
            ->where('user_id', $userId)
            ->where('is_correct', true)
            ->count();
    }
}
